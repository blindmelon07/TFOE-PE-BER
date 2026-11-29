<?php

namespace App\Actions\Payment;

use App\Enums\BillingStatus;
use App\Enums\PaymentChannel;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Billing;
use App\Models\Member;
use App\Models\Payment;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Records a cash / bank / over-the-counter payment entered by a treasurer.
 */
class RecordManualPaymentAction
{
    public function __construct(private MarkPaymentPaidAction $markPaid) {}

    /**
     * @param  array<int, int>  $allocations  billing id => amount in centavos
     *
     * @throws ValidationException
     */
    public function handle(
        Member $member,
        array $allocations,
        PaymentMethod $method,
        User $recordedBy,
        ?CarbonInterface $paidAt = null,
        ?string $remarks = null,
    ): Payment {
        $allocations = array_filter($allocations, fn (int $amount): bool => $amount > 0);

        if ($allocations === []) {
            throw ValidationException::withMessages(['allocations' => 'Enter an amount for at least one billing.']);
        }

        $billings = Billing::query()
            ->whereBelongsTo($member)
            ->whereIn('id', array_keys($allocations))
            ->whereIn('status', BillingStatus::outstanding())
            ->get()
            ->keyBy('id');

        foreach ($allocations as $billingId => $amount) {
            $billing = $billings->get($billingId);

            if ($billing === null) {
                throw ValidationException::withMessages(['allocations' => 'One or more billings can no longer be paid.']);
            }

            if ($amount > $billing->balance) {
                throw ValidationException::withMessages([
                    "allocations.{$billingId}" => "Amount exceeds the balance of {$billing->reference_no}.",
                ]);
            }
        }

        $payment = DB::transaction(function () use ($member, $allocations, $method, $recordedBy, $remarks): Payment {
            $payment = Payment::create([
                'member_id' => $member->id,
                'channel' => PaymentChannel::Manual,
                'method' => $method,
                'amount' => array_sum($allocations),
                'status' => PaymentStatus::Pending,
                'recorded_by' => $recordedBy->id,
                'remarks' => $remarks,
            ]);

            foreach ($allocations as $billingId => $amount) {
                $payment->items()->create(['billing_id' => $billingId, 'amount' => $amount]);
            }

            return $payment;
        });

        return $this->markPaid->handle($payment, $method, paidAt: $paidAt);
    }
}
