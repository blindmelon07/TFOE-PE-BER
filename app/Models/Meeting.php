<?php

namespace App\Models;

use App\Concerns\Auditable;
use App\Concerns\HostedAtJurisdiction;
use App\Concerns\ScopedToJurisdiction;
use App\Enums\JurisdictionLevel;
use App\Enums\MeetingType;
use Database\Factories\MeetingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A club meeting (roll call of the club's members) or a district or region event (attendees from any club in the area).
 *
 * @property int $id
 * @property JurisdictionLevel $level
 * @property int|null $chapter_id Set for club meetings.
 * @property int|null $district_id Set for district events.
 * @property MeetingType $type
 * @property string $title
 * @property Carbon $held_on
 * @property string|null $starts_at
 * @property string|null $location
 * @property string|null $notes
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Chapter|null $chapter
 * @property-read District|null $district
 * @property-read User|null $creator
 * @property-read Collection<int, MeetingAttendance> $attendances
 */
#[Fillable(['level', 'chapter_id', 'district_id', 'type', 'title', 'held_on', 'starts_at', 'location', 'notes', 'created_by'])]
class Meeting extends Model
{
    /** @use HasFactory<MeetingFactory> */
    use Auditable, HasFactory, HostedAtJurisdiction, ScopedToJurisdiction;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'level' => JurisdictionLevel::class,
            'type' => MeetingType::class,
            'held_on' => 'date',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<MeetingAttendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(MeetingAttendance::class);
    }
}
