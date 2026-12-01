<?php

namespace App\Policies;

use App\Enums\JurisdictionLevel;
use App\Models\Chapter;
use App\Models\LetterOfIntent;
use App\Models\Member;
use App\Models\User;

/**
 * Secretaries prepare letters of intent and record their applicants' (5) I's: a club secretary for their club, a
 * district secretary for their district, and a regional secretary for any club or district. Admins pass every check
 * (Gate::before).
 */
class LetterOfIntentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('members.view');
    }

    public function view(User $user, LetterOfIntent $letter): bool
    {
        return $user->can('members.view');
    }

    /**
     * Whether the user may prepare a letter for this club or district.
     */
    public function prepare(User $user, ?JurisdictionLevel $level, ?int $chapterId, ?int $districtId): bool
    {
        if (! $user->can('applicants.manage') || ! in_array($level, [JurisdictionLevel::Club, JurisdictionLevel::District], true)) {
            return false;
        }

        return $user->level === JurisdictionLevel::Region || $user->hostsAt($level, $chapterId, $districtId);
    }

    public function manage(User $user, LetterOfIntent $letter): bool
    {
        return $this->prepare($user, $letter->level, $letter->chapter_id, $letter->district_id);
    }

    /**
     * Whether the user may record the applicant's (5) I's.
     */
    public function manageApplicant(User $user, Member $member): bool
    {
        if (! $user->can('applicants.manage')) {
            return false;
        }

        return match ($user->level) {
            JurisdictionLevel::Region => true,
            JurisdictionLevel::District => $user->district_id !== null && Chapter::query()
                ->withoutGlobalScope(Chapter::JURISDICTION_SCOPE)
                ->whereKey($member->chapter_id)
                ->value('district_id') === $user->district_id,
            JurisdictionLevel::Club => $user->chapter_id === $member->chapter_id,
            null => false,
        };
    }
}
