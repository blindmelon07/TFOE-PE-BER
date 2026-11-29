<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Member\SaveMemberAction;
use App\Enums\CivilStatus;
use App\Enums\DocumentType;
use App\Enums\Gender;
use App\Enums\MemberStatus;
use App\Enums\OfficerPosition;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\MemberRequest;
use App\Models\AuditLog;
use App\Models\Chapter;
use App\Models\District;
use App\Models\Member;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MemberController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'district_id', 'chapter_id', 'status', 'batch']);

        $members = Member::query()
            ->with('chapter:id,name')
            ->search($filters['search'] ?? null)
            ->when($filters['chapter_id'] ?? null, fn ($query, $id) => $query->where('chapter_id', $id))
            ->when($filters['district_id'] ?? null, fn ($query, $id) => $query->whereRelation('chapter', 'district_id', $id))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['batch'] ?? null, fn ($query, $batch) => $query->where('batch_name', 'like', "%{$batch}%"))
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

    public function store(MemberRequest $request, SaveMemberAction $save): RedirectResponse
    {
        $member = $save->handle($request->validated(), photo: $request->file('photo'));

        $this->toast("Member {$member->member_no} created.");

        return to_route('members.show', $member);
    }

    public function show(Member $member): Response
    {
        $member->load(['chapter:id,name', 'sponsor:id,member_no,first_name,last_name', 'user:id,email,is_active,last_login_at']);

        return Inertia::render('members/show', [
            'member' => $member,
            'balance' => $member->outstandingBalance(),
            'billings' => $member->billings()->with('feeType:id,name')->latest()->orderByDesc('id')->limit(100)->get(),
            'payments' => $member->payments()->latest()->orderByDesc('id')->limit(100)->get(),
            'documents' => $member->documents()->latest('issued_at')->orderByDesc('id')->get(),
            'officerTerms' => $member->officerTerms()->with('chapter:id,name')->orderByDesc('term_start')->get(),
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
        $member->load('sponsor:id,member_no,first_name,last_name');

        return Inertia::render('members/form', [...$this->formOptions(), 'member' => $member]);
    }

    public function update(MemberRequest $request, Member $member, SaveMemberAction $save): RedirectResponse
    {
        $save->handle($request->validated(), $member, $request->file('photo'));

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
