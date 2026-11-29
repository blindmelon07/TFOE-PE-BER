<?php

namespace App\Models;

use App\Concerns\Auditable;
use App\Enums\JurisdictionLevel;
use App\Enums\RemittanceStatus;
use App\Enums\RemittanceType;
use Database\Factories\RemittanceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Money handed from one level of the organization to another, covering the shares of a set of payments.
 *
 * @property int $id
 * @property string $reference_no
 * @property RemittanceType $type
 * @property int|null $district_id
 * @property int|null $chapter_id
 * @property Carbon|null $period_from
 * @property Carbon $period_to
 * @property int $amount Amount in centavos
 * @property int $payment_count
 * @property RemittanceStatus $status
 * @property Carbon $remitted_on
 * @property string|null $transfer_reference
 * @property string|null $remarks
 * @property string|null $proof_path
 * @property int $submitted_by
 * @property Carbon $submitted_at
 * @property int|null $decided_by
 * @property Carbon|null $decided_at
 * @property string|null $decision_note
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read District|null $district
 * @property-read Chapter|null $chapter
 */
#[Fillable([
    'reference_no', 'type', 'district_id', 'chapter_id', 'period_from', 'period_to', 'amount', 'payment_count',
    'status', 'remitted_on', 'transfer_reference', 'remarks', 'proof_path', 'submitted_by', 'submitted_at',
    'decided_by', 'decided_at', 'decision_note',
])]
class Remittance extends Model
{
    /** @use HasFactory<RemittanceFactory> */
    use Auditable, HasFactory;

    public const string JURISDICTION_SCOPE = 'jurisdiction';

    protected static function booted(): void
    {
        static::creating(function (Remittance $remittance): void {
            $remittance->reference_no ??= 'REM-'.now()->format('ymd').'-'.Str::upper(Str::random(6));
        });

        // District officers see their district's remittances, club officers their club's.
        static::addGlobalScope(self::JURISDICTION_SCOPE, function (Builder $query): void {
            $user = auth()->user();

            if (! $user instanceof User || $user->visibleChapterIds() === null) {
                return;
            }

            match ($user->level) {
                JurisdictionLevel::District => $query->where('remittances.district_id', $user->district_id),
                JurisdictionLevel::Club => $query->where('remittances.chapter_id', $user->chapter_id),
                default => $query->whereRaw('1 = 0'),
            };
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => RemittanceType::class,
            'status' => RemittanceStatus::class,
            'amount' => 'integer',
            'payment_count' => 'integer',
            'period_from' => 'date',
            'period_to' => 'date',
            'remitted_on' => 'date',
            'submitted_at' => 'datetime',
            'decided_at' => 'datetime',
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
     * @return BelongsTo<Chapter, $this>
     */
    public function chapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /**
     * @return BelongsToMany<Payment, $this>
     */
    public function payments(): BelongsToMany
    {
        return $this->belongsToMany(Payment::class, 'remittance_payment')->withPivot(['type', 'amount', 'active'])->withTimestamps();
    }

    public function senderName(): string
    {
        return $this->partyName($this->type->sender());
    }

    public function receiverName(): string
    {
        return $this->partyName($this->type->receiver());
    }

    private function partyName(?JurisdictionLevel $level): string
    {
        return match ($level) {
            null => 'National',
            JurisdictionLevel::Region => 'Region',
            JurisdictionLevel::District => $this->district?->name ?? 'District',
            JurisdictionLevel::Club => $this->chapter?->name ?? 'Club',
        };
    }
}
