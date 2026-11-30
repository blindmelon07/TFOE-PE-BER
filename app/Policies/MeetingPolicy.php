<?php

namespace App\Policies;

use App\Enums\JurisdictionLevel;
use App\Models\Meeting;
use App\Models\User;

/**
 * Secretaries run the meetings of their own level: a club secretary their club's meetings, a district secretary their
 * district's events, a regional secretary region events. Everyone with member access can view what the jurisdiction
 * scope shows them. Admins pass every check (Gate::before).
 */
class MeetingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('members.view');
    }

    public function view(User $user, Meeting $meeting): bool
    {
        return $user->can('members.view');
    }

    /**
     * Whether the user may create or run a meeting hosted at this level, club, or district.
     */
    public function host(User $user, ?JurisdictionLevel $level, ?int $chapterId, ?int $districtId): bool
    {
        if ($level === null || ! $user->can('meetings.manage') || $user->level !== $level) {
            return false;
        }

        return match ($level) {
            JurisdictionLevel::Club => $chapterId !== null && $user->chapter_id === $chapterId,
            JurisdictionLevel::District => $districtId !== null && $user->district_id === $districtId,
            JurisdictionLevel::Region => true,
        };
    }

    public function manage(User $user, Meeting $meeting): bool
    {
        return $this->host($user, $meeting->level, $meeting->chapter_id, $meeting->district_id);
    }
}
