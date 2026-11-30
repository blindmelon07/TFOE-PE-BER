<?php

namespace App\Models;

use App\Concerns\Auditable;
use App\Concerns\HostedAtJurisdiction;
use App\Concerns\ScopedToJurisdiction;
use App\Enums\JurisdictionLevel;
use Database\Factories\AnnouncementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A notice from a club, district, or the region to its members. Shown on the member portal and officer dashboard
 * between `publish_at` and `expires_at`, and optionally emailed once it is published.
 *
 * @property int $id
 * @property JurisdictionLevel $level
 * @property int|null $chapter_id
 * @property int|null $district_id
 * @property string $title
 * @property string $body Plain text; line breaks are kept.
 * @property bool $is_pinned
 * @property Carbon $publish_at
 * @property Carbon|null $expires_at
 * @property bool $send_email
 * @property Carbon|null $emailed_at
 * @property int|null $email_count
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $creator
 */
#[Fillable([
    'level', 'chapter_id', 'district_id', 'title', 'body', 'is_pinned', 'publish_at', 'expires_at', 'send_email',
    'emailed_at', 'email_count', 'created_by',
])]
class Announcement extends Model
{
    /** @use HasFactory<AnnouncementFactory> */
    use Auditable, HasFactory, HostedAtJurisdiction, ScopedToJurisdiction;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'level' => JurisdictionLevel::class,
            'is_pinned' => 'boolean',
            'publish_at' => 'datetime',
            'expires_at' => 'datetime',
            'send_email' => 'boolean',
            'emailed_at' => 'datetime',
            'email_count' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<AnnouncementRead, $this>
     */
    public function reads(): HasMany
    {
        return $this->hasMany(AnnouncementRead::class);
    }

    /**
     * Published and not yet expired.
     *
     * @param  Builder<Announcement>  $query
     */
    public function scopeCurrent(Builder $query): void
    {
        $query->where('publish_at', '<=', now())
            ->where(fn (Builder $query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    /**
     * Pinned first, then newest.
     *
     * @param  Builder<Announcement>  $query
     */
    public function scopeForDisplay(Builder $query): void
    {
        $query->orderByDesc('is_pinned')->orderByDesc('publish_at')->orderByDesc('id');
    }

    /**
     * Live announcements for the member's club, district, and region, pinned first. Bypasses the officer
     * jurisdiction scope, since the audience is decided by the member's own club.
     *
     * @return Builder<Announcement>
     */
    public static function liveFor(Member $member): Builder
    {
        return static::query()
            ->withoutGlobalScope(self::JURISDICTION_SCOPE)
            ->with(['chapter:id,name', 'district:id,name'])
            ->forMember($member)
            ->current()
            ->forDisplay()
            ->select(['id', 'level', 'chapter_id', 'district_id', 'title', 'body', 'is_pinned', 'publish_at', 'expires_at']);
    }

    public function isPublished(): bool
    {
        return $this->publish_at->lte(now());
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->lte(now());
    }

    /**
     * scheduled, live, or expired.
     */
    public function state(): string
    {
        return match (true) {
            ! $this->isPublished() => 'scheduled',
            $this->isExpired() => 'expired',
            default => 'live',
        };
    }

    /**
     * Whether the announcement still owes its email: asked for, published, not expired, and not sent yet.
     */
    public function isDueForEmail(): bool
    {
        return $this->send_email && $this->emailed_at === null && $this->isPublished() && ! $this->isExpired();
    }
}
