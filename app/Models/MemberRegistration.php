<?php

namespace App\Models;

use App\Concerns\Auditable;
use App\Concerns\ScopedToJurisdiction;
use App\Enums\RegistrationStatus;
use Database\Factories\MemberRegistrationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A request for a portal account sent from the public registration page. The club secretary matches it to a member
 * record before any account exists. The chosen password is kept only as a hash, and only until the decision.
 *
 * @property int $id
 * @property int $chapter_id
 * @property int|null $member_id
 * @property string $first_name
 * @property string|null $middle_name
 * @property string $last_name
 * @property string|null $suffix
 * @property Carbon $birthdate
 * @property string $mobile
 * @property string|null $email
 * @property string|null $password
 * @property RegistrationStatus $status
 * @property int|null $decided_by
 * @property Carbon|null $decided_at
 * @property string|null $decision_note
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read string $full_name
 * @property-read Chapter $chapter
 * @property-read Member|null $member
 * @property-read User|null $decider
 */
#[Fillable([
    'chapter_id', 'member_id', 'first_name', 'middle_name', 'last_name', 'suffix', 'birthdate', 'mobile', 'email',
    'password', 'status', 'decided_by', 'decided_at', 'decision_note',
])]
#[Hidden(['password'])]
class MemberRegistration extends Model
{
    /** @use HasFactory<MemberRegistrationFactory> */
    use Auditable, HasFactory, ScopedToJurisdiction;

    /**
     * @var list<string>
     */
    protected $appends = ['full_name'];

    /**
     * @param  Builder<static>  $query
     * @param  list<int>  $chapterIds
     */
    protected static function constrainToChapters(Builder $query, array $chapterIds): void
    {
        $query->whereIn($query->getModel()->qualifyColumn('chapter_id'), $chapterIds);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birthdate' => 'date',
            'password' => 'hashed',
            'status' => RegistrationStatus::class,
            'decided_at' => 'datetime',
        ];
    }

    /**
     * @return Attribute<string, never>
     */
    protected function fullName(): Attribute
    {
        return Attribute::get(fn (): string => implode(' ', array_filter([
            $this->first_name, $this->middle_name, $this->last_name, $this->suffix,
        ])));
    }

    /**
     * @return BelongsTo<Chapter, $this>
     */
    public function chapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class);
    }

    /**
     * @return BelongsTo<Member, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /**
     * @param  Builder<MemberRegistration>  $query
     */
    public function scopePending(Builder $query): void
    {
        $query->where('status', RegistrationStatus::Pending);
    }
}
