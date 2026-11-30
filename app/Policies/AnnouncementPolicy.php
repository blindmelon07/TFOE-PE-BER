<?php

namespace App\Policies;

use App\Enums\JurisdictionLevel;
use App\Models\Announcement;
use App\Models\User;

/**
 * Secretaries and presidents post announcements at their own level. Every officer can read what the jurisdiction scope
 * shows them. Admins pass every check (Gate::before).
 */
class AnnouncementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    public function host(User $user, ?JurisdictionLevel $level, ?int $chapterId, ?int $districtId): bool
    {
        return $user->can('announcements.manage') && $user->hostsAt($level, $chapterId, $districtId);
    }

    public function manage(User $user, Announcement $announcement): bool
    {
        return $this->host($user, $announcement->level, $announcement->chapter_id, $announcement->district_id);
    }
}
