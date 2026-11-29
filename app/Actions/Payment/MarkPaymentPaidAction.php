<?php

namespace App\Actions\Payment;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Jobs\IssueOfficialReceipt;
use App\Models\Billing;
use App\Models\Payment;
use App\Models\Setting;
use App\Services\AuditLogger;
use App\Services\SequenceGenerator;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Settles a payment: allocates it to its billings, assigns the OR number, and queues the receipt.
 * Safe to call more than once; a payment that is already paid is returned untouched.
 */
class MarkPaymentPaidAction
{
    public function __construct(
        private SequenceGenerator $sequences,
        private AuditLogger $audit,
    ) {}

    public function handle(
        Payment $payment,
        ?PaymentMethod $method = null,
        ?string $paymongoPaymentId = null,
        ?CarbonInterface $paidAt = null,
    ): Payment {
        $payment = DB::transaction(function () use ($payment, $method, $paymongoPaymentId, $paidAt): Payment {
            /** @var Payment $locked */
            $locked = Payment::query()->whereKey($payment->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status === PaymentStatus::Paid || $locked->status === PaymentStatus::Voided) {
                return $locked;
            }

            $locked->load('items');

            $billings = Billing::query()
                ->whereIn('id', $locked->items->pluck('billing_id'))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $applied = 0;

            foreach ($locked->items as $item) {
                /** @var Billing $billing */
                $billing = $billings[$item->billing_id];
                $amount = min($item->amount, $billing->balance);

                $item->fill(['amount' => $amount, ...$billing->sharesOfPayment($amount, $billing->amount_paid)]);
                $item->save();

                $billing->amount_paid += $amount;
                $billing->refreshStatus();
                $billing->save();

                $applied += $amount;
            }

            $unapplied = $locked->amount - $applied;

            $locked->fill([
                'status' => PaymentStatus::Paid,
                'method' => $method ?? $locked->method,
                'paymongo_payment_id' => $paymongoPaymentId ?? $locked->paymongo_payment_id,
                'paid_at' => $paidAt ?? now(),
                'or_number' => $this->sequences->next('official_receipt', (string) Setting::get('or_prefix')),
                'remarks' => $unapplied > 0
                    ? trim(($locked->remarks ?? '').' Unapplied amount: '.number_format($unapplied / 100, 2).'.')
                    : $locked->remarks,
            ])->save();

            $this->audit->log(
                'payment_paid',
                $locked,
                "Payment {$locked->reference_no} settled with OR {$locked->or_number}",
                null,
                ['amount' => $locked->amount, 'method' => $locked->method?->value, 'or_number' => $locked->or_number],
            );

            IssueOfficialReceipt::dispatch($locked->id)->afterCommit();

            return $locked;
        });

        return $payment->refresh();
    }
}
