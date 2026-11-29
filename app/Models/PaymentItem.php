<?php

namespace App\Models;

use Database\Factories\PaymentItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $payment_id
 * @property int $billing_id
 * @property int $amount Amount in centavos
 * @property int $district_share Part of the amount owed to the district, in centavos
 * @property int $region_share Part of the amount owed to the region, in centavos
 * @property int $national_share Part of the amount owed to National, in centavos
 * @property-read Payment $payment
 * @property-read Billing $billing
 */
#[Fillable(['payment_id', 'billing_id', 'amount', 'district_share', 'region_share', 'national_share'])]
class PaymentItem extends Model
{
    /** @use HasFactory<PaymentItemFactory> */
    use HasFactory;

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
        ];
    }

    /**
     * @return BelongsTo<Payment, $this>
     */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    /**
     * @return BelongsTo<Billing, $this>
     */
    public function billing(): BelongsTo
    {
        return $this->belongsTo(Billing::class);
    }
}
