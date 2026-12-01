<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Applicant\RecordApplicantStepsAction;
use App\Enums\InductionStep;
use App\Http\Controllers\Controller;
use App\Models\ApplicantStep;
use App\Models\LetterOfIntent;
use App\Models\Member;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * Records an applicant's (5) I's one step at a time, from the member page.
 */
class ApplicantStepController extends Controller
{
    public function store(Request $request, Member $member, RecordApplicantStepsAction $record): RedirectResponse
    {
        $this->authorize('manageApplicant', [LetterOfIntent::class, $member]);

        $data = $request->validate([
            'step' => ['required', Rule::enum(InductionStep::class), Rule::unique('applicant_steps')->where('member_id', $member->id)],
            'completed_on' => ['required', 'date', 'before_or_equal:today'],
        ], ['step.unique' => 'This step is already recorded.']);

        $record->handle($member, [InductionStep::from($data['step'])], Carbon::parse($data['completed_on']));

        $this->toast('Step recorded.');

        return back();
    }

    public function destroy(Member $member, ApplicantStep $step): RedirectResponse
    {
        $this->authorize('manageApplicant', [LetterOfIntent::class, $member]);
        abort_unless($step->member_id === $member->id, 404);

        $step->delete();

        $this->toast('Step removed.');

        return back();
    }
}
