<?php

namespace App\Actions\Payment;

use App\Enums\PaymentStatus;
use App\Models\Billing;
use App\Models\GeneratedDocument;
use App\Models\Payment;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Voids a settled payment, reverses its allocations, and revokes its official receipt.
 */
class VoidPaymentAction
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @throws ValidationException
     */
    public function handle(Payment $payment, string $reason, User $voidedBy): Payment
    {
        return DB::transaction(function () use ($payment, $reason, $voidedBy): Payment {
            /** @var Payment $locked */
            $locked = Payment::query()->whereKey($payment->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== PaymentStatus::Paid) {
                throw ValidationException::withMessages(['reason' => 'Only paid payments can be voided.']);
            }

            $remittance = $locked->remittances()->withoutGlobalScopes()->wherePivot('active', true)->first();

            if ($remittance !== null) {
                throw ValidationException::withMessages([
                    'reason' => "This payment is part of remittance {$remittance->reference_no}. That remittance must be cancelled or rejected before the payment can be voided.",
                ]);
            }

            $locked->load('items');

            $billings = Billing::query()
                ->whereIn('id', $locked->items->pluck('billing_id'))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($locked->items as $item) {
                /** @var Billing $billing */
                $billing = $billings[$item->billing_id];
                $billing->amount_paid = max(0, $billing->amount_paid - $item->amount);
                $billing->refreshStatus();
                $billing->save();
            }

            $locked->update([
                'status' => PaymentStatus::Voided,
                'voided_at' => now(),
                'voided_by' => $voidedBy->id,
                'void_reason' => $reason,
            ]);

            GeneratedDocument::query()
                ->where('payment_id', $locked->id)
                ->whereNull('revoked_at')
                ->get()
                ->each(fn (GeneratedDocument $document) => $document->update([
                    'revoked_at' => now(),
                    'revoke_reason' => "Payment voided: {$reason}",
                ]));

            $this->audit->log('payment_voided', $locked, "Payment {$locked->reference_no} voided: {$reason}");

            return $locked->refresh();
        });
    }
}
