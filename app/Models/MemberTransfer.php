<?php

namespace App\Models;

use App\Concerns\Auditable;
use App\Concerns\ScopedToJurisdiction;
use App\Enums\TransferStatus;
use Database\Factories\MemberTransferFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A member's move from one club to another. The sending club requests it and the receiving club accepts or
 * declines; both clubs (and their district and region officers) can see it.
 *
 * @property int $id
 * @property int $member_id
 * @property int $from_chapter_id
 * @property int $to_chapter_id
 * @property TransferStatus $status
 * @property string|null $reason
 * @property int|null $requested_by
 * @property int|null $decided_by
 * @property Carbon|null $decided_at
 * @property string|null $decision_note
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Member $member
 * @property-read Chapter $fromChapter
 * @property-read Chapter $toChapter
 * @property-read User|null $requester
 * @property-read User|null $decider
 */
#[Fillable([
    'member_id', 'from_chapter_id', 'to_chapter_id', 'status', 'reason', 'requested_by', 'decided_by', 'decided_at',
    'decision_note',
])]
class MemberTransfer extends Model
{
    /** @use HasFactory<MemberTransferFactory> */
    use Auditable, HasFactory, ScopedToJurisdiction;

    /**
     * @param  Builder<static>  $query
     * @param  list<int>  $chapterIds
     */
    protected static function constrainToChapters(Builder $query, array $chapterIds): void
    {
        $query->where(fn (Builder $query) => $query
            ->whereIn($query->getModel()->qualifyColumn('from_chapter_id'), $chapterIds)
            ->orWhereIn($query->getModel()->qualifyColumn('to_chapter_id'), $chapterIds));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => TransferStatus::class,
            'decided_at' => 'datetime',
        ];
    }

    /**
     * The member may now belong to a club outside the viewer's jurisdiction; the transfer itself is still visible.
     *
     * @return BelongsTo<Member, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class)->withoutGlobalScope(Member::JURISDICTION_SCOPE);
    }

    /**
     * @return BelongsTo<Chapter, $this>
     */
    public function fromChapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class, 'from_chapter_id')->withoutGlobalScope(Chapter::JURISDICTION_SCOPE);
    }

    /**
     * @return BelongsTo<Chapter, $this>
     */
    public function toChapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class, 'to_chapter_id')->withoutGlobalScope(Chapter::JURISDICTION_SCOPE);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /**
     * @param  Builder<MemberTransfer>  $query
     */
    public function scopePending(Builder $query): void
    {
        $query->where('status', TransferStatus::Pending);
    }
}
