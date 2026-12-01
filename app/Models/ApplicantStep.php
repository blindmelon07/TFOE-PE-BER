<?php

namespace App\Models;

use App\Concerns\Auditable;
use App\Enums\InductionStep;
use Database\Factories\ApplicantStepFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A step of the (5) I's an applicant has completed.
 *
 * @property int $id
 * @property int $member_id
 * @property InductionStep $step
 * @property Carbon $completed_on
 * @property int|null $letter_of_intent_id
 * @property int|null $recorded_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Member $member
 * @property-read LetterOfIntent|null $letterOfIntent
 * @property-read User|null $recorder
 */
#[Fillable(['member_id', 'step', 'completed_on', 'letter_of_intent_id', 'recorded_by'])]
class ApplicantStep extends Model
{
    /** @use HasFactory<ApplicantStepFactory> */
    use Auditable, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'step' => InductionStep::class,
            'completed_on' => 'date',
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
     * @return BelongsTo<LetterOfIntent, $this>
     */
    public function letterOfIntent(): BelongsTo
    {
        return $this->belongsTo(LetterOfIntent::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
