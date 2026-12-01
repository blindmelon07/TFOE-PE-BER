<?php

namespace App\Models;

use App\Concerns\Auditable;
use App\Enums\JurisdictionLevel;
use App\Notifications\ResetPasswordNotification;
use BackedEnum;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Contracts\Permission;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property string $name
 * @property string|null $username
 * @property string|null $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property bool $must_change_password
 * @property bool $is_active
 * @property JurisdictionLevel|null $level
 * @property int|null $district_id
 * @property int|null $chapter_id
 * @property Carbon|null $last_login_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Member|null $member
 * @property-read District|null $district
 * @property-read Chapter|null $chapter
 */
#[Fillable(['name', 'username', 'email', 'password', 'is_active', 'level', 'district_id', 'chapter_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use Auditable, HasFactory, Notifiable;

    use HasRoles {
        hasPermissionTo as protected roleGrantsPermission;
    }

    public const string ROLE_ADMIN = 'Admin';

    public const string ROLE_PRESIDENT = 'President';

    public const string ROLE_SECRETARY = 'Secretary';

    public const string ROLE_TREASURER = 'Treasurer';

    public const string ROLE_MEMBER = 'Member';

    /**
     * Roles that grant access to the officer back office.
     *
     * @var list<string>
     */
    public const array STAFF_ROLES = [self::ROLE_ADMIN, self::ROLE_PRESIDENT, self::ROLE_SECRETARY, self::ROLE_TREASURER];

    /**
     * Permissions that change club records. Only club-level officers (and admins) may use them:
     * regional and district officers have view and report access only.
     *
     * @var list<string>
     */
    public const array CLUB_WRITE_PERMISSIONS = [
        'members.manage', 'officers.manage', 'billings.manage', 'payments.record', 'payments.void',
        'documents.issue', 'documents.revoke',
    ];

    /**
     * Permissions that affect the whole region. Only regional officers (and admins) may use them.
     *
     * @var list<string>
     */
    public const array REGION_WIDE_PERMISSIONS = ['chapters.manage', 'fee-types.manage', 'audit.view'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'level' => JurisdictionLevel::class,
        ];
    }

    /**
     * @return HasOne<Member, $this>
     */
    public function member(): HasOne
    {
        return $this->hasOne(Member::class);
    }

    /**
     * The district a district-level officer is assigned to.
     *
     * @return BelongsTo<District, $this>
     */
    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    /**
     * The club a club-level officer is assigned to.
     *
     * @return BelongsTo<Chapter, $this>
     */
    public function chapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class);
    }

    /**
     * Queue the set-password link so it is retried when the mail server is unavailable.
     *
     * @param  string  $token
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    /**
     * How the user signs in, for messages and audit entries: the email, or the username when there is no email.
     */
    public function loginName(): string
    {
        return $this->email ?? $this->username ?? "user #{$this->id}";
    }

    public function isStaff(): bool
    {
        return $this->hasAnyRole(self::STAFF_ROLES);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(self::ROLE_ADMIN);
    }

    public function homeRoute(): string
    {
        return $this->isStaff() ? route('dashboard') : route('portal.dashboard');
    }

    /**
     * Ids of the clubs whose records this user may see, or null when unrestricted.
     *
     * Admins and regional officers see everything. Portal members are not restricted here because the
     * portal always filters by the member's own id. Officers without an assigned jurisdiction see nothing.
     *
     * @return list<int>|null
     */
    public function visibleChapterIds(): ?array
    {
        if ($this->isAdmin() || ! $this->isStaff() || $this->level === JurisdictionLevel::Region) {
            return null;
        }

        return match ($this->level) {
            // Query builder on purpose: the Chapter model is itself scoped by this method.
            JurisdictionLevel::District => DB::table('chapters')
                ->where('district_id', $this->district_id)
                ->pluck('id')
                ->map(fn (mixed $id): int => (int) $id)
                ->values()
                ->all(),
            JurisdictionLevel::Club => $this->chapter_id ? [$this->chapter_id] : [],
            default => [],
        };
    }

    /**
     * Ids of the clubs whose records this user may change, or null when unrestricted (admins).
     * Only club-level officers write, and only in their own club.
     *
     * @return list<int>|null
     */
    public function manageableChapterIds(): ?array
    {
        if ($this->isAdmin()) {
            return null;
        }

        return $this->level === JurisdictionLevel::Club && $this->chapter_id ? [$this->chapter_id] : [];
    }

    /**
     * Whether the user's jurisdiction level allows the permission, regardless of role.
     */
    public function levelAllows(string $permission): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        if (in_array($permission, self::CLUB_WRITE_PERMISSIONS, true)) {
            return $this->level === JurisdictionLevel::Club;
        }

        if (in_array($permission, self::REGION_WIDE_PERMISSIONS, true)) {
            return $this->level === JurisdictionLevel::Region;
        }

        return true;
    }

    /**
     * Role permissions narrowed by jurisdiction level. Every permission check (route middleware,
     * policies, Gate, can()) goes through this method.
     *
     * @param  string|int|Permission|BackedEnum  $permission
     */
    public function hasPermissionTo($permission, ?string $guardName = null): bool
    {
        $name = match (true) {
            $permission instanceof Permission => $permission->name,
            $permission instanceof BackedEnum => (string) $permission->value,
            default => $permission,
        };

        if (is_string($name) && ! $this->levelAllows($name)) {
            return false;
        }

        return $this->roleGrantsPermission($permission, $guardName);
    }

    /**
     * Permission names the user can actually use, for the frontend.
     *
     * @return list<string>
     */
    public function effectivePermissions(): array
    {
        return $this->getAllPermissions()
            ->pluck('name')
            ->filter(fn (string $permission): bool => $this->levelAllows($permission))
            ->values()
            ->all();
    }

    /**
     * Whether the user sits at this level and, for a club or district, in that club or district. Permission checks are
     * left to the caller.
     */
    public function hostsAt(?JurisdictionLevel $level, ?int $chapterId, ?int $districtId): bool
    {
        if ($level === null || $this->level !== $level) {
            return false;
        }

        return match ($level) {
            JurisdictionLevel::Club => $chapterId !== null && $this->chapter_id === $chapterId,
            JurisdictionLevel::District => $districtId !== null && $this->district_id === $districtId,
            JurisdictionLevel::Region => true,
        };
    }

    /**
     * Where the user's new meetings and announcements are hosted, or null for admins (who choose) and users without
     * a level.
     *
     * @return array{level: string, label: string}|null
     */
    public function defaultHost(): ?array
    {
        if ($this->isAdmin() || $this->level === null) {
            return null;
        }

        return [
            'level' => $this->level->value,
            'label' => match ($this->level) {
                JurisdictionLevel::Club => $this->chapter->name ?? 'Your club',
                JurisdictionLevel::District => $this->district->name ?? 'Your district',
                JurisdictionLevel::Region => 'Region',
            },
        ];
    }

    /**
     * Short description of where the user sits in the organization, e.g. "District · Sorsogon North".
     */
    public function jurisdictionLabel(): ?string
    {
        if ($this->isAdmin() || ! $this->isStaff() || $this->level === null) {
            return null;
        }

        return match ($this->level) {
            JurisdictionLevel::Region => 'Regional',
            JurisdictionLevel::District => 'District · '.($this->district?->name ?? 'Unassigned'),
            JurisdictionLevel::Club => 'Club · '.($this->chapter?->name ?? 'Unassigned'),
        };
    }
}
