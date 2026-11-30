<?php

use App\Enums\JurisdictionLevel;
use App\Enums\MemberStatus;
use App\Mail\AnnouncementMail;
use App\Models\Announcement;
use App\Models\AnnouncementRead;
use App\Models\Chapter;
use App\Models\District;
use App\Models\Member;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

beforeEach(fn () => Mail::fake());

describe('posting', function () {
    it('lets club secretaries and presidents post to their own club', function (string $role) {
        $chapter = Chapter::factory()->create();

        $this->actingAs(clubOfficer($role, $chapter))
            ->post(route('announcements.store'), ['title' => 'Meeting moved', 'body' => "Now on Friday.\nSame place."])
            ->assertSessionHasNoErrors();

        $announcement = Announcement::query()->sole();
        expect($announcement->level)->toBe(JurisdictionLevel::Club)
            ->and($announcement->chapter_id)->toBe($chapter->id)
            ->and($announcement->isPublished())->toBeTrue()
            ->and($announcement->is_pinned)->toBeFalse();
    })->with([User::ROLE_SECRETARY, User::ROLE_PRESIDENT]);

    it('forbids treasurers', function () {
        $this->actingAs(clubOfficer(User::ROLE_TREASURER, Chapter::factory()->create()))
            ->post(route('announcements.store'), ['title' => 'Hi', 'body' => 'Hello'])
            ->assertForbidden();
    });

    it('posts a district officer\'s announcement to their district', function () {
        $district = District::factory()->create();

        $this->actingAs(User::factory()->role(User::ROLE_PRESIDENT)->atDistrict($district)->create())
            ->post(route('announcements.store'), ['title' => 'Assembly', 'body' => 'Details soon.', 'is_pinned' => true])
            ->assertSessionHasNoErrors();

        expect(Announcement::query()->sole()->only(['level', 'district_id', 'is_pinned']))
            ->toBe(['level' => JurisdictionLevel::District, 'district_id' => $district->id, 'is_pinned' => true]);
    });

    it('requires the expiry to be after publishing and in the future', function () {
        $officer = clubOfficer(User::ROLE_SECRETARY, Chapter::factory()->create());

        $this->actingAs($officer)
            ->post(route('announcements.store'), ['title' => 'Hi', 'body' => 'Hello', 'expires_at' => now()->subDay()->toDateTimeString()])
            ->assertSessionHasErrors('expires_at');

        $this->actingAs($officer)
            ->post(route('announcements.store'), [
                'title' => 'Hi', 'body' => 'Hello',
                'publish_at' => now()->addDays(3)->toDateTimeString(),
                'expires_at' => now()->addDay()->toDateTimeString(),
            ])
            ->assertSessionHasErrors('expires_at');
    });

    it('lets only the posting level edit or delete', function () {
        $district = District::factory()->create();
        $club = Chapter::factory()->for($district)->create();
        $announcement = Announcement::factory()->forDistrict($district)->create();

        $this->actingAs(clubOfficer(User::ROLE_SECRETARY, $club))
            ->delete(route('announcements.destroy', $announcement))
            ->assertForbidden();

        $this->actingAs(User::factory()->role(User::ROLE_SECRETARY)->atDistrict($district)->create())
            ->delete(route('announcements.destroy', $announcement))
            ->assertSessionHasNoErrors();

        expect(Announcement::query()->withoutGlobalScopes()->count())->toBe(0);
    });
});

describe('email', function () {
    it('emails active members of the audience who have an email address, once', function () {
        $chapter = Chapter::factory()->create();
        $withEmail = Member::factory()->for($chapter)->create(['email' => 'a@example.com']);
        Member::factory()->for($chapter)->create(['email' => null]);
        Member::factory()->for($chapter)->withStatus(MemberStatus::Inactive)->create(['email' => 'inactive@example.com']);
        Member::factory()->create(['email' => 'other-club@example.com']);
        $officer = clubOfficer(User::ROLE_SECRETARY, $chapter);

        $this->actingAs($officer)
            ->post(route('announcements.store'), ['title' => 'Dues', 'body' => 'Pay by Friday.', 'send_email' => true])
            ->assertSessionHasNoErrors();

        Mail::assertQueued(AnnouncementMail::class, 1);
        Mail::assertQueued(AnnouncementMail::class, fn (AnnouncementMail $mail) => $mail->hasTo('a@example.com') && $mail->member->is($withEmail));

        $announcement = Announcement::query()->sole();
        expect($announcement->emailed_at)->not->toBeNull()
            ->and($announcement->email_count)->toBe(1);

        $this->actingAs($officer)
            ->put(route('announcements.update', $announcement), ['title' => 'Dues (updated)', 'body' => 'Pay by Saturday.', 'send_email' => true]);

        Mail::assertQueued(AnnouncementMail::class, 1);
    });

    it('waits until a scheduled announcement is published', function () {
        $chapter = Chapter::factory()->create();
        Member::factory()->for($chapter)->create(['email' => 'a@example.com']);

        $this->actingAs(clubOfficer(User::ROLE_SECRETARY, $chapter))
            ->post(route('announcements.store'), [
                'title' => 'Later', 'body' => 'Soon.', 'send_email' => true,
                'publish_at' => now()->addHour()->toDateTimeString(),
            ]);

        Mail::assertNothingQueued();

        $this->travel(2)->hours();
        $this->artisan('announcements:send-emails')->assertSuccessful();

        Mail::assertQueued(AnnouncementMail::class, 1);
    });
});

describe('member portal', function () {
    it('shows live announcements for the member\'s club, district, and region and records reads', function () {
        $district = District::factory()->create();
        $chapter = Chapter::factory()->for($district)->create();
        $member = portalMember(['chapter_id' => $chapter->id]);

        $club = Announcement::factory()->create(['chapter_id' => $chapter->id, 'title' => 'Club news']);
        Announcement::factory()->forDistrict($district)->create(['title' => 'District news', 'is_pinned' => true]);
        Announcement::factory()->forRegion()->create(['title' => 'Region news']);
        Announcement::factory()->create(['title' => 'Other club']);
        Announcement::factory()->forDistrict()->create(['title' => 'Other district']);
        Announcement::factory()->scheduled()->create(['chapter_id' => $chapter->id, 'title' => 'Scheduled']);
        Announcement::factory()->expired()->create(['chapter_id' => $chapter->id, 'title' => 'Expired']);

        $this->actingAs($member->user)
            ->get(route('portal.announcements.index'))
            ->assertInertia(fn ($page) => $page
                ->has('announcements', 3)
                ->where('announcements.0.title', 'District news'));

        expect(AnnouncementRead::query()->where('member_id', $member->id)->count())->toBe(3);

        $this->actingAs($member->user)->get(route('portal.announcements.index'));
        expect(AnnouncementRead::query()->where('announcement_id', $club->id)->count())->toBe(1);
    });

    it('shows the latest announcements on the portal dashboard', function () {
        $member = portalMember();
        Announcement::factory()->count(4)->create(['chapter_id' => $member->chapter_id]);

        $this->actingAs($member->user)
            ->get(route('portal.dashboard'))
            ->assertInertia(fn ($page) => $page->has('announcements', 3));
    });
});

describe('officers', function () {
    it('shows read counts against members with portal access', function () {
        $chapter = Chapter::factory()->create();
        $reader = portalMember(['chapter_id' => $chapter->id]);
        portalMember(['chapter_id' => $chapter->id]);
        Member::factory()->for($chapter)->create();
        $announcement = Announcement::factory()->create(['chapter_id' => $chapter->id]);
        AnnouncementRead::record($reader, Announcement::query()->withoutGlobalScopes()->whereKey($announcement->id)->get());

        $this->actingAs(clubOfficer(User::ROLE_PRESIDENT, $chapter))
            ->get(route('announcements.index'))
            ->assertInertia(fn ($page) => $page
                ->where('announcements.data.0.reads_count', 1)
                ->where('announcements.data.0.audience_with_portal', 2)
                ->where('announcements.data.0.can_manage', true));
    });

    it('shows live announcements an officer can see on the dashboard', function () {
        $chapter = Chapter::factory()->create();
        Announcement::factory()->create(['chapter_id' => $chapter->id]);
        Announcement::factory()->forRegion()->create();
        Announcement::factory()->create();
        Announcement::factory()->expired()->create(['chapter_id' => $chapter->id]);

        $this->actingAs(clubOfficer(User::ROLE_TREASURER, $chapter))
            ->get(route('dashboard'))
            ->assertInertia(fn ($page) => $page->has('announcements', 2));
    });
});
