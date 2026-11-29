<?php

namespace App\Models;

use App\Concerns\Auditable;
use App\Concerns\ScopedToJurisdiction;
use App\Enums\DocumentType;
use Database\Factories\GeneratedDocumentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $document_no
 * @property DocumentType $type
 * @property int $member_id
 * @property int|null $payment_id
 * @property string $file_path
 * @property string $verification_code
 * @property int|null $issued_by
 * @property Carbon $issued_at
 * @property Carbon|null $valid_until
 * @property Carbon|null $revoked_at
 * @property string|null $revoke_reason
 * @property-read Member $member
 * @property-read Payment|null $payment
 * @property-read User|null $issuer
 */
#[Fillable(['document_no', 'type', 'member_id', 'payment_id', 'file_path', 'verification_code', 'issued_by', 'issued_at', 'valid_until', 'revoked_at', 'revoke_reason'])]
#[Hidden(['file_path'])]
class GeneratedDocument extends Model
{
    /** @use HasFactory<GeneratedDocumentFactory> */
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
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => DocumentType::class,
            'issued_at' => 'datetime',
            'valid_until' => 'date',
            'revoked_at' => 'datetime',
        ];
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    public function isExpired(): bool
    {
        return $this->valid_until !== null && $this->valid_until->endOfDay()->isPast();
    }

    /**
     * @return BelongsTo<Member, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * @return BelongsTo<Payment, $this>
     */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }
}
