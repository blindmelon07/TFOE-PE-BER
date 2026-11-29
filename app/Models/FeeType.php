<?php

namespace App\Models;

use App\Concerns\Auditable;
use App\Enums\FeeFrequency;
use Database\Factories\FeeTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $code
 * @property string|null $description
 * @property int $amount Amount in centavos
 * @property int $district_share Fixed part of the amount owed to the district, in centavos
 * @property int $region_share Fixed part of the amount owed to the region, in centavos
 * @property FeeFrequency $frequency
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'code', 'description', 'amount', 'district_share', 'region_share', 'frequency', 'is_active'])]
class FeeType extends Model
{
    /** @use HasFactory<FeeTypeFactory> */
    use Auditable, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'district_share' => 'integer',
            'region_share' => 'integer',
            'frequency' => FeeFrequency::class,
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Billing, $this>
     */
    public function billings(): HasMany
    {
        return $this->hasMany(Billing::class);
    }

    /**
     * District and regional shares for a billing of the given amount. A billing at the standard
     * amount carries the standard shares; a custom amount carries proportionally scaled shares.
     *
     * @return array{district_share: int, region_share: int}
     */
    public function sharesFor(int $amount): array
    {
        if ($this->amount <= 0 || $amount === $this->amount) {
            return ['district_share' => $this->district_share, 'region_share' => $this->region_share];
        }

        return [
            'district_share' => intdiv($this->district_share * $amount, $this->amount),
            'region_share' => intdiv($this->region_share * $amount, $this->amount),
        ];
    }
}
