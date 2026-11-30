<?php

namespace App\Models;

use App\Enums\MemberStatus;
use Database\Factories\MemberStatusChangeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One entry in a member's status history. Always read through its member, which carries the jurisdiction scope.
 *
 * @property int $id
 * @property int $member_id
 * @property MemberStatus|null $from_status
 * @property MemberStatus $to_status
 * @property Carbon $effective_on
 * @property string|null $reason
 * @property int|null $changed_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Member $member
 * @property-read User|null $changedBy
 */
#[Fillable(['member_id', 'from_status', 'to_status', 'effective_on', 'reason', 'changed_by'])]
class MemberStatusChange extends Model
{
    /** @use HasFactory<MemberStatusChangeFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'from_status' => MemberStatus::class,
            'to_status' => MemberStatus::class,
            'effective_on' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Member, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
