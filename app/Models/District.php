<?php

namespace App\Models;

use App\Concerns\Auditable;
use App\Concerns\HasGeneratedCode;
use App\Concerns\ScopedToJurisdiction;
use Database\Factories\DistrictFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A district of the region. Clubs (chapters) belong to a district.
 *
 * @property int $id
 * @property string $name
 * @property string $code
 * @property string|null $governor_name
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'code', 'governor_name', 'is_active'])]
class District extends Model
{
    /** @use HasFactory<DistrictFactory> */
    use Auditable, HasFactory, HasGeneratedCode, ScopedToJurisdiction;

    /**
     * @param  Builder<static>  $query
     * @param  list<int>  $chapterIds
     */
    protected static function constrainToChapters(Builder $query, array $chapterIds): void
    {
        $query->whereIn(
            $query->getModel()->qualifyColumn('id'),
            fn ($chapters) => $chapters->select('district_id')->from('chapters')->whereIn('id', $chapterIds),
        );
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
     * @return HasMany<Chapter, $this>
     */
    public function chapters(): HasMany
    {
        return $this->hasMany(Chapter::class);
    }
}
