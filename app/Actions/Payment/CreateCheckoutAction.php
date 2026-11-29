<?php

namespace App\Actions\Payment;

use App\Enums\BillingStatus;
use App\Enums\PaymentChannel;
use App\Enums\PaymentStatus;
use App\Models\Billing;
use App\Models\Member;
use App\Models\Payment;
use App\Models\Setting;
use App\Services\AuditLogger;
use App\Services\PayMongo\PayMongoClient;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Creates a pending online payment for the selected billings and opens a PayMongo checkout session.
 */
class CreateCheckoutAction
{
    /**
     * PayMongo's minimum checkout amount, in centavos.
     */
    public const int MINIMUM_AMOUNT = 2000;

    public function __construct(
        private PayMongoClient $paymongo,
        private AuditLogger $audit,
    ) {}

    /**
     * @param  list<int>  $billingIds
     *
     * @throws ValidationException
     * @throws Throwable
     */
    public function handle(Member $member, array $billingIds): Payment
    {
        $billings = Billing::query()
            ->whereBelongsTo($member)
            ->whereIn('id', $billingIds)
            ->whereIn('status', BillingStatus::outstanding())
            ->orderBy('due_date')
            ->get();

        if ($billings->count() !== count(array_unique($billingIds))) {
            throw ValidationException::withMessages(['billing_ids' => 'One or more selected billings can no longer be paid.']);
        }

        $total = (int) $billings->sum(fn (Billing $billing): int => $billing->balance);

        if ($total < self::MINIMUM_AMOUNT) {
            throw ValidationException::withMessages(['billing_ids' => 'The minimum online payment is ₱20.00.']);
        }

        $payment = DB::transaction(function () use ($member, $billings, $total): Payment {
            $payment = Payment::create([
                'member_id' => $member->id,
                'channel' => PaymentChannel::Online,
                'amount' => $total,
                'status' => PaymentStatus::Pending,
            ]);

            foreach ($billings as $billing) {
                $payment->items()->create(['billing_id' => $billing->id, 'amount' => $billing->balance]);
            }

            return $payment;
        });

        try {
            $session = $this->paymongo->createCheckoutSession(
                lineItems: array_values($billings->map(fn (Billing $billing): array => [
                    'name' => mb_substr($billing->description.($billing->period_label ? " ({$billing->period_label})" : ''), 0, 255),
                    'amount' => $billing->balance,
                    'quantity' => 1,
                ])->all()),
                referenceNumber: $payment->reference_no,
                description: Setting::get('org_name')." dues payment {$payment->reference_no}",
                successUrl: route('portal.payments.status', $payment),
                cancelUrl: route('portal.payments.status', ['payment' => $payment, 'cancelled' => 1]),
                metadata: ['payment_id' => $payment->id, 'member_no' => $member->member_no],
                billing: ['name' => $member->full_name, 'email' => (string) $member->email, 'phone' => (string) $member->mobile],
            );
        } catch (Throwable $exception) {
            $payment->update(['status' => PaymentStatus::Failed, 'remarks' => 'Checkout could not be created.']);

            report($exception);

            throw ValidationException::withMessages(['billing_ids' => 'We could not reach the payment provider. Please try again shortly.']);
        }

        $payment->update([
            'paymongo_checkout_id' => $session['id'],
            'checkout_url' => $session['checkout_url'],
        ]);

        $this->audit->log('checkout_created', $payment, "Online checkout {$payment->reference_no} opened for ".number_format($total / 100, 2));

        return $payment;
    }
}
