<?php

namespace App\Models;

use App\Enums\ShareAllocation;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A line item copied from the fee type when the billing was issued.
 *
 * @property int $id
 * @property int $billing_id
 * @property string $name
 * @property int $amount Amount in centavos
 * @property ShareAllocation $allocation
 * @property int $sort_order
 * @property-read Billing $billing
 */
#[Fillable(['billing_id', 'name', 'amount', 'allocation', 'sort_order'])]
class BillingItem extends Model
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
     * @return BelongsTo<Billing, $this>
     */
    public function billing(): BelongsTo
    {
        return $this->belongsTo(Billing::class);
    }
}
