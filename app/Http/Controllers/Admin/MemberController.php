<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Member\CreateMemberAccountAction;
use App\Actions\Member\SaveMemberAction;
use App\Enums\CivilStatus;
use App\Enums\DocumentType;
use App\Enums\Gender;
use App\Enums\InductionStep;
use App\Enums\MemberStatus;
use App\Enums\OfficerPosition;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\MemberRequest;
use App\Models\ApplicantStep;
use App\Models\AuditLog;
use App\Models\Chapter;
use App\Models\District;
use App\Models\LetterOfIntent;
use App\Models\Member;
use App\Models\MemberTransfer;
use App\Models\Setting;
use App\Services\DuplicateMemberFinder;
use App\Services\MemberCredentials;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class MemberController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'district_id', 'chapter_id', 'status', 'batch', 'standing']);

        $members = Member::query()
            ->with('chapter:id,name')
            ->withExists(['billings as is_delinquent' => fn ($query) => $query->beyondGracePeriod()])
            ->search($filters['search'] ?? null)
            ->when($filters['chapter_id'] ?? null, fn ($query, $id) => $query->where('chapter_id', $id))
            ->when($filters['district_id'] ?? null, fn ($query, $id) => $query->whereRelation('chapter', 'district_id', $id))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['batch'] ?? null, fn ($query, $batch) => $query->where('batch_name', 'like', "%{$batch}%"))
            ->when(($filters['standing'] ?? null) === 'good', fn ($query) => $query->inGoodStanding())
            ->when(($filters['standing'] ?? null) === 'delinquent', fn ($query) => $query->delinquent())
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('members/index', [
            'members' => $members,
            'filters' => $filters,
            'chapters' => Chapter::query()->orderBy('name')->get(['id', 'name', 'district_id']),
            'districts' => District::query()->orderBy('name')->get(['id', 'name']),
            'statuses' => MemberStatus::options(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('members/form', $this->formOptions());
    }

    public function store(MemberRequest $request, SaveMemberAction $save, DuplicateMemberFinder $duplicates): RedirectResponse
    {
        $data = $request->safe()->except('confirmed_not_duplicate');

        if (! $request->boolean('confirmed_not_duplicate') && $duplicates->find($data) !== []) {
            throw ValidationException::withMessages([
                'confirmed_not_duplicate' => 'This person may already be on record. Check the possible matches, then confirm this is a different person.',
            ]);
        }

        $member = $save->handle($data, photo: $request->file('photo'), signature: $request->file('signature'));

        $this->toast("Member {$member->member_no} created.");

        return to_route('members.show', $member);
    }

    public function show(Request $request, Member $member, MemberCredentials $credentials): Response
    {
        $member->load(['chapter:id,name', 'sponsor:id,member_no,first_name,last_name', 'user:id,username,email,is_active,must_change_password,last_login_at'])
            ->append('signature_url');

        return Inertia::render('members/show', [
            'member' => $member,
            'balance' => $member->outstandingBalance(),
            'standing' => $this->standing($member),
            'attendance' => [
                'summary' => $member->attendanceSummary(),
                'records' => $member->attendances()
                    ->with(['meeting:id,level,chapter_id,district_id,type,title,held_on', 'meeting.chapter:id,name', 'meeting.district:id,name'])
                    ->join('meetings', 'meetings.id', '=', 'meeting_attendances.meeting_id')
                    ->orderByDesc('meetings.held_on')
                    ->orderByDesc('meeting_attendances.id')
                    ->select('meeting_attendances.*')
                    ->limit(50)
                    ->get(),
            ],
            'statusChanges' => $member->statusChanges()->with('changedBy:id,name')->orderByDesc('effective_on')->orderByDesc('id')->get(),
            'transfers' => $member->transfers()
                ->with(['fromChapter:id,name', 'toChapter:id,name', 'requester:id,name', 'decider:id,name'])
                ->latest()
                ->orderByDesc('id')
                ->get(),
            'suggestedUsername' => $member->user_id === null && $request->user()?->can('members.manage')
                ? $credentials->suggestUsername($member)
                : null,
            'canHaveAccount' => ! in_array($member->status, CreateMemberAccountAction::STATUSES_WITHOUT_ACCOUNTS, true),
            'canTransfer' => $request->user()?->can('request', [MemberTransfer::class, $member]) ?? false,
            'transferIsImmediate' => $request->user()?->isAdmin() ?? false,
            'transferClubs' => Chapter::query()
                ->withoutGlobalScope(Chapter::JURISDICTION_SCOPE)
                ->where('is_active', true)
                ->whereKeyNot($member->chapter_id)
                ->orderBy('name')
                ->get(['id', 'name']),
            'billings' => $member->billings()->with('feeType:id,name')->withMax('reminders as last_reminded_at', 'created_at')->latest()->orderByDesc('id')->limit(100)->get(),
            'payments' => $member->payments()->latest()->orderByDesc('id')->limit(100)->get(),
            'documents' => $member->documents()->latest('issued_at')->orderByDesc('id')->get(),
            'officerTerms' => $member->officerTerms()->with('chapter:id,name')->orderByDesc('term_start')->get(),
            'applicantSteps' => $member->applicantSteps()->with('letterOfIntent:id,type')->get()
                ->sortBy(fn (ApplicantStep $step): int => array_search($step->step, InductionStep::cases(), true))
                ->values()
                ->map(fn (ApplicantStep $step): array => [
                    'id' => $step->id,
                    'step' => $step->step->value,
                    'label' => $step->step->label(),
                    'completed_on' => $step->completed_on->toDateString(),
                    'letter_id' => $step->letter_of_intent_id,
                ]),
            'inductionSteps' => InductionStep::options(),
            'canManageApplicant' => $request->user()?->can('manageApplicant', [LetterOfIntent::class, $member]) ?? false,
            'auditLogs' => Inertia::defer(fn () => AuditLog::query()
                ->with('user:id,name')
                ->where('auditable_type', $member->getMorphClass())
                ->where('auditable_id', $member->id)
                ->latest()
                ->orderByDesc('id')
                ->limit(50)
                ->get()),
            'chapters' => Chapter::query()->orderBy('name')->get(['id', 'name']),
            'positions' => OfficerPosition::options(),
            'documentTypes' => DocumentType::options(),
            'paymentMethods' => array_map(fn (PaymentMethod $method): array => ['value' => $method->value, 'label' => $method->label()], PaymentMethod::manual()),
        ]);
    }

    public function edit(Member $member): Response
    {
        $member->load('sponsor:id,member_no,first_name,last_name')->append('signature_url');

        return Inertia::render('members/form', [...$this->formOptions(), 'member' => $member]);
    }

    public function update(MemberRequest $request, Member $member, SaveMemberAction $save): RedirectResponse
    {
        $save->handle($request->safe()->except('confirmed_not_duplicate'), $member, $request->file('photo'), $request->file('signature'));

        $this->toast('Member updated.');

        return to_route('members.show', $member);
    }

    public function destroy(Member $member): RedirectResponse
    {
        $this->authorize('members.manage');

        if ($member->billings()->outstanding()->exists()) {
            $this->toast('This member still has outstanding billings. Settle or cancel them first.', 'error');

            return back();
        }

        $member->delete();

        $this->toast("Member {$member->member_no} archived.");

        return to_route('members.index');
    }

    /**
     * @return array{in_good_standing: bool, delinquent_balance: int, grace_days: int}
     */
    private function standing(Member $member): array
    {
        return [
            'in_good_standing' => $member->isInGoodStanding(),
            'delinquent_balance' => $member->delinquentBalance(),
            'grace_days' => (int) Setting::get('good_standing_grace_days'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'chapters' => Chapter::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'statuses' => MemberStatus::options(),
            'genders' => Gender::options(),
            'civilStatuses' => CivilStatus::options(),
        ];
    }
}
