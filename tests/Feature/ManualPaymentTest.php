<?php

use App\Enums\BillingStatus;
use App\Enums\PaymentStatus;
use App\Models\Billing;
use App\Models\Member;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    Mail::fake();
});

it('records a cash payment, allocates it, and issues an official receipt', function () {
    $member = Member::factory()->create();
    $treasurer = clubOfficer(User::ROLE_TREASURER, $member->chapter);
    $billing = Billing::factory()->for($member)->create(['amount' => 50000]);

    $response = $this->actingAs($treasurer)->post(route('payments.store'), [
        'member_id' => $member->id,
        'method' => 'cash',
        'paid_at' => now()->subHour()->format('Y-m-d H:i'),
        'allocations' => [$billing->id => '200.00'],
    ]);

    $payment = Payment::query()->sole();
    $response->assertRedirect(route('payments.show', $payment));
    expect($payment)
        ->status->toBe(PaymentStatus::Paid)
        ->amount->toBe(20000)
        ->recorded_by->toBe($treasurer->id)
        ->or_number->not->toBeNull()
        ->and($billing->fresh())->status->toBe(BillingStatus::PartiallyPaid)->balance->toBe(30000)
        ->and($payment->receipt)->not->toBeNull();
});

it('rejects an amount larger than the billing balance', function () {
    $member = Member::factory()->create();
    $billing = Billing::factory()->for($member)->create(['amount' => 10000]);

    $this->actingAs(clubOfficer(User::ROLE_TREASURER, $member->chapter))->post(route('payments.store'), [
        'member_id' => $member->id,
        'method' => 'cash',
        'paid_at' => now()->format('Y-m-d H:i'),
        'allocations' => [$billing->id => '150.00'],
    ])->assertSessionHasErrors(["allocations.{$billing->id}" => "Amount exceeds the balance of {$billing->reference_no}."]);

    expect(Payment::query()->count())->toBe(0);
});

it('only accepts manual payment methods', function () {
    $member = Member::factory()->create();
    $billing = Billing::factory()->for($member)->create();

    $this->actingAs(clubOfficer(User::ROLE_TREASURER, $member->chapter))->post(route('payments.store'), [
        'member_id' => $member->id,
        'method' => 'card',
        'paid_at' => now()->format('Y-m-d H:i'),
        'allocations' => [$billing->id => '100'],
    ])->assertSessionHasErrors('method');
});

it('voids a payment, reverses the allocation, and revokes the receipt', function () {
    $member = Member::factory()->create();
    $treasurer = clubOfficer(User::ROLE_TREASURER, $member->chapter);
    $billing = Billing::factory()->for($member)->create(['amount' => 20000]);
    $this->actingAs($treasurer)->post(route('payments.store'), [
        'member_id' => $member->id, 'method' => 'cash', 'paid_at' => now()->format('Y-m-d H:i'),
        'allocations' => [$billing->id => '200'],
    ]);
    $payment = Payment::query()->sole();

    $this->actingAs($treasurer)
        ->post(route('payments.void', $payment), ['reason' => 'Bounced deposit'])
        ->assertSessionHasNoErrors();

    expect($payment->fresh())->status->toBe(PaymentStatus::Voided)->void_reason->toBe('Bounced deposit')
        ->and($billing->fresh())->status->toBe(BillingStatus::Unpaid)->amount_paid->toBe(0)
        ->and($payment->receipt()->first()->revoked_at)->not->toBeNull();
});

it('forbids voiding without the void permission', function () {
    $payment = Payment::factory()->create();

    $this->actingAs(staff(User::ROLE_PRESIDENT))
        ->post(route('payments.void', $payment), ['reason' => 'Not allowed'])
        ->assertForbidden();
});
