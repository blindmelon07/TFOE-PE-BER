<?php

namespace App\Models;

use App\Enums\AttendanceStatus;
use Database\Factories\MeetingAttendanceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One member's mark for one meeting. Always read through its meeting or member, which carry the jurisdiction scope.
 *
 * @property int $id
 * @property int $meeting_id
 * @property int $member_id
 * @property AttendanceStatus $status
 * @property string|null $note
 * @property int|null $recorded_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Meeting $meeting
 * @property-read Member $member
 */
#[Fillable(['meeting_id', 'member_id', 'status', 'note', 'recorded_by'])]
class MeetingAttendance extends Model
{
    /** @use HasFactory<MeetingAttendanceFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => AttendanceStatus::class,
        ];
    }

    /**
     * @return BelongsTo<Meeting, $this>
     */
    public function meeting(): BelongsTo
    {
        return $this->belongsTo(Meeting::class)->withoutGlobalScope(Meeting::JURISDICTION_SCOPE);
    }

    /**
     * @return BelongsTo<Member, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class)->withoutGlobalScope(Member::JURISDICTION_SCOPE)->withTrashed();
    }
}
