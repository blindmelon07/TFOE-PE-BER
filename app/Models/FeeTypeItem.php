<?php

namespace App\Models;

use App\Enums\ShareAllocation;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A line item of a fee type, e.g. "National Dues ₱600 → National".
 *
 * @property int $id
 * @property int $fee_type_id
 * @property string $name
 * @property int $amount Amount in centavos
 * @property ShareAllocation $allocation
 * @property int $sort_order
 * @property-read FeeType $feeType
 */
#[Fillable(['fee_type_id', 'name', 'amount', 'allocation', 'sort_order'])]
class FeeTypeItem extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'allocation' => ShareAllocation::class,
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<FeeType, $this>
     */
    public function feeType(): BelongsTo
    {
        return $this->belongsTo(FeeType::class);
    }
}
