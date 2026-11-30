<?php

namespace App\Policies;

use App\Enums\TransferStatus;
use App\Models\Member;
use App\Models\MemberTransfer;
use App\Models\User;

/**
 * The sending club requests and cancels a transfer; the receiving club accepts or declines it. District and region
 * officers only view. Admins pass every check (Gate::before) and their requests complete at once.
 */
class MemberTransferPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('members.view');
    }

    public function request(User $user, Member $member): bool
    {
        return $this->managesClub($user, $member->chapter_id);
    }

    public function accept(User $user, MemberTransfer $transfer): bool
    {
        return $transfer->status === TransferStatus::Pending && $this->managesClub($user, $transfer->to_chapter_id);
    }

    public function decline(User $user, MemberTransfer $transfer): bool
    {
        return $this->accept($user, $transfer);
    }

    public function cancel(User $user, MemberTransfer $transfer): bool
    {
        return $transfer->status === TransferStatus::Pending && $this->managesClub($user, $transfer->from_chapter_id);
    }

    private function managesClub(User $user, int $chapterId): bool
    {
        if (! $user->can('members.manage')) {
            return false;
        }

        $chapterIds = $user->manageableChapterIds();

        return $chapterIds === null || in_array($chapterId, $chapterIds, true);
    }
}
