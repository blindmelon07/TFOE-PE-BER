<?php

namespace App\Models;

use App\Concerns\Auditable;
use App\Enums\FeeFrequency;
use App\Enums\ShareAllocation;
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
 * @property int $national_share Fixed part of the amount owed to National, in centavos
 * @property FeeFrequency $frequency
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'code', 'description', 'amount', 'district_share', 'region_share', 'national_share', 'frequency', 'is_active'])]
class FeeType extends Model
{
    /** @use HasFactory<FeeTypeFactory> */
    use Auditable, HasFactory;

    /**
     * Shares default to zero: the money belongs to the club unless a share says otherwise.
     *
     * @var array<string, int>
     */
    protected $attributes = [
        'district_share' => 0,
        'region_share' => 0,
        'national_share' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'district_share' => 'integer',
            'region_share' => 'integer',
            'national_share' => 'integer',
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
     * Line items as printed on the schedule of fees.
     *
     * @return HasMany<FeeTypeItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(FeeTypeItem::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Replace the line items. When there are items, the fee amount and the shares are their totals;
     * a fee without items keeps its amount and belongs entirely to the club.
     *
     * @param  list<array{name: string, amount: int, allocation: ShareAllocation}>  $items
     */
    public function syncItems(array $items): void
    {
        $this->items()->delete();

        $shares = ['district_share' => 0, 'region_share' => 0, 'national_share' => 0];

        foreach (array_values($items) as $index => $item) {
            $this->items()->create([...$item, 'sort_order' => $index]);

            if ($column = $item['allocation']->shareColumn()) {
                $shares[$column] += $item['amount'];
            }
        }

        $this->update($items === [] ? $shares : [...$shares, 'amount' => array_sum(array_column($items, 'amount'))]);
        $this->unsetRelation('items');
    }

    /**
     * District, regional, and national shares for a billing of the given amount. A billing at the
     * standard amount carries the standard shares; a custom amount carries proportionally scaled shares.
     *
     * @return array{district_share: int, region_share: int, national_share: int}
     */
    public function sharesFor(int $amount): array
    {
        $shares = [
            'district_share' => $this->district_share,
            'region_share' => $this->region_share,
            'national_share' => $this->national_share,
        ];

        if ($this->amount <= 0 || $amount === $this->amount) {
            return $shares;
        }

        return array_map(fn (int $share): int => intdiv($share * $amount, $this->amount), $shares);
    }

    /**
     * Line items to copy onto a billing of the given amount. Only a billing at the standard amount is
     * itemized; a custom amount would not match the printed breakdown.
     *
     * @return list<array{name: string, amount: int, allocation: string, sort_order: int}>
     */
    public function billingItemsFor(int $amount): array
    {
        if ($amount !== $this->amount) {
            return [];
        }

        return array_values($this->items->map(fn (FeeTypeItem $item): array => [
            'name' => $item->name,
            'amount' => $item->amount,
            'allocation' => $item->allocation->value,
            'sort_order' => $item->sort_order,
        ])->all());
    }
}
