<?php

namespace App\Services\Applicants;

use App\Enums\InductionStep;
use App\Enums\JurisdictionLevel;
use App\Enums\LetterOfIntentType;
use App\Enums\MemberStatus;
use App\Models\ApplicantStep;
use App\Models\Member;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Which applicants are ready for each stage of the (5) I's.
 */
class ApplicantProgress
{
    /**
     * Applicants of a club or a district's clubs, with their completed steps.
     *
     * @return Collection<int, Member>
     */
    public function applicants(JurisdictionLevel $level, ?int $chapterId, ?int $districtId): Collection
    {
        return Member::query()
            ->withoutGlobalScope(Member::JURISDICTION_SCOPE)
            ->where('status', MemberStatus::Applicant)
            ->when(
                $level === JurisdictionLevel::Club,
                fn (Builder $query) => $query->where('chapter_id', $chapterId),
                fn (Builder $query) => $query->whereIn('chapter_id', fn ($chapters) => $chapters->select('id')->from('chapters')->where('district_id', $districtId)),
            )
            ->with(['applicantSteps:id,member_id,step,completed_on', 'chapter:id,name'])
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();
    }

    /**
     * Whether the applicant has done what the letter's activity needs and not yet the activity itself.
     */
    public function isReadyFor(Member $applicant, LetterOfIntentType $type): bool
    {
        $done = $this->completedSteps($applicant);
        $prerequisite = $type->prerequisite();

        if ($prerequisite !== null && ! in_array($prerequisite, $done, true)) {
            return false;
        }

        return array_diff(array_map(fn (InductionStep $step): string => $step->value, $type->steps()), array_map(fn (InductionStep $step): string => $step->value, $done)) !== [];
    }

    /**
     * @return list<InductionStep>
     */
    public function completedSteps(Member $applicant): array
    {
        return array_values($applicant->applicantSteps->map(fn (ApplicantStep $step): InductionStep => $step->step)->all());
    }
}
