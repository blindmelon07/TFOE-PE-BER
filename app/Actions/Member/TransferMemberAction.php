<?php

namespace App\Actions\Member;

use App\Enums\TransferStatus;
use App\Models\Chapter;
use App\Models\Member;
use App\Models\MemberTransfer;
use App\Models\OfficerTerm;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Moves members between clubs. The sending club requests a transfer and the receiving club accepts or declines it;
 * an admin's request completes at once. Payments stay with the club that collected them, while billings and
 * documents follow the member.
 */
class TransferMemberAction
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @throws ValidationException
     */
    public function request(Member $member, Chapter $destination, ?string $reason, User $requestedBy): MemberTransfer
    {
        return DB::transaction(function () use ($member, $destination, $reason, $requestedBy): MemberTransfer {
            $locked = $this->lockMember($member);

            if ($destination->id === $locked->chapter_id) {
                throw ValidationException::withMessages(['to_chapter_id' => 'The member already belongs to this club.']);
            }

            if (! $destination->is_active) {
                throw ValidationException::withMessages(['to_chapter_id' => "{$destination->name} is not an active club."]);
            }

            if (MemberTransfer::query()->withoutGlobalScopes()->where('member_id', $locked->id)->pending()->exists()) {
                throw ValidationException::withMessages(['to_chapter_id' => 'This member already has a transfer awaiting acceptance.']);
            }

            $this->ensureCleared($locked);

            $transfer = MemberTransfer::query()->create([
                'member_id' => $locked->id,
                'from_chapter_id' => $locked->chapter_id,
                'to_chapter_id' => $destination->id,
                'status' => TransferStatus::Pending,
                'reason' => blank($reason) ? null : $reason,
                'requested_by' => $requestedBy->id,
            ]);

            $this->audit->log('transfer_requested', $transfer, "Transfer of {$locked->full_name} to {$destination->name} requested");

            if ($requestedBy->isAdmin()) {
                $this->complete($transfer, $locked, $requestedBy, null);
            }

            return $transfer;
        });
    }

    /**
     * @throws ValidationException
     */
    public function accept(MemberTransfer $transfer, User $acceptedBy, ?string $note = null): MemberTransfer
    {
        return DB::transaction(function () use ($transfer, $acceptedBy, $note): MemberTransfer {
            $locked = $this->lockPending($transfer);
            $member = $this->lockMember($locked->member);

            if ($member->chapter_id !== $locked->from_chapter_id) {
                throw ValidationException::withMessages(['status' => 'The member is no longer in the requesting club. Ask that club to cancel this transfer.']);
            }

            $this->ensureCleared($member);
            $this->complete($locked, $member, $acceptedBy, $note);

            return $locked;
        });
    }

    /**
     * @throws ValidationException
     */
    public function decline(MemberTransfer $transfer, User $declinedBy, string $note): MemberTransfer
    {
        return $this->close($transfer, $declinedBy, TransferStatus::Declined, $note);
    }

    /**
     * @throws ValidationException
     */
    public function cancel(MemberTransfer $transfer, User $cancelledBy, string $note): MemberTransfer
    {
        return $this->close($transfer, $cancelledBy, TransferStatus::Cancelled, $note);
    }

    /**
     * Move the member, end their officer terms in the old club, and mark the transfer completed.
     */
    private function complete(MemberTransfer $transfer, Member $member, User $decidedBy, ?string $note): void
    {
        $member->update(['chapter_id' => $transfer->to_chapter_id]);

        OfficerTerm::query()
            ->withoutGlobalScope(OfficerTerm::JURISDICTION_SCOPE)
            ->where('member_id', $member->id)
            ->where('chapter_id', $transfer->from_chapter_id)
            ->current()
            ->update(['term_end' => now()->toDateString()]);

        $transfer->update([
            'status' => TransferStatus::Completed,
            'decided_by' => $decidedBy->id,
            'decided_at' => now(),
            'decision_note' => blank($note) ? null : $note,
        ]);

        $this->audit->log('transfer_completed', $transfer, "{$member->full_name} transferred to {$transfer->toChapter->name}");
    }

    /**
     * @throws ValidationException
     */
    private function close(MemberTransfer $transfer, User $user, TransferStatus $status, string $note): MemberTransfer
    {
        return DB::transaction(function () use ($transfer, $user, $status, $note): MemberTransfer {
            $locked = $this->lockPending($transfer);

            $locked->update([
                'status' => $status,
                'decided_by' => $user->id,
                'decided_at' => now(),
                'decision_note' => $note,
            ]);

            $this->audit->log('transfer_'.$status->value, $locked, "Transfer of {$locked->member->full_name} {$status->value}: {$note}");

            return $locked;
        });
    }

    /**
     * @throws ValidationException
     */
    private function ensureCleared(Member $member): void
    {
        if (! $member->isInGoodStanding()) {
            throw ValidationException::withMessages([
                'to_chapter_id' => 'Only active members in good standing can transfer. Settle dues overdue past the grace period first.',
            ]);
        }
    }

    /**
     * @throws ValidationException
     */
    private function lockPending(MemberTransfer $transfer): MemberTransfer
    {
        /** @var MemberTransfer $locked */
        $locked = MemberTransfer::query()->withoutGlobalScopes()->whereKey($transfer->getKey())->lockForUpdate()->firstOrFail();

        if ($locked->status !== TransferStatus::Pending) {
            throw ValidationException::withMessages(['status' => "This transfer is already {$locked->status->label()}."]);
        }

        return $locked;
    }

    private function lockMember(Member $member): Member
    {
        /** @var Member $locked */
        $locked = Member::query()->withoutGlobalScope(Member::JURISDICTION_SCOPE)->whereKey($member->getKey())->lockForUpdate()->firstOrFail();

        return $locked;
    }
}
