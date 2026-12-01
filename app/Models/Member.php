<?php

namespace App\Models;

use App\Concerns\Auditable;
use App\Concerns\ScopedToJurisdiction;
use App\Enums\AttendanceStatus;
use App\Enums\BillingStatus;
use App\Enums\CivilStatus;
use App\Enums\Gender;
use App\Enums\JurisdictionLevel;
use App\Enums\MemberStatus;
use Database\Factories\MemberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property string $member_no
 * @property string|null $national_id_no
 * @property int|null $user_id
 * @property int $chapter_id
 * @property int|null $sponsor_id
 * @property string $first_name
 * @property string|null $middle_name
 * @property string $last_name
 * @property string|null $suffix
 * @property string|null $alias
 * @property string|null $batch_name
 * @property string|null $other_positions
 * @property Carbon|null $birthdate
 * @property Gender|null $gender
 * @property CivilStatus|null $civil_status
 * @property string|null $address
 * @property string|null $mobile
 * @property string|null $email
 * @property string|null $photo_path
 * @property string|null $signature_path
 * @property Carbon|null $initiated_at
 * @property MemberStatus $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read string $full_name
 * @property-read string|null $photo_url
 * @property-read string|null $signature_url
 * @property-read Chapter $chapter
 * @property-read User|null $user
 * @property-read Member|null $sponsor
 * @property-read bool|null $is_delinquent
 */
#[Fillable([
    'member_no', 'national_id_no', 'user_id', 'chapter_id', 'sponsor_id', 'first_name', 'middle_name', 'last_name', 'suffix',
    'alias', 'batch_name', 'other_positions', 'birthdate', 'gender', 'civil_status', 'address', 'mobile', 'email', 'photo_path', 'signature_path',
    'initiated_at', 'status',
])]
class Member extends Model
{
    /** @use HasFactory<MemberFactory> */
    use Auditable, HasFactory, ScopedToJurisdiction, SoftDeletes;

    /**
     * @param  Builder<static>  $query
     * @param  list<int>  $chapterIds
     */
    protected static function constrainToChapters(Builder $query, array $chapterIds): void
    {
        $query->whereIn($query->getModel()->qualifyColumn('chapter_id'), $chapterIds);
    }

    /**
     * @var list<string>
     */
    protected $appends = ['full_name', 'photo_url'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birthdate' => 'date',
            'initiated_at' => 'date',
            'gender' => Gender::class,
            'civil_status' => CivilStatus::class,
            'status' => MemberStatus::class,
        ];
    }

    /**
     * @return Attribute<string, never>
     */
    protected function fullName(): Attribute
    {
        return Attribute::get(fn (): string => trim(implode(' ', array_filter([
            $this->first_name,
            $this->middle_name ? mb_substr($this->middle_name, 0, 1).'.' : null,
            $this->last_name,
            $this->suffix,
        ]))));
    }

    /**
     * @return Attribute<string|null, never>
     */
    protected function photoUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null);
    }

    /**
     * Public URL of the uploaded signature. Not appended by default; call append('signature_url') where it is shown.
     *
     * @return Attribute<string|null, never>
     */
    protected function signatureUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->signature_path ? Storage::disk('public')->url($this->signature_path) : null);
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
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Member, $this>
     */
    public function sponsor(): BelongsTo
    {
        // A sponsor may belong to a club outside the viewer's jurisdiction; showing their name is fine.
        return $this->belongsTo(Member::class, 'sponsor_id')->withoutGlobalScope(self::JURISDICTION_SCOPE);
    }

    /**
     * Details from the membership application form.
     *
     * @return HasOne<MemberApplication, $this>
     */
    public function application(): HasOne
    {
        return $this->hasOne(MemberApplication::class);
    }

    /**
     * Steps of the (5) I's the member completed as an applicant.
     *
     * @return HasMany<ApplicantStep, $this>
     */
    public function applicantSteps(): HasMany
    {
        return $this->hasMany(ApplicantStep::class);
    }

    /**
     * @return HasMany<OfficerTerm, $this>
     */
    public function officerTerms(): HasMany
    {
        return $this->hasMany(OfficerTerm::class);
    }

    /**
     * @return HasMany<MemberStatusChange, $this>
     */
    public function statusChanges(): HasMany
    {
        return $this->hasMany(MemberStatusChange::class);
    }

    /**
     * Every transfer of this member, including those between clubs outside the viewer's jurisdiction.
     *
     * @return HasMany<MemberTransfer, $this>
     */
    public function transfers(): HasMany
    {
        return $this->hasMany(MemberTransfer::class)->withoutGlobalScope(MemberTransfer::JURISDICTION_SCOPE);
    }

    /**
     * @return HasMany<MeetingAttendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(MeetingAttendance::class);
    }

    /**
     * Attendance at club meetings (the rate excludes excused absences) and the number of district or region events
     * attended.
     *
     * @return array{present: int, absent: int, excused: int, rate: int|null, events_attended: int}
     */
    public function attendanceSummary(): array
    {
        $counts = $this->attendances()
            ->join('meetings', 'meetings.id', '=', 'meeting_attendances.meeting_id')
            ->selectRaw('meetings.level, meeting_attendances.status, COUNT(*) as total')
            ->groupBy('meetings.level', 'meeting_attendances.status')
            ->toBase()
            ->get();

        $count = fn (bool $clubMeetings, string $status): int => (int) $counts
            ->filter(fn (object $row): bool => ($row->level === JurisdictionLevel::Club->value) === $clubMeetings
                && $row->status === $status)
            ->sum('total');

        $present = $count(true, AttendanceStatus::Present->value);
        $absent = $count(true, AttendanceStatus::Absent->value);

        return [
            'present' => $present,
            'absent' => $absent,
            'excused' => $count(true, AttendanceStatus::Excused->value),
            'rate' => $present + $absent === 0 ? null : (int) round($present * 100 / ($present + $absent)),
            'events_attended' => $count(false, AttendanceStatus::Present->value),
        ];
    }

    /**
     * @return HasMany<Billing, $this>
     */
    public function billings(): HasMany
    {
        return $this->hasMany(Billing::class);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * @return HasMany<GeneratedDocument, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(GeneratedDocument::class);
    }

    /**
     * Total unpaid balance in centavos.
     */
    public function outstandingBalance(): int
    {
        return (int) $this->billings()
            ->whereIn('status', BillingStatus::outstanding())
            ->sum(DB::raw('amount - amount_paid'));
    }

    /**
     * Unpaid balance in centavos on billings overdue by more than the grace period.
     */
    public function delinquentBalance(): int
    {
        return (int) $this->unscopedBillings()
            ->beyondGracePeriod()
            ->sum(DB::raw('amount - amount_paid'));
    }

    /**
     * Whether the member has a billing overdue by more than the grace period.
     */
    public function isDelinquent(): bool
    {
        return $this->unscopedBillings()->beyondGracePeriod()->exists();
    }

    /**
     * The member's billings regardless of the viewer's jurisdiction. Standing must be judged on the full record,
     * e.g. when the receiving club accepts a transfer of a member it cannot see yet.
     *
     * @return HasMany<Billing, $this>
     */
    private function unscopedBillings(): HasMany
    {
        return $this->billings()->withoutGlobalScope(Billing::JURISDICTION_SCOPE);
    }

    /**
     * Active and no billing overdue by more than the grace period. Balances not yet past it do not count.
     */
    public function isInGoodStanding(): bool
    {
        return $this->status === MemberStatus::Active && ! $this->isDelinquent();
    }

    /**
     * @param  Builder<Member>  $query
     */
    public function scopeDelinquent(Builder $query): void
    {
        $query->whereHas('billings', fn (Builder $billings) => $billings->beyondGracePeriod());
    }

    /**
     * @param  Builder<Member>  $query
     */
    public function scopeInGoodStanding(Builder $query): void
    {
        $query->where('status', MemberStatus::Active)
            ->whereDoesntHave('billings', fn (Builder $billings) => $billings->beyondGracePeriod());
    }

    /**
     * @param  Builder<Member>  $query
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        if ($term === null || $term === '') {
            return;
        }

        $query->where(function (Builder $query) use ($term): void {
            $query->where('member_no', 'like', "%{$term}%")
                ->orWhere('first_name', 'like', "%{$term}%")
                ->orWhere('last_name', 'like', "%{$term}%")
                ->orWhere('alias', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%");
        });
    }
}
