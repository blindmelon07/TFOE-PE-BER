<?php

use App\Enums\BillingStatus;
use App\Enums\FeeFrequency;
use App\Enums\MemberStatus;
use App\Models\Billing;
use App\Models\Chapter;
use App\Models\FeeType;
use App\Models\Member;
use App\Models\User;

it('bills every active member for the period and skips inactive members', function () {
    $feeType = FeeType::factory()->create(['amount' => 25000]);
    $chapter = Chapter::factory()->create();
    Member::factory()->count(3)->for($chapter)->create();
    Member::factory()->withStatus(MemberStatus::Inactive)->for($chapter)->create();

    $this->actingAs(clubOfficer(User::ROLE_TREASURER, $chapter))->post(route('billings.generate'), [
        'fee_type_id' => $feeType->id,
        'period_label' => '2026-11',
        'due_date' => '2026-11-30',
    ])->assertSessionHasNoErrors();

    expect(Billing::query()->count())->toBe(3)
        ->and(Billing::query()->pluck('amount')->unique()->all())->toBe([25000]);
});

it('does not bill a member twice for the same period', function () {
    $feeType = FeeType::factory()->create();
    $chapter = Chapter::factory()->create();
    Member::factory()->count(2)->for($chapter)->create();
    $treasurer = clubOfficer(User::ROLE_TREASURER, $chapter);

    $payload = ['fee_type_id' => $feeType->id, 'period_label' => '2026-11'];
    $this->actingAs($treasurer)->post(route('billings.generate'), $payload);
    $this->actingAs($treasurer)->post(route('billings.generate'), $payload);

    expect(Billing::query()->count())->toBe(2);
});

it('generates the current period for recurring fees from the scheduled command', function () {
    FeeType::factory()->create(['frequency' => FeeFrequency::Monthly]);
    FeeType::factory()->create(['frequency' => FeeFrequency::Annual]);
    FeeType::factory()->oneTime()->create();
    Member::factory()->create();

    $this->artisan('billings:generate-recurring', ['--date' => '2026-11-15'])->assertSuccessful();

    expect(Billing::query()->orderBy('period_label')->pluck('period_label')->all())->toBe(['2026', '2026-11']);
});

it('waives an unpaid billing with a reason', function () {
    $billing = Billing::factory()->create();

    $this->actingAs(clubOfficer(User::ROLE_TREASURER, $billing->member->chapter))
        ->post(route('billings.waive', $billing), ['reason' => 'Scholarship'])
        ->assertSessionHasNoErrors();

    expect($billing->fresh())
        ->status->toBe(BillingStatus::Waived)
        ->balance->toBe(0)
        ->remarks->toBe('Scholarship');
});

it('refuses to cancel a billing that already has payments', function () {
    $billing = Billing::factory()->create(['amount' => 50000, 'amount_paid' => 10000, 'status' => BillingStatus::PartiallyPaid]);

    $this->actingAs(clubOfficer(User::ROLE_TREASURER, $billing->member->chapter))->post(route('billings.cancel', $billing), ['reason' => 'Error']);

    expect($billing->fresh()->status)->toBe(BillingStatus::PartiallyPaid);
});

it('requires a reason to waive a billing', function () {
    $billing = Billing::factory()->create();

    $this->actingAs(clubOfficer(User::ROLE_TREASURER, $billing->member->chapter))
        ->post(route('billings.waive', $billing), [])
        ->assertSessionHasErrors('reason');
});
