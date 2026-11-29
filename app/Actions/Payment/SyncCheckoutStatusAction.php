<?php

namespace App\Actions\Payment;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Services\PayMongo\PayMongoClient;
use Illuminate\Support\Carbon;

/**
 * Applies the state of a PayMongo checkout session to a local payment.
 * Used by the webhook job and the manual "re-sync" button.
 */
class SyncCheckoutStatusAction
{
    public function __construct(
        private PayMongoClient $paymongo,
        private MarkPaymentPaidAction $markPaid,
    ) {}

    /**
     * Fetch the checkout session from PayMongo and apply it.
     */
    public function handle(Payment $payment): Payment
    {
        if ($payment->paymongo_checkout_id === null || $payment->status !== PaymentStatus::Pending) {
            return $payment;
        }

        $session = $this->paymongo->retrieveCheckoutSession($payment->paymongo_checkout_id);

        return $this->apply($payment, (array) ($session['attributes'] ?? []));
    }

    /**
     * Apply checkout session attributes (as received from the API or a webhook) to the payment.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function apply(Payment $payment, array $attributes): Payment
    {
        /** @var list<array<string, mixed>> $payments */
        $payments = $attributes['payments'] ?? [];

        foreach ($payments as $paymongoPayment) {
            $paymentAttributes = (array) ($paymongoPayment['attributes'] ?? []);

            if (($paymentAttributes['status'] ?? null) !== 'paid') {
                continue;
            }

            $method = PaymentMethod::fromPayMongo(
                $attributes['payment_method_used'] ?? $paymentAttributes['source']['type'] ?? null,
            );

            $paidAt = isset($paymentAttributes['paid_at'])
                ? Carbon::createFromTimestamp((int) $paymentAttributes['paid_at'], config('app.timezone'))
                : null;

            return $this->markPaid->handle($payment, $method, (string) ($paymongoPayment['id'] ?? ''), $paidAt);
        }

        if (($attributes['status'] ?? null) === 'expired' && $payment->status === PaymentStatus::Pending) {
            $payment->update(['status' => PaymentStatus::Expired]);
        }

        return $payment;
    }
}
