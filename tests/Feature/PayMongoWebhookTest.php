<?php

use App\Enums\BillingStatus;
use App\Enums\DocumentType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Mail\OfficialReceiptMail;
use App\Models\Billing;
use App\Models\Member;
use App\Models\Payment;
use App\Models\PaymongoWebhookEvent;
use App\Services\PayMongo\WebhookSignature;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

const WEBHOOK_SECRET = 'whsk_test_secret';

beforeEach(function () {
    config(['services.paymongo.webhook_secret' => WEBHOOK_SECRET]);
    Storage::fake('local');
    Mail::fake();
});

/**
 * Build a payment with items covering the given billings.
 *
 * @param  list<Billing>  $billings
 */
function pendingPaymentFor(Member $member, array $billings): Payment
{
    $payment = Payment::factory()->pendingOnline()->for($member)->create([
        'amount' => array_sum(array_map(fn (Billing $billing) => $billing->balance, $billings)),
    ]);

    foreach ($billings as $billing) {
        $payment->items()->create(['billing_id' => $billing->id, 'amount' => $billing->balance]);
    }

    return $payment;
}

/**
 * @return array<string, mixed>
 */
function paidEvent(Payment $payment, string $eventId = 'evt_1'): array
{
    return [
        'data' => [
            'id' => $eventId,
            'type' => 'event',
            'attributes' => [
                'type' => 'checkout_session.payment.paid',
                'livemode' => false,
                'data' => [
                    'id' => $payment->paymongo_checkout_id,
                    'type' => 'checkout_session',
                    'attributes' => [
                        'reference_number' => $payment->reference_no,
                        'payment_method_used' => 'gcash',
                        'status' => 'active',
                        'payments' => [
                            ['id' => 'pay_xyz', 'attributes' => ['status' => 'paid', 'amount' => $payment->amount, 'paid_at' => now()->timestamp]],
                        ],
                    ],
                ],
            ],
        ],
    ];
}

/**
 * @param  array<string, mixed>  $payload
 */
function sendWebhook(array $payload, ?string $signature = null): TestResponse
{
    $body = json_encode($payload, JSON_THROW_ON_ERROR);
    $signature ??= (new WebhookSignature(WEBHOOK_SECRET))->header($body);

    return test()->call('POST', route('webhooks.paymongo'), [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_PAYMONGO_SIGNATURE' => $signature,
    ], $body);
}

it('settles the payment, allocates it to billings, and issues an official receipt', function () {
    $member = Member::factory()->create(['email' => 'brod@example.com']);
    $billings = Billing::factory()->for($member)->count(2)->create(['amount' => 20000]);
    $payment = pendingPaymentFor($member, $billings->all());

    sendWebhook(paidEvent($payment))->assertOk();

    $payment->refresh();
    expect($payment)
        ->status->toBe(PaymentStatus::Paid)
        ->method->toBe(PaymentMethod::GCash)
        ->paymongo_payment_id->toBe('pay_xyz')
        ->or_number->toBe('OR-000001');

    $billings->each(fn (Billing $billing) => expect($billing->fresh())
        ->status->toBe(BillingStatus::Paid)
        ->balance->toBe(0));

    $receipt = $payment->receipt;
    expect($receipt->type)->toBe(DocumentType::OfficialReceipt);
    Storage::disk('local')->assertExists($receipt->file_path);
    Mail::assertQueued(OfficialReceiptMail::class, fn (OfficialReceiptMail $mail) => $mail->hasTo('brod@example.com'));
});

it('assigns sequential OR numbers to consecutive payments', function () {
    $member = Member::factory()->create();
    $first = pendingPaymentFor($member, [Billing::factory()->for($member)->create()]);
    $second = pendingPaymentFor($member, [Billing::factory()->for($member)->create()]);

    sendWebhook(paidEvent($first, 'evt_a'));
    sendWebhook(paidEvent($second, 'evt_b'));

    expect([$first->fresh()->or_number, $second->fresh()->or_number])->toBe(['OR-000001', 'OR-000002']);
});

it('processes a redelivered event only once', function () {
    $member = Member::factory()->create();
    $billing = Billing::factory()->for($member)->create(['amount' => 20000]);
    $payment = pendingPaymentFor($member, [$billing]);

    sendWebhook(paidEvent($payment, 'evt_dup'))->assertOk();
    sendWebhook(paidEvent($payment, 'evt_dup'))->assertOk();

    expect(PaymongoWebhookEvent::query()->count())->toBe(1)
        ->and($billing->fresh()->amount_paid)->toBe(20000);
});

it('caps the allocation when a billing was already paid another way', function () {
    $member = Member::factory()->create();
    $billing = Billing::factory()->for($member)->create(['amount' => 20000]);
    $payment = pendingPaymentFor($member, [$billing]);
    $billing->update(['amount_paid' => 15000, 'status' => BillingStatus::PartiallyPaid]);

    sendWebhook(paidEvent($payment));

    expect($billing->fresh())->amount_paid->toBe(20000)->status->toBe(BillingStatus::Paid)
        ->and($payment->items()->sole()->amount)->toBe(5000)
        ->and($payment->fresh()->remarks)->toContain('Unapplied amount: 150.00');
});

it('rejects a webhook with an invalid signature with 401', function () {
    $payment = pendingPaymentFor(Member::factory()->create(), [Billing::factory()->create()]);

    sendWebhook(paidEvent($payment), 't='.time().',te=forged,li=')->assertUnauthorized();

    expect($payment->fresh()->status)->toBe(PaymentStatus::Pending)
        ->and(PaymongoWebhookEvent::query()->count())->toBe(0);
});

it('rejects a replayed webhook older than the tolerance with 401', function () {
    $payment = pendingPaymentFor(Member::factory()->create(), [Billing::factory()->create()]);
    $payload = paidEvent($payment);
    $stale = (new WebhookSignature(WEBHOOK_SECRET))->header(json_encode($payload, JSON_THROW_ON_ERROR), time() - 3600);

    sendWebhook($payload, $stale)->assertUnauthorized();
});

it('accepts a live-mode signature', function () {
    $payment = pendingPaymentFor(Member::factory()->create(), [Billing::factory()->create()]);
    $payload = paidEvent($payment);
    $live = (new WebhookSignature(WEBHOOK_SECRET))->header(json_encode($payload, JSON_THROW_ON_ERROR), livemode: true);

    sendWebhook($payload, $live)->assertOk();

    expect($payment->fresh()->status)->toBe(PaymentStatus::Paid);
});
