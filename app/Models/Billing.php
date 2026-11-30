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
 * @property int $district_share Part of the amount owed to the district, in centavos
 * @property int $region_share Part of the amount owed to the region, in centavos
 * @property int $national_share Part of the amount owed to National, in centavos
 * @property Carbon|null $due_date
 * @property BillingStatus $status
 * @property string|null $remarks
 * @property int|null $generated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read int $balance
 * @property-read Member $member
 * @property-read FeeType|null $feeType
 * @property-read string|null $last_reminded_at From withMax('reminders', 'created_at')
 */
#[Fillable(['reference_no', 'member_id', 'fee_type_id', 'description', 'period_label', 'amount', 'amount_paid', 'district_share', 'region_share', 'national_share', 'due_date', 'status', 'remarks', 'generated_by'])]
class Billing extends Model
{
    /** @use HasFactory<BillingFactory> */
    use Auditable, HasFactory, ScopedToJurisdiction;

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
            'district_share' => 'integer',
            'region_share' => 'integer',
            'national_share' => 'integer',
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
     * District and regional shares of a payment of $amount applied on top of $alreadyPaid.
     *
     * Shares are split in proportion to the amount paid, using cumulative totals so that partial
     * payments always add up to exactly the billing's shares once it is fully paid.
     *
     * @return array{district_share: int, region_share: int, national_share: int}
     */
    public function sharesOfPayment(int $amount, int $alreadyPaid): array
    {
        if ($this->amount <= 0) {
            return ['district_share' => 0, 'region_share' => 0, 'national_share' => 0];
        }

        $before = min($alreadyPaid, $this->amount);
        $after = min($alreadyPaid + $amount, $this->amount);
        $portion = fn (int $share): int => intdiv($share * $after, $this->amount) - intdiv($share * $before, $this->amount);

        return [
            'district_share' => $portion($this->district_share),
            'region_share' => $portion($this->region_share),
            'national_share' => $portion($this->national_share),
        ];
    }

    /**
     * Whether the billing is still owed and its due date has passed.
     */
    public function isOverdue(): bool
    {
        return in_array($this->status, BillingStatus::outstanding(), true)
            && $this->due_date !== null
            && $this->due_date->lt(today());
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
     * Outstanding billings overdue by more than the good-standing grace period. Billings without a due date never qualify.
     *
     * @param  Builder<Billing>  $query
     */
    public function scopeBeyondGracePeriod(Builder $query): void
    {
        $query->outstanding()->whereNotNull('due_date')->where('due_date', '<', self::gracePeriodCutoff());
    }

    /**
     * Billings due before this date are past the grace period.
     */
    public static function gracePeriodCutoff(): string
    {
        return now()->subDays((int) Setting::get('good_standing_grace_days'))->toDateString();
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
     * Line items copied from the fee type when the billing was issued.
     *
     * @return HasMany<BillingItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(BillingItem::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasMany<PaymentItem, $this>
     */
    public function paymentItems(): HasMany
    {
        return $this->hasMany(PaymentItem::class);
    }

    /**
     * Dues reminders that mentioned this billing.
     *
     * @return HasMany<BillingReminder, $this>
     */
    public function reminders(): HasMany
    {
        return $this->hasMany(BillingReminder::class);
    }
}
