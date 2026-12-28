<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Member\CreateMemberAccountAction;
use App\Actions\Member\DecideRegistrationAction;
use App\Enums\RegistrationStatus;
use App\Http\Controllers\Controller;
use App\Models\Chapter;
use App\Models\Member;
use App\Models\MemberRegistration;
use App\Models\Setting;
use App\Models\User;
use App\Services\Documents\QrCode;
use App\Services\DuplicateMemberFinder;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Registrations sent from the public page, reviewed by the secretary of the chosen club, and the posters that invite
 * members to register.
 */
class MemberRegistrationController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', MemberRegistration::class);

        $filters = $request->only(['status']);

        return Inertia::render('registrations/index', [
            'registrations' => MemberRegistration::query()
                ->with(['chapter:id,name', 'decider:id,name'])
                ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
                ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [RegistrationStatus::Pending->value])
                ->latest()
                ->orderByDesc('id')
                ->paginate(20)
                ->withQueryString(),
            'filters' => $filters,
            'statuses' => RegistrationStatus::options(),
            'clubs' => Chapter::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'code'])
                ->map(fn (Chapter $chapter): array => [
                    'id' => $chapter->id,
                    'name' => $chapter->name,
                    'register_url' => route('register', ['club' => $chapter->code]),
                ]),
        ]);
    }

    public function show(MemberRegistration $registration, DuplicateMemberFinder $finder): Response
    {
        $this->authorize('view', $registration);

        $isPending = $registration->status === RegistrationStatus::Pending;
        $available = $isPending ? Member::query()
            ->where('chapter_id', $registration->chapter_id)
            ->whereNull('user_id')
            ->whereNotIn('status', CreateMemberAccountAction::STATUSES_WITHOUT_ACCOUNTS)
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get(['id', 'member_no', 'first_name', 'middle_name', 'last_name', 'suffix']) : collect();

        $matches = $isPending ? $finder->find([
            ...$registration->only(['first_name', 'last_name', 'email', 'mobile']),
            'birthdate' => $registration->birthdate->toDateString(),
        ]) : [];

        return Inertia::render('registrations/show', [
            'registration' => $registration->load(['chapter:id,name', 'decider:id,name', 'member:id,member_no,first_name,middle_name,last_name,suffix']),
            'matches' => array_map(fn (array $match): array => [
                ...$match,
                'can_link' => $available->contains('id', $match['id']),
            ], $matches),
            'clubMembers' => $available
                ->map(fn (Member $member): array => [
                    'id' => $member->id,
                    'label' => "{$member->last_name}, {$member->first_name} {$member->middle_name} ({$member->member_no})",
                ])
                ->values(),
        ]);
    }

    public function approve(Request $request, MemberRegistration $registration, DecideRegistrationAction $decide): RedirectResponse
    {
        $this->authorize('decide', $registration);

        $validated = $request->validate([
            'add_as_applicant' => ['required', 'boolean'],
            'member_id' => [
                'exclude_if:add_as_applicant,true',
                'required',
                'integer',
                Rule::exists('members', 'id')->where('chapter_id', $registration->chapter_id)->whereNull('deleted_at'),
            ],
        ], ['member_id.required' => 'Choose the member record that belongs to this person.']);

        /** @var User $user */
        $user = $request->user();
        $memberId = isset($validated['member_id']) ? (int) $validated['member_id'] : null;
        $approved = $decide->approve($registration, $memberId, $user);
        $loginName = $approved->member?->user?->loginName();

        $this->toast($approved->email === null
            ? "Approved. Tell {$approved->first_name} to sign in with the username {$loginName}."
            : "Approved. {$approved->first_name} will be told by email and can sign in now.");

        return to_route('registrations.show', $registration);
    }

    public function reject(Request $request, MemberRegistration $registration, DecideRegistrationAction $decide): RedirectResponse
    {
        $this->authorize('decide', $registration);

        $validated = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        /** @var User $user */
        $user = $request->user();
        $decide->reject($registration, $user, $validated['reason']);

        $this->toast('Registration rejected.');

        return to_route('registrations.index');
    }

    /**
     * A4 posters with a QR code that opens registration with the club already chosen: one page per club.
     */
    public function poster(Request $request, QrCode $qrCode): HttpResponse
    {
        $this->authorize('viewAny', MemberRegistration::class);

        $clubs = Chapter::query()
            ->where('is_active', true)
            ->when($request->integer('chapter_id'), fn ($query, $id) => $query->whereKey($id))
            ->orderBy('name')
            ->get(['id', 'name', 'code']);
        abort_if($clubs->isEmpty(), 404);

        return Pdf::loadView('pdf.registration-poster', [
            'orgName' => Setting::get('org_name'),
            'logo' => Setting::logoFilePath(),
            'site' => $request->getHttpHost(),
            'posters' => $clubs->map(fn (Chapter $chapter): array => [
                'club' => $chapter->name,
                'qr' => $qrCode->pngDataUri(route('register', ['club' => $chapter->code])),
            ]),
        ])->setPaper('a4')->download($clubs->count() === 1
            ? 'registration-poster-'.str($clubs->first()->code)->slug().'.pdf'
            : 'registration-posters.pdf');
    }
}
