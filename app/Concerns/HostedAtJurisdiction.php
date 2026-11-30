<?php

namespace App\Concerns;

use App\Enums\JurisdictionLevel;
use App\Models\Chapter;
use App\Models\District;
use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * For records hosted by a club, a district, or the region (meetings, announcements). Requires `level`, `chapter_id`
 * (set for club level), and `district_id` (set for district level) columns, a `level` cast to JurisdictionLevel, and
 * the ScopedToJurisdiction trait.
 *
 * Officers see records of their own clubs, of the districts those clubs belong to (or their own district), and every
 * region record.
 *
 * @property JurisdictionLevel $level
 * @property int|null $chapter_id
 * @property int|null $district_id
 * @property-read Chapter|null $chapter
 * @property-read District|null $district
 *
 * @mixin Model
 */
trait HostedAtJurisdiction
{
    /**
     * @param  Builder<static>  $query
     * @param  list<int>  $chapterIds
     */
    protected static function constrainToChapters(Builder $query, array $chapterIds): void
    {
        $table = $query->getModel()->getTable();
        // A district officer also sees their own district's records before any club is assigned to the district.
        $ownDistrictId = auth()->user() instanceof User ? auth()->user()->district_id : null;

        $query->where(fn (Builder $query) => $query
            ->where(fn (Builder $query) => $query
                ->where("{$table}.level", JurisdictionLevel::Club->value)
                ->whereIn("{$table}.chapter_id", $chapterIds))
            ->orWhere(fn (Builder $query) => $query
                ->where("{$table}.level", JurisdictionLevel::District->value)
                ->whereIn("{$table}.district_id", fn ($chapters) => $chapters
                    ->select('district_id')
                    ->from('chapters')
                    ->whereIn('id', $chapterIds)
                    ->whereNotNull('district_id')))
            ->when($ownDistrictId, fn (Builder $query, int $districtId) => $query->orWhere(fn (Builder $query) => $query
                ->where("{$table}.level", JurisdictionLevel::District->value)
                ->where("{$table}.district_id", $districtId)))
            ->orWhere("{$table}.level", JurisdictionLevel::Region->value));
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

    public function isClubLevel(): bool
    {
        return $this->level === JurisdictionLevel::Club;
    }

    /**
     * Who hosts the record, e.g. "Bulan Eagles Club", "North District", "Region".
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
     * Members the record is for: the club's members, members of the district's clubs, or everyone for the region.
     *
     * @return Builder<Member>
     */
    public function audienceMembers(): Builder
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

    /**
     * Records whose audience includes the member.
     *
     * @param  Builder<static>  $query
     */
    public function scopeForMember(Builder $query, Member $member): void
    {
        $table = $query->getModel()->getTable();
        $districtId = Chapter::query()->withoutGlobalScope(Chapter::JURISDICTION_SCOPE)->whereKey($member->chapter_id)->value('district_id');

        $query->where(fn (Builder $query) => $query
            ->where(fn (Builder $query) => $query
                ->where("{$table}.level", JurisdictionLevel::Club->value)
                ->where("{$table}.chapter_id", $member->chapter_id))
            ->when($districtId, fn (Builder $query, int $districtId) => $query->orWhere(fn (Builder $query) => $query
                ->where("{$table}.level", JurisdictionLevel::District->value)
                ->where("{$table}.district_id", $districtId)))
            ->orWhere("{$table}.level", JurisdictionLevel::Region->value));
    }
}
