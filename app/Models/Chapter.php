<?php

namespace App\Models;

use App\Concerns\Auditable;
use App\Concerns\HasGeneratedCode;
use App\Concerns\ScopedToJurisdiction;
use Database\Factories\ChapterFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $district_id
 * @property string $name
 * @property string $code
 * @property string|null $location
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read District|null $district
 */
#[Fillable(['district_id', 'name', 'code', 'location', 'is_active'])]
class Chapter extends Model
{
    /** @use HasFactory<ChapterFactory> */
    use Auditable, HasFactory, HasGeneratedCode, ScopedToJurisdiction;

    /**
     * @param  Builder<static>  $query
     * @param  list<int>  $chapterIds
     */
    protected static function constrainToChapters(Builder $query, array $chapterIds): void
    {
        $query->whereIn($query->getModel()->qualifyColumn('id'), $chapterIds);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<District, $this>
     */
    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    /**
     * @return HasMany<Member, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(Member::class);
    }

    /**
     * @return HasMany<OfficerTerm, $this>
     */
    public function officerTerms(): HasMany
    {
        return $this->hasMany(OfficerTerm::class);
    }
}
