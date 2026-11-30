<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Member\TransferMemberAction;
use App\Enums\TransferStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMemberTransferRequest;
use App\Models\Chapter;
use App\Models\Member;
use App\Models\MemberTransfer;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MemberTransferController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', MemberTransfer::class);

        /** @var User $user */
        $user = $request->user();
        $filters = $request->only(['status', 'direction']);
        $clubId = $user->chapter_id;

        $transfers = MemberTransfer::query()
            ->with([
                'member:id,member_no,first_name,middle_name,last_name,suffix,photo_path',
                'fromChapter:id,name',
                'toChapter:id,name',
                'requester:id,name',
                'decider:id,name',
            ])
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($clubId && ($filters['direction'] ?? null) === 'incoming', fn ($query) => $query->where('to_chapter_id', $clubId))
            ->when($clubId && ($filters['direction'] ?? null) === 'outgoing', fn ($query) => $query->where('from_chapter_id', $clubId))
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [TransferStatus::Pending->value])
            ->latest()
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (MemberTransfer $transfer): array => [
                ...$transfer->toArray(),
                'can_accept' => $user->can('accept', $transfer),
                'can_cancel' => $user->can('cancel', $transfer),
            ]);

        return Inertia::render('transfers/index', [
            'transfers' => $transfers,
            'filters' => $filters,
            'statuses' => TransferStatus::options(),
            'isClubOfficer' => $clubId !== null,
        ]);
    }

    public function store(StoreMemberTransferRequest $request, Member $member, TransferMemberAction $transfers): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $destination = Chapter::query()->withoutGlobalScope(Chapter::JURISDICTION_SCOPE)->findOrFail($request->integer('to_chapter_id'));

        $transfer = $transfers->request($member, $destination, $request->validated('reason'), $user);

        $this->toast($transfer->status === TransferStatus::Completed
            ? "{$member->full_name} moved to {$destination->name}."
            : "Transfer requested. {$destination->name} needs to accept it.");

        return $transfer->status === TransferStatus::Completed ? to_route('members.show', $member) : back();
    }

    public function accept(Request $request, MemberTransfer $transfer, TransferMemberAction $transfers): RedirectResponse
    {
        $this->authorize('accept', $transfer);

        $validated = $request->validate(['note' => ['nullable', 'string', 'max:255']]);
        /** @var User $user */
        $user = $request->user();
        $transfers->accept($transfer, $user, $validated['note'] ?? null);

        $this->toast("{$transfer->member->full_name} is now a member of {$transfer->toChapter->name}.");

        return back();
    }

    public function decline(Request $request, MemberTransfer $transfer, TransferMemberAction $transfers): RedirectResponse
    {
        $this->authorize('decline', $transfer);

        $validated = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        /** @var User $user */
        $user = $request->user();
        $transfers->decline($transfer, $user, $validated['reason']);

        $this->toast('Transfer declined.');

        return back();
    }

    public function cancel(Request $request, MemberTransfer $transfer, TransferMemberAction $transfers): RedirectResponse
    {
        $this->authorize('cancel', $transfer);

        $validated = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        /** @var User $user */
        $user = $request->user();
        $transfers->cancel($transfer, $user, $validated['reason']);

        $this->toast('Transfer cancelled.');

        return back();
    }
}
