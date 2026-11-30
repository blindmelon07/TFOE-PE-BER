<?php

use App\Enums\BillingStatus;
use App\Enums\MemberStatus;
use App\Enums\ReminderKind;
use App\Mail\BillingReminderMail;
use App\Models\Billing;
use App\Models\BillingReminder;
use App\Models\Chapter;
use App\Models\District;
use App\Models\Member;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    Mail::fake();
    $this->travelTo(Carbon::parse('2026-11-30 08:00'));
});

function billingDueIn(int $days, array $attributes = []): Billing
{
    return Billing::factory()->create(['due_date' => today()->addDays($days)->toDateString(), ...$attributes]);
}

describe('scheduled reminders', function () {
    it('sends one heads-up when a billing comes within the days-before-due window', function () {
        $soon = billingDueIn(7);
        billingDueIn(8);

        $this->artisan('billings:send-reminders')->assertSuccessful();
        $this->travel(1)->day();
        $this->artisan('billings:send-reminders')->assertSuccessful();

        Mail::assertQueuedCount(1);
        Mail::assertQueued(BillingReminderMail::class, fn (BillingReminderMail $mail): bool => $mail->hasTo($soon->member->email)
            && $mail->upcoming->modelKeys() === [$soon->id]
            && $mail->overdue->isEmpty());
        expect(BillingReminder::query()->sole())
            ->billing_id->toBe($soon->id)
            ->kind->toBe(ReminderKind::Upcoming)
            ->sent_by->toBeNull();
    });

    it('repeats overdue reminders once per interval until paid', function () {
        $billing = Billing::factory()->overdue(3)->create();

        $this->artisan('billings:send-reminders');
        $this->travel(6)->days();
        $this->artisan('billings:send-reminders');

        Mail::assertQueuedCount(1);

        $this->travel(1)->day();
        $this->artisan('billings:send-reminders');

        Mail::assertQueuedCount(2);

        $billing->update(['amount_paid' => $billing->amount, 'status' => BillingStatus::Paid]);
        $this->travel(7)->days();
        $this->artisan('billings:send-reminders');

        Mail::assertQueuedCount(2);
    });

    it('sends a member one email covering overdue and upcoming billings', function () {
        $member = Member::factory()->create();
        $overdue = Billing::factory()->for($member)->overdue()->create();
        $upcoming = billingDueIn(2, ['member_id' => $member->id]);

        $this->artisan('billings:send-reminders');

        Mail::assertQueuedCount(1);
        Mail::assertQueued(BillingReminderMail::class, fn (BillingReminderMail $mail): bool => $mail->overdue->modelKeys() === [$overdue->id]
            && $mail->upcoming->modelKeys() === [$upcoming->id]);
    });

    it('skips members who are not active or have no email', function () {
        Billing::factory()->overdue()->for(Member::factory()->withStatus(MemberStatus::Deceased))->create();
        Billing::factory()->overdue()->for(Member::factory()->state(['email' => null]))->create();

        $this->artisan('billings:send-reminders');

        Mail::assertNothingQueued();
    });

    it('sends nothing when both reminder settings are zero', function () {
        Setting::put('reminder_days_before_due', '0');
        Setting::put('reminder_overdue_interval_days', '0');
        billingDueIn(1);
        Billing::factory()->overdue()->create();

        $this->artisan('billings:send-reminders')->assertSuccessful();

        Mail::assertNothingQueued();
    });
});

it('saves the reminder settings', function () {
    $this->actingAs(staff())->post(route('settings.update'), [
        ...Setting::publicValues(),
        'reminder_days_before_due' => 3,
        'reminder_overdue_interval_days' => 14,
    ])->assertSessionHasNoErrors();

    expect(Setting::get('reminder_days_before_due'))->toBe('3')
        ->and(Setting::get('reminder_overdue_interval_days'))->toBe('14');
});

describe('manual reminders', function () {
    it('lets a club treasurer remind a member once a day and records who sent it', function () {
        $billing = Billing::factory()->overdue()->create();
        $member = $billing->member;
        $treasurer = clubOfficer(User::ROLE_TREASURER, $member->chapter);

        $this->actingAs($treasurer)->post(route('billings.reminders.member', $member))->assertSessionHasNoErrors();
        $this->actingAs($treasurer)->post(route('billings.reminders.member', $member));

        Mail::assertQueuedCount(1);
        Mail::assertQueued(BillingReminderMail::class, fn (BillingReminderMail $mail): bool => $mail->hasTo($member->email));
        expect(BillingReminder::query()->sole())
            ->billing_id->toBe($billing->id)
            ->sent_by->toBe($treasurer->id);
    });

    it('does not send to a member without an email address', function () {
        $member = Member::factory()->create(['email' => null]);
        Billing::factory()->for($member)->overdue()->create();

        $this->actingAs(clubOfficer(User::ROLE_TREASURER, $member->chapter))
            ->post(route('billings.reminders.member', $member));

        Mail::assertNothingQueued();
        expect(BillingReminder::query()->count())->toBe(0);
    });

    it('keeps officers out of other clubs and district officers out entirely', function () {
        $member = Billing::factory()->overdue()->create()->member;

        $this->actingAs(clubOfficer(User::ROLE_TREASURER, Chapter::factory()->create()))
            ->post(route('billings.reminders.member', $member))
            ->assertNotFound();

        $this->actingAs(User::factory()->role(User::ROLE_TREASURER)->atDistrict(District::factory()->create())->create())
            ->post(route('billings.reminders.overdue'))
            ->assertForbidden();

        Mail::assertNothingQueued();
    });

    it("reminds only the overdue members of the officer's own club", function () {
        $chapter = Chapter::factory()->create();
        $overdue = Billing::factory()->overdue()->for(Member::factory()->for($chapter))->create();
        billingDueIn(3, ['member_id' => Member::factory()->for($chapter)->create()->id]);
        Billing::factory()->overdue()->create();

        $this->actingAs(clubOfficer(User::ROLE_TREASURER, $chapter))
            ->post(route('billings.reminders.overdue'))
            ->assertSessionHasNoErrors();

        Mail::assertQueuedCount(1);
        Mail::assertQueued(BillingReminderMail::class, fn (BillingReminderMail $mail): bool => $mail->hasTo($overdue->member->email));
    });

    it('shows when each billing was last reminded', function () {
        $billing = Billing::factory()->overdue()->create();
        BillingReminder::factory()->for($billing)->create();

        $this->actingAs(staff())->get(route('billings.index'))
            ->assertInertia(fn ($page) => $page->where('billings.data.0.last_reminded_at', '2026-11-30 08:00:00'));
    });
});

it('shows overdue and upcoming dues on the portal dashboard', function () {
    $member = portalMember();
    Billing::factory()->for($member)->overdue()->create(['amount' => 30000]);
    billingDueIn(0, ['member_id' => $member->id, 'amount' => 20000]);
    billingDueIn(30, ['member_id' => $member->id]);

    $this->actingAs($member->user)->get(route('portal.dashboard'))
        ->assertInertia(fn ($page) => $page
            ->where('overdueBalance', 30000)
            ->where('upcomingDue', ['amount' => 20000, 'due_date' => '2026-11-30', 'is_today' => true]));
});

it('lists overdue and upcoming dues in separate sections of the email', function () {
    $member = Member::factory()->create();
    $overdue = Billing::factory()->for($member)->overdue()->create(['description' => 'Annual dues']);
    $upcoming = billingDueIn(5, ['member_id' => $member->id, 'description' => 'Monthly dues']);

    (new BillingReminderMail($member, new Collection([$overdue]), new Collection([$upcoming])))
        ->assertHasSubject(Setting::get('org_short_name').' reminder: you have overdue dues')
        ->assertSeeInOrderInHtml(['overdue dues', 'Annual dues', 'dues coming up', 'Monthly dues']);
});
