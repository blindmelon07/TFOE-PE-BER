<?php

namespace App\Policies;

use App\Enums\JurisdictionLevel;
use App\Enums\RemittanceStatus;
use App\Enums\RemittanceType;
use App\Models\Remittance;
use App\Models\User;

/**
 * Only the parties to a remittance act on it: the sending treasurer submits and cancels, the receiving
 * treasurer confirms or rejects. Admins can view but not act, so every peso has an accountable officer.
 */
class RemittancePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('remittances.view');
    }

    /**
     * Visibility is further limited by the remittance jurisdiction scope.
     */
    public function view(User $user, Remittance $remittance): bool
    {
        return $user->can('remittances.view');
    }

    public function create(User $user, RemittanceType $type): bool
    {
        return $user->can('remittances.manage') && $user->level === $type->sender();
    }

    public function confirm(User $user, Remittance $remittance): bool
    {
        return $this->canDecide($user, $remittance, $remittance->type->receiver());
    }

    public function reject(User $user, Remittance $remittance): bool
    {
        return $this->canDecide($user, $remittance, $remittance->type->receiver());
    }

    public function cancel(User $user, Remittance $remittance): bool
    {
        return $this->canDecide($user, $remittance, $remittance->type->sender());
    }

    /**
     * A remittance to an outside receiver (National) is complete once recorded, so nobody decides it.
     */
    private function canDecide(User $user, Remittance $remittance, ?JurisdictionLevel $party): bool
    {
        return $party !== null
            && $user->can('remittances.manage')
            && $remittance->status === RemittanceStatus::Submitted
            && $this->isParty($user, $remittance, $party);
    }

    private function isParty(User $user, Remittance $remittance, JurisdictionLevel $party): bool
    {
        if ($user->level !== $party) {
            return false;
        }

        return match ($party) {
            JurisdictionLevel::Region => true,
            JurisdictionLevel::District => $user->district_id === $remittance->district_id,
            JurisdictionLevel::Club => $user->chapter_id !== null && $user->chapter_id === $remittance->chapter_id,
        };
    }
}
