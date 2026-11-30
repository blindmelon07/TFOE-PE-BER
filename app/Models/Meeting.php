<?php

namespace App\Models;

use App\Concerns\Auditable;
use App\Concerns\ScopedToJurisdiction;
use App\Enums\JurisdictionLevel;
use App\Enums\MeetingType;
use Database\Factories\MeetingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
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
    use Auditable, HasFactory, ScopedToJurisdiction;

    /**
     * Officers see their clubs' meetings, the events of the districts those clubs belong to, and every region event.
     *
     * @param  Builder<static>  $query
     * @param  list<int>  $chapterIds
     */
    protected static function constrainToChapters(Builder $query, array $chapterIds): void
    {
        // A district officer also sees their own district's events before any club is assigned to the district.
        $ownDistrictId = auth()->user() instanceof User ? auth()->user()->district_id : null;

        $query->where(fn (Builder $query) => $query
            ->where(fn (Builder $query) => $query
                ->where('meetings.level', JurisdictionLevel::Club->value)
                ->whereIn('meetings.chapter_id', $chapterIds))
            ->orWhere(fn (Builder $query) => $query
                ->where('meetings.level', JurisdictionLevel::District->value)
                ->whereIn('meetings.district_id', fn ($chapters) => $chapters
                    ->select('district_id')
                    ->from('chapters')
                    ->whereIn('id', $chapterIds)
                    ->whereNotNull('district_id')))
            ->when($ownDistrictId, fn (Builder $query, int $districtId) => $query->orWhere(fn (Builder $query) => $query
                ->where('meetings.level', JurisdictionLevel::District->value)
                ->where('meetings.district_id', $districtId)))
            ->orWhere('meetings.level', JurisdictionLevel::Region->value));
    }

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
     * @return BelongsTo<Chapter, $this>
     */
    public function chapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class)->withoutGlobalScope(Chapter::JURISDICTION_SCOPE);
    }

    /**
     * @return BelongsTo<District, $this>
     */
    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class)->withoutGlobalScope(District::JURISDICTION_SCOPE);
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

    public function isClubMeeting(): bool
    {
        return $this->level === JurisdictionLevel::Club;
    }

    /**
     * Who hosts the meeting, e.g. "Bulan Eagles Club", "North District", "Region".
     */
    public function hostName(): string
    {
        return match ($this->level) {
            JurisdictionLevel::Club => $this->chapter->name ?? 'Club',
            JurisdictionLevel::District => $this->district->name ?? 'District',
            JurisdictionLevel::Region => 'Region',
        };
    }

    /**
     * Members who may be marked for this meeting: the club's members for a club meeting, members of the district's
     * clubs for a district event, and anyone for a region event. Archived members are excluded.
     *
     * @return Builder<Member>
     */
    public function eligibleMembers(): Builder
    {
        $members = Member::query()->withoutGlobalScope(Member::JURISDICTION_SCOPE);

        return match ($this->level) {
            JurisdictionLevel::Club => $members->where('chapter_id', $this->chapter_id),
            JurisdictionLevel::District => $members->whereIn('chapter_id', fn ($chapters) => $chapters
                ->select('id')
                ->from('chapters')
                ->where('district_id', $this->district_id)),
            JurisdictionLevel::Region => $members,
        };
    }
}
