<?php

namespace App\Models;

use App\Concerns\Auditable;
use App\Concerns\ScopedToJurisdiction;
use App\Enums\BillingStatus;
use Database\Factories\BillingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $reference_no
 * @property int $member_id
 * @property int|null $fee_type_id
 * @property string $description
 * @property string|null $period_label
 * @property int $amount Amount in centavos
 * @property int $amount_paid Amount in centavos
 * @property Carbon|null $due_date
 * @property BillingStatus $status
 * @property string|null $remarks
 * @property int|null $generated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read int $balance
 * @property-read Member $member
 * @property-read FeeType|null $feeType
 */
#[Fillable(['reference_no', 'member_id', 'fee_type_id', 'description', 'period_label', 'amount', 'amount_paid', 'due_date', 'status', 'remarks', 'generated_by'])]
class Billing extends Model
{
    /** @use HasFactory<BillingFactory> */
    use Auditable, HasFactory, ScopedToJurisdiction;

    /**
     * @param  Builder<static>  $query
     * @param  list<int>  $chapterIds
     */
    protected static function constrainToChapters(Builder $query, array $chapterIds): void
    {
        static::constrainMemberOwnedToChapters($query, $chapterIds);
    }

    /**
     * @var list<string>
     */
    protected $appends = ['balance'];

    protected static function booted(): void
    {
        static::creating(function (Billing $billing): void {
            $billing->reference_no ??= static::newReferenceNo();
        });
    }

    public static function newReferenceNo(): string
    {
        return 'BIL-'.now()->format('ymd').'-'.Str::upper(Str::random(6));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'amount_paid' => 'integer',
            'due_date' => 'date',
            'status' => BillingStatus::class,
        ];
    }

    /**
     * @return Attribute<int<0, max>, never>
     */
    protected function balance(): Attribute
    {
        return Attribute::get(fn (): int => in_array($this->status, [BillingStatus::Waived, BillingStatus::Cancelled], true)
            ? 0
            : max(0, $this->amount - $this->amount_paid));
    }

    /**
     * Recompute status from the amount paid. Waived and cancelled billings keep their status.
     */
    public function refreshStatus(): void
    {
        if (in_array($this->status, [BillingStatus::Waived, BillingStatus::Cancelled], true)) {
            return;
        }

        $this->status = match (true) {
            $this->amount_paid >= $this->amount => BillingStatus::Paid,
            $this->amount_paid > 0 => BillingStatus::PartiallyPaid,
            default => BillingStatus::Unpaid,
        };
    }

    /**
     * @param  Builder<Billing>  $query
     */
    public function scopeOutstanding(Builder $query): void
    {
        $query->whereIn('status', BillingStatus::outstanding());
    }

    /**
     * @param  Builder<Billing>  $query
     */
    public function scopeOverdue(Builder $query): void
    {
        $query->outstanding()->whereNotNull('due_date')->where('due_date', '<', now()->toDateString());
    }

    /**
     * @return BelongsTo<Member, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * @return BelongsTo<FeeType, $this>
     */
    public function feeType(): BelongsTo
    {
        return $this->belongsTo(FeeType::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function generator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    /**
     * @return HasMany<PaymentItem, $this>
     */
    public function paymentItems(): HasMany
    {
        return $this->hasMany(PaymentItem::class);
    }
}
