<?php

namespace App\Models;

use App\Concerns\Auditable;
use App\Concerns\HostedAtJurisdiction;
use App\Concerns\ScopedToJurisdiction;
use App\Enums\JurisdictionLevel;
use App\Enums\LetterOfIntentType;
use Database\Factories\LetterOfIntentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * A Letter of Intent (TFOE(PE) Form 2) for one stage of the applicants' (5) I's, prepared by a club or a district
 * and signed by the District Governor.
 *
 * @property int $id
 * @property JurisdictionLevel $level
 * @property int|null $chapter_id Set for letters a club prepares.
 * @property int|null $district_id Set for letters a district prepares.
 * @property LetterOfIntentType $type
 * @property Carbon $letter_date
 * @property Carbon|null $event_date
 * @property string|null $event_time
 * @property string|null $venue
 * @property string $salutation
 * @property string $body
 * @property Carbon|null $completed_on When the requested activity was recorded as done.
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $creator
 */
#[Fillable(['level', 'chapter_id', 'district_id', 'type', 'letter_date', 'event_date', 'event_time', 'venue', 'salutation', 'body', 'completed_on', 'created_by'])]
class LetterOfIntent extends Model
{
    /** @use HasFactory<LetterOfIntentFactory> */
    use Auditable, HasFactory, HostedAtJurisdiction, ScopedToJurisdiction;

    protected $table = 'letters_of_intent';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'level' => JurisdictionLevel::class,
            'type' => LetterOfIntentType::class,
            'letter_date' => 'date',
            'event_date' => 'date',
            'completed_on' => 'date',
        ];
    }

    /**
     * The district whose letterhead and governor the letter carries.
     */
    public function letterheadDistrict(): ?District
    {
        return $this->isClubLevel() ? $this->chapter?->district : $this->district;
    }

    /**
     * The district id of the letter, through the club for club letters.
     */
    public function letterheadDistrictId(): ?int
    {
        return $this->isClubLevel() ? $this->chapter?->district_id : $this->district_id;
    }

    /**
     * @return BelongsToMany<Member, $this>
     */
    public function applicants(): BelongsToMany
    {
        return $this->belongsToMany(Member::class, 'letter_of_intent_member')
            ->withoutGlobalScope(Member::JURISDICTION_SCOPE)
            ->orderBy('last_name')
            ->orderBy('first_name');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
