<?php

namespace App\Models;

use App\Concerns\Auditable;
use App\Concerns\ScopedToJurisdiction;
use App\Enums\DocumentType;
use App\Enums\PaymentChannel;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $reference_no
 * @property string|null $or_number
 * @property int $member_id
 * @property int|null $chapter_id The club that collected the payment; it stays put if the member transfers.
 * @property PaymentChannel $channel
 * @property PaymentMethod|null $method
 * @property int $amount Amount in centavos
 * @property PaymentStatus $status
 * @property string|null $paymongo_checkout_id
 * @property string|null $paymongo_payment_id
 * @property string|null $checkout_url
 * @property Carbon|null $paid_at
 * @property int|null $recorded_by
 * @property string|null $remarks
 * @property Carbon|null $voided_at
 * @property int|null $voided_by
 * @property string|null $void_reason
 * @property array<string, mixed>|null $metadata
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Member $member
 * @property-read Collection<int, PaymentItem> $items
 * @property-read GeneratedDocument|null $receipt
 */
#[Fillable([
    'reference_no', 'or_number', 'member_id', 'chapter_id', 'channel', 'method', 'amount', 'status', 'paymongo_checkout_id',
    'paymongo_payment_id', 'checkout_url', 'paid_at', 'recorded_by', 'remarks', 'voided_at', 'voided_by',
    'void_reason', 'metadata',
])]
#[Hidden(['metadata'])]
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use Auditable, HasFactory, ScopedToJurisdiction;

    /**
     * @param  Builder<static>  $query
     * @param  list<int>  $chapterIds
     */
    protected static function constrainToChapters(Builder $query, array $chapterIds): void
    {
        // A club sees its current members' payments and every payment it collected, even after the member moved.
        $query->where(function (Builder $query) use ($chapterIds): void {
            static::constrainMemberOwnedToChapters($query, $chapterIds);
            $query->orWhereIn($query->getModel()->qualifyColumn('chapter_id'), $chapterIds);
        });
    }

    protected static function booted(): void
    {
        static::creating(function (Payment $payment): void {
            $payment->reference_no ??= 'PAY-'.now()->format('ymd').'-'.Str::upper(Str::random(8));
            $payment->chapter_id ??= Member::query()
                ->withoutGlobalScope(Member::JURISDICTION_SCOPE)
                ->withTrashed()
                ->whereKey($payment->member_id)
                ->value('chapter_id');
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'channel' => PaymentChannel::class,
            'method' => PaymentMethod::class,
            'status' => PaymentStatus::class,
            'paid_at' => 'datetime',
            'voided_at' => 'datetime',
            'metadata' => 'array',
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
     * The club that collected the payment.
     *
     * @return BelongsTo<Chapter, $this>
     */
    public function chapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class)->withoutGlobalScope(Chapter::JURISDICTION_SCOPE);
    }

    /**
     * @return HasMany<PaymentItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(PaymentItem::class);
    }

    /**
     * @return BelongsToMany<Billing, $this>
     */
    public function billings(): BelongsToMany
    {
        return $this->belongsToMany(Billing::class, 'payment_items')->withPivot('amount')->withTimestamps();
    }

    /**
     * Remittances that include this payment, current and released.
     *
     * @return BelongsToMany<Remittance, $this>
     */
    public function remittances(): BelongsToMany
    {
        return $this->belongsToMany(Remittance::class, 'remittance_payment')->withPivot(['type', 'amount', 'active'])->withTimestamps();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    /**
     * @return HasOne<GeneratedDocument, $this>
     */
    public function receipt(): HasOne
    {
        return $this->hasOne(GeneratedDocument::class)
            ->where('type', DocumentType::OfficialReceipt)
            ->latestOfMany();
    }

    public function isPaid(): bool
    {
        return $this->status === PaymentStatus::Paid;
    }
}
