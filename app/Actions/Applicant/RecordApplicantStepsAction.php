<?php

namespace App\Actions\Applicant;

use App\Actions\Member\SaveMemberAction;
use App\Enums\InductionStep;
use App\Enums\MemberStatus;
use App\Models\ApplicantStep;
use App\Models\LetterOfIntent;
use App\Models\Member;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Records completed steps of the (5) I's for an applicant. Completing the Induction makes the applicant an active
 * member inducted on that date.
 */
class RecordApplicantStepsAction
{
    public function __construct(private SaveMemberAction $saveMember) {}

    /**
     * @param  list<InductionStep>  $steps
     */
    public function handle(Member $member, array $steps, Carbon $completedOn, ?LetterOfIntent $letter = null): void
    {
        DB::transaction(function () use ($member, $steps, $completedOn, $letter): void {
            foreach ($steps as $step) {
                ApplicantStep::query()->firstOrCreate(
                    ['member_id' => $member->id, 'step' => $step],
                    ['completed_on' => $completedOn->toDateString(), 'letter_of_intent_id' => $letter?->id, 'recorded_by' => Auth::id()],
                );
            }

            if (in_array(InductionStep::Induction, $steps, true) && $member->status === MemberStatus::Applicant) {
                $this->saveMember->handle([
                    'status' => MemberStatus::Active,
                    'initiated_at' => $completedOn->toDateString(),
                    'status_effective_on' => $completedOn->toDateString(),
                    'status_reason' => 'Inducted',
                ], $member);
            }
        });
    }
}
