<?php

namespace App\Actions\Remittance;

use App\Enums\RemittanceStatus;
use App\Models\Remittance;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Closes a submitted remittance: the receiver confirms or rejects it, or the sender cancels it.
 * Rejecting or cancelling releases its payments so they can be remitted again.
 */
class DecideRemittanceAction
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @throws ValidationException
     */
    public function confirm(Remittance $remittance, User $receiver): Remittance
    {
        return $this->decide($remittance, $receiver, RemittanceStatus::Confirmed, null);
    }

    /**
     * @throws ValidationException
     */
    public function reject(Remittance $remittance, User $receiver, string $reason): Remittance
    {
        return $this->decide($remittance, $receiver, RemittanceStatus::Rejected, $reason);
    }

    /**
     * @throws ValidationException
     */
    public function cancel(Remittance $remittance, User $sender, string $reason): Remittance
    {
        return $this->decide($remittance, $sender, RemittanceStatus::Cancelled, $reason);
    }

    /**
     * @throws ValidationException
     */
    private function decide(Remittance $remittance, User $user, RemittanceStatus $status, ?string $note): Remittance
    {
        return DB::transaction(function () use ($remittance, $user, $status, $note): Remittance {
            /** @var Remittance $locked */
            $locked = Remittance::query()->withoutGlobalScopes()->whereKey($remittance->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== RemittanceStatus::Submitted) {
                throw ValidationException::withMessages(['status' => "This remittance is already {$locked->status->label()}."]);
            }

            $locked->update([
                'status' => $status,
                'decided_by' => $user->id,
                'decided_at' => now(),
                'decision_note' => $note,
            ]);

            if (! $status->isActive()) {
                DB::table('remittance_payment')->where('remittance_id', $locked->id)->update(['active' => null, 'updated_at' => now()]);
            }

            $this->audit->log(
                'remittance_'.$status->value,
                $locked,
                "Remittance {$locked->reference_no} of ".Money::format($locked->amount)." {$status->value}".($note ? ": {$note}" : ''),
            );

            return $locked;
        });
    }
}
