<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Applicant\RecordApplicantStepsAction;
use App\Enums\InductionStep;
use App\Enums\JurisdictionLevel;
use App\Enums\LetterOfIntentType;
use App\Http\Controllers\Controller;
use App\Http\Requests\LetterOfIntentRequest;
use App\Models\Chapter;
use App\Models\District;
use App\Models\LetterOfIntent;
use App\Models\Member;
use App\Models\Setting;
use App\Models\User;
use App\Services\Applicants\ApplicantProgress;
use App\Services\AuditLogger;
use App\Services\Documents\LetterOfIntentDocument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Letters of Intent (TFOE(PE) Form 2) for the stages of the applicants' (5) I's.
 */
class LetterOfIntentController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', LetterOfIntent::class);

        /** @var User $user */
        $user = $request->user();

        $letters = LetterOfIntent::query()
            ->with(['chapter:id,name', 'district:id,name'])
            ->withCount('applicants')
            ->when($request->query('type'), fn ($query, $type) => $query->where('type', $type))
            ->orderByDesc('letter_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (LetterOfIntent $letter): array => [
                'id' => $letter->id,
                'type' => $letter->type->label(),
                'host' => $letter->hostName(),
                'letter_date' => $letter->letter_date->toDateString(),
                'event_date' => $letter->event_date?->toDateString(),
                'venue' => $letter->venue,
                'applicants_count' => $letter->applicants_count,
                'completed_on' => $letter->completed_on?->toDateString(),
            ]);

        return Inertia::render('letters/index', [
            'letters' => $letters,
            'filters' => $request->only('type'),
            'types' => LetterOfIntentType::options(),
            'canCreate' => $user->can('applicants.manage') && ($this->choosesHost($user) || in_array($user->level, [JurisdictionLevel::Club, JurisdictionLevel::District], true)),
        ]);
    }

    public function create(Request $request, ApplicantProgress $progress): Response
    {
        /** @var User $user */
        $user = $request->user();
        $host = $this->hostFor($user, $request);

        abort_unless($user->can('applicants.manage'), 403);

        return Inertia::render('letters/form', [
            ...$this->formOptions($user),
            'letter' => null,
            'host' => $host,
            'applicants' => $host['chapter_id'] !== null || $host['district_id'] !== null
                ? $this->applicantOptions($progress, $host['level'], $host['chapter_id'], $host['district_id'])
                : [],
            'defaults' => [
                'letter_date' => now()->toDateString(),
                'salutation' => $this->defaultSalutation(),
            ],
        ]);
    }

    public function store(LetterOfIntentRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $letter = DB::transaction(function () use ($request, $user): LetterOfIntent {
            $letter = LetterOfIntent::query()->create([
                ...$request->safe()->except(['applicant_ids', 'level', 'chapter_id', 'district_id']),
                ...$request->host(),
                'created_by' => $user->id,
            ]);
            $letter->applicants()->sync($request->applicantIds());

            return $letter;
        });

        $this->toast('Letter of intent saved.');

        return to_route('letters.show', $letter);
    }

    public function show(Request $request, LetterOfIntent $letter, LetterOfIntentDocument $document): Response
    {
        $this->authorize('view', $letter);

        $letter->load(['applicants.chapter:id,name', 'creator:id,name']);

        return Inertia::render('letters/show', [
            'letter' => [
                'id' => $letter->id,
                'type' => $letter->type->value,
                'type_label' => $letter->type->label(),
                'host' => $letter->hostName(),
                'letter_date' => $letter->letter_date->toDateString(),
                'event_date' => $letter->event_date?->toDateString(),
                'event_time' => $letter->event_time,
                'venue' => $letter->venue,
                'completed_on' => $letter->completed_on?->toDateString(),
                'created_by' => $letter->creator?->name,
                'steps' => array_map(fn (InductionStep $step): string => $step->label(), $letter->type->steps()),
                'applicants' => $letter->applicants->map(fn (Member $member): array => [
                    'id' => $member->id,
                    'name' => $member->full_name,
                    'member_no' => $member->member_no,
                    'club' => $member->chapter?->name,
                    'status' => $member->status->value,
                ])->values(),
            ],
            'content' => $document->content($letter),
            'canManage' => $request->user()?->can('manage', $letter) ?? false,
        ]);
    }

    public function edit(Request $request, LetterOfIntent $letter, ApplicantProgress $progress): Response
    {
        $this->authorize('manage', $letter);

        /** @var User $user */
        $user = $request->user();
        $letter->load('applicants:id');

        return Inertia::render('letters/form', [
            ...$this->formOptions($user),
            'letter' => [
                'id' => $letter->id,
                'type' => $letter->type->value,
                'letter_date' => $letter->letter_date->toDateString(),
                'event_date' => $letter->event_date?->toDateString(),
                'event_time' => $letter->event_time ? substr($letter->event_time, 0, 5) : null,
                'venue' => $letter->venue,
                'salutation' => $letter->salutation,
                'body' => $letter->body,
                'applicant_ids' => $letter->applicants->modelKeys(),
            ],
            'host' => ['level' => $letter->level->value, 'chapter_id' => $letter->chapter_id, 'district_id' => $letter->district_id, 'label' => $letter->hostName()],
            'applicants' => $this->applicantOptions($progress, $letter->level, $letter->chapter_id, $letter->district_id, $letter),
            'defaults' => ['letter_date' => now()->toDateString(), 'salutation' => $this->defaultSalutation()],
        ]);
    }

    public function update(LetterOfIntentRequest $request, LetterOfIntent $letter): RedirectResponse
    {
        DB::transaction(function () use ($request, $letter): void {
            $letter->update($request->safe()->except(['applicant_ids', 'level', 'chapter_id', 'district_id']));
            $letter->applicants()->sync($request->applicantIds());
        });

        $this->toast('Letter of intent updated.');

        return to_route('letters.show', $letter);
    }

    public function destroy(LetterOfIntent $letter): RedirectResponse
    {
        $this->authorize('manage', $letter);

        $letter->delete();

        $this->toast('Letter of intent deleted.');

        return to_route('letters.index');
    }

    public function download(LetterOfIntent $letter, string $format, LetterOfIntentDocument $document, AuditLogger $audit): BinaryFileResponse|HttpResponse
    {
        $this->authorize('view', $letter);

        $filename = 'letter-of-intent-'.str($letter->type->value)->slug().'-'.$letter->letter_date->format('Ymd');
        $audit->log('letter_of_intent_downloaded', $letter, "{$letter->type->label()} letter of intent downloaded as ".strtoupper($format));

        if ($format === 'pdf') {
            return $document->pdf($letter)->download("{$filename}.pdf");
        }

        return response()->download($document->word($letter), "{$filename}.docx")->deleteFileAfterSend();
    }

    /**
     * Record the activity as done: every applicant on the letter completes the letter's steps on that date.
     */
    public function complete(Request $request, LetterOfIntent $letter, RecordApplicantStepsAction $record): RedirectResponse
    {
        $this->authorize('manage', $letter);

        $data = $request->validate(['completed_on' => ['required', 'date', 'before_or_equal:today']]);
        abort_if($letter->completed_on !== null, 422, 'This activity was already recorded.');

        $completedOn = Carbon::parse($data['completed_on']);

        DB::transaction(function () use ($letter, $record, $completedOn): void {
            foreach ($letter->applicants as $applicant) {
                $record->handle($applicant, $letter->type->steps(), $completedOn, $letter);
            }

            $letter->update(['completed_on' => $completedOn->toDateString()]);
        });

        $this->toast('Recorded. The applicants\' progress is updated.');

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(User $user): array
    {
        return [
            'types' => LetterOfIntentType::options(),
            'choosesHost' => $this->choosesHost($user),
            'districts' => District::query()->orderBy('name')->get(['id', 'name']),
            'chapters' => Chapter::query()->orderBy('name')->get(['id', 'name']),
        ];
    }

    /**
     * Applicants of the club or district, with what they have done and which letters they are ready for.
     *
     * @return list<array{id: int, name: string, club: string|null, steps: list<string>, ready_for: list<string>}>
     */
    private function applicantOptions(ApplicantProgress $progress, JurisdictionLevel $level, ?int $chapterId, ?int $districtId, ?LetterOfIntent $letter = null): array
    {
        $applicants = $progress->applicants($level, $chapterId, $districtId);

        if ($letter !== null) {
            $missing = array_diff($letter->applicants->modelKeys(), $applicants->modelKeys());
            $applicants = $applicants->merge(Member::query()->withoutGlobalScope(Member::JURISDICTION_SCOPE)->with(['applicantSteps', 'chapter:id,name'])->findMany($missing));
        }

        return array_values($applicants->map(fn (Member $member): array => [
            'id' => $member->id,
            'name' => $member->full_name,
            'club' => $member->chapter?->name,
            'steps' => array_map(fn (InductionStep $step): string => $step->value, $progress->completedSteps($member)),
            'ready_for' => array_values(array_map(
                fn (LetterOfIntentType $type): string => $type->value,
                array_filter(LetterOfIntentType::cases(), fn (LetterOfIntentType $type): bool => $progress->isReadyFor($member, $type)),
            )),
        ])->all());
    }

    /**
     * Where a new letter is prepared: the officer's own club or district, or the one an admin or regional officer
     * picked on the form.
     *
     * @return array{level: JurisdictionLevel|null, chapter_id: int|null, district_id: int|null, label: string|null}
     */
    private function hostFor(User $user, Request $request): array
    {
        if ($this->choosesHost($user)) {
            $level = JurisdictionLevel::tryFrom((string) $request->query('level'));
            $chapterId = $level === JurisdictionLevel::Club ? ($request->integer('chapter_id') ?: null) : null;
            $districtId = $level === JurisdictionLevel::District ? ($request->integer('district_id') ?: null) : null;

            if (! in_array($level, [JurisdictionLevel::Club, JurisdictionLevel::District], true)) {
                return ['level' => null, 'chapter_id' => null, 'district_id' => null, 'label' => null];
            }

            // The level may be chosen before the club or district.
            return ['level' => $level, 'chapter_id' => $chapterId, 'district_id' => $districtId, 'label' => null];
        }

        return match ($user->level) {
            JurisdictionLevel::Club => ['level' => JurisdictionLevel::Club, 'chapter_id' => $user->chapter_id, 'district_id' => null, 'label' => $user->chapter?->name],
            JurisdictionLevel::District => ['level' => JurisdictionLevel::District, 'chapter_id' => null, 'district_id' => $user->district_id, 'label' => $user->district?->name],
            default => ['level' => null, 'chapter_id' => null, 'district_id' => null, 'label' => null],
        };
    }

    private function choosesHost(User $user): bool
    {
        return $user->isAdmin() || $user->level === JurisdictionLevel::Region;
    }

    /**
     * "Dear Kuya NP Mark," from the National President's first name.
     */
    private function defaultSalutation(): string
    {
        $firstName = strtok((string) Setting::get('national_president_name'), ' ');

        return 'Dear Kuya NP'.($firstName ? " {$firstName}" : '').',';
    }
}
