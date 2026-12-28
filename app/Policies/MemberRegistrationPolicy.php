<?php

namespace App\Policies;

use App\Models\MemberRegistration;
use App\Models\User;

/**
 * Only the secretary of the chosen club handles a registration. Admins pass every check (Gate::before).
 */
class MemberRegistrationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('members.manage');
    }

    public function view(User $user, MemberRegistration $registration): bool
    {
        return $this->decide($user, $registration);
    }

    public function decide(User $user, MemberRegistration $registration): bool
    {
        if (! $user->can('members.manage')) {
            return false;
        }

        $chapterIds = $user->manageableChapterIds();

        return $chapterIds === null || in_array($registration->chapter_id, $chapterIds, true);
    }
}
