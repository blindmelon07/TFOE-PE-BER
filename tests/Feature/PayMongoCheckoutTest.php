<?php

use App\Enums\PaymentChannel;
use App\Enums\PaymentStatus;
use App\Models\Billing;
use App\Models\Payment;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config([
        'services.paymongo.secret_key' => 'sk_test_123',
        'services.paymongo.base_url' => 'https://api.paymongo.test/v1',
    ]);
});

it('opens a PayMongo checkout for the selected billings and redirects the member to it', function () {
    Http::fake([
        'api.paymongo.test/v1/checkout_sessions' => Http::response([
            'data' => ['id' => 'cs_abc123', 'attributes' => ['checkout_url' => 'https://checkout.paymongo.com/cs_abc123']],
        ]),
    ]);
    $member = portalMember();
    $billings = Billing::factory()->for($member)->count(2)->sequence(['amount' => 20000], ['amount' => 30000])->create();

    $response = $this->actingAs($member->user)
        ->withHeader('X-Inertia', 'true')
        ->post(route('portal.checkout'), ['billing_ids' => $billings->pluck('id')->all()]);

    $response->assertStatus(409)->assertHeader('X-Inertia-Location', 'https://checkout.paymongo.com/cs_abc123');

    $payment = Payment::query()->sole();
    expect($payment)
        ->status->toBe(PaymentStatus::Pending)
        ->channel->toBe(PaymentChannel::Online)
        ->amount->toBe(50000)
        ->paymongo_checkout_id->toBe('cs_abc123')
        ->and($payment->items)->toHaveCount(2);

    Http::assertSent(fn (Request $request) => $request['data']['attributes']['reference_number'] === $payment->reference_no
        && $request['data']['attributes']['line_items'][1]['amount'] === 30000
        && $request->hasHeader('Authorization', 'Basic '.base64_encode('sk_test_123:')));
});

it('refuses to check out billings that belong to another member', function () {
    Http::fake();
    $member = portalMember();
    $othersBilling = Billing::factory()->create();

    $this->actingAs($member->user)
        ->post(route('portal.checkout'), ['billing_ids' => [$othersBilling->id]])
        ->assertSessionHasErrors(['billing_ids' => 'One or more selected billings can no longer be paid.']);

    Http::assertNothingSent();
    expect(Payment::query()->count())->toBe(0);
});

it('marks the payment failed when PayMongo cannot be reached', function () {
    Http::fake(['*' => Http::response(['errors' => [['detail' => 'Server error']]], 500)]);
    $member = portalMember();
    $billing = Billing::factory()->for($member)->create();

    $this->actingAs($member->user)
        ->post(route('portal.checkout'), ['billing_ids' => [$billing->id]])
        ->assertSessionHasErrors(['billing_ids' => 'We could not reach the payment provider. Please try again shortly.']);

    expect(Payment::query()->sole()->status)->toBe(PaymentStatus::Failed);
});
