<?php

namespace App\Models;

use App\Concerns\Auditable;
use App\Concerns\ScopedToJurisdiction;
use App\Enums\OfficerPosition;
use Database\Factories\OfficerTermFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $member_id
 * @property int $chapter_id
 * @property OfficerPosition $position
 * @property Carbon $term_start
 * @property Carbon|null $term_end
 * @property-read Member $member
 * @property-read Chapter $chapter
 */
#[Fillable(['member_id', 'chapter_id', 'position', 'term_start', 'term_end'])]
class OfficerTerm extends Model
{
    /** @use HasFactory<OfficerTermFactory> */
    use Auditable, HasFactory, ScopedToJurisdiction;

    /**
     * @param  Builder<static>  $query
     * @param  list<int>  $chapterIds
     */
    protected static function constrainToChapters(Builder $query, array $chapterIds): void
    {
        $query->whereIn($query->getModel()->qualifyColumn('chapter_id'), $chapterIds);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => OfficerPosition::class,
            'term_start' => 'date',
            'term_end' => 'date',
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
     * @return BelongsTo<Chapter, $this>
     */
    public function chapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class);
    }

    /**
     * @param  Builder<OfficerTerm>  $query
     */
    public function scopeCurrent(Builder $query): void
    {
        $today = now()->toDateString();

        $query->where('term_start', '<=', $today)
            ->where(fn (Builder $query) => $query->whereNull('term_end')->orWhere('term_end', '>=', $today));
    }
}
