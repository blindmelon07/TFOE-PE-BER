<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * When a member first saw an announcement on the portal.
 *
 * @property int $id
 * @property int $announcement_id
 * @property int $member_id
 * @property Carbon $read_at
 */
#[Fillable(['announcement_id', 'member_id', 'read_at'])]
class AnnouncementRead extends Model
{
    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    /**
     * Record that the member has seen these announcements. Only the first view is kept.
     *
     * @param  Collection<int, Announcement>  $announcements
     */
    public static function record(Member $member, Collection $announcements): void
    {
        if ($announcements->isEmpty()) {
            return;
        }

        static::query()->insertOrIgnore($announcements->map(fn (Announcement $announcement): array => [
            'announcement_id' => $announcement->id,
            'member_id' => $member->id,
            'read_at' => now(),
        ])->all());
    }

    /**
     * @return BelongsTo<Announcement, $this>
     */
    public function announcement(): BelongsTo
    {
        return $this->belongsTo(Announcement::class)->withoutGlobalScope(Announcement::JURISDICTION_SCOPE);
    }

    /**
     * @return BelongsTo<Member, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class)->withoutGlobalScope(Member::JURISDICTION_SCOPE);
    }
}
