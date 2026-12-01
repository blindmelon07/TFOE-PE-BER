<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Member\CreateMemberAccountAction;
use App\Http\Controllers\Controller;
use App\Models\Chapter;
use App\Models\Member;
use App\Models\User;
use App\Services\MemberCredentials;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * A club's member portal accounts: which members have one, the sign-in details to hand out to members who have not
 * changed their starting password yet, and creating accounts for every member who has none.
 */
class PortalAccountController extends Controller
{
    public function index(Request $request, MemberCredentials $credentials): Response
    {
        $chapters = $this->manageableChapters($request);
        $chapter = $chapters->firstWhere('id', $request->integer('chapter_id')) ?? $chapters->first();

        $members = $chapter === null ? collect() : Member::query()
            ->where('chapter_id', $chapter->id)
            ->with(['user:id,username,email,is_active,must_change_password,last_login_at', 'user.roles:id,name'])
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->orderBy('id')
            ->get()
            ->map(fn (Member $member): array => [
                'id' => $member->id,
                'member_no' => $member->member_no,
                'full_name' => $member->full_name,
                'status' => $member->status->value,
                'can_have_account' => ! in_array($member->status, CreateMemberAccountAction::STATUSES_WITHOUT_ACCOUNTS, true),
                'account' => $member->user === null ? null : [
                    'username' => $member->user->username,
                    'email' => $member->user->email,
                    'is_active' => $member->user->is_active,
                    'is_officer' => $member->user->isStaff(),
                    'last_login_at' => $member->user->last_login_at?->toIso8601String(),
                    'starting_password' => $member->user->must_change_password && ! $member->user->isStaff()
                        ? $credentials->startingPassword($member)
                        : null,
                ],
            ]);

        return Inertia::render('portal-accounts/index', [
            'chapters' => $chapters->map->only(['id', 'name'])->values(),
            'chapter' => $chapter?->only(['id', 'name']),
            'members' => $members->values(),
        ]);
    }

    public function store(Request $request, CreateMemberAccountAction $create): RedirectResponse
    {
        $chapter = $this->manageableChapters($request)->firstWhere('id', $request->integer('chapter_id'));
        abort_if($chapter === null, 404);

        $members = Member::query()
            ->where('chapter_id', $chapter->id)
            ->whereNull('user_id')
            ->whereNotIn('status', CreateMemberAccountAction::STATUSES_WITHOUT_ACCOUNTS)
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->orderBy('id')
            ->get();

        foreach ($members as $member) {
            $create->handle($member);
        }

        $this->toast($members->isEmpty()
            ? "Every member of {$chapter->name} who can have an account already has one."
            : "Created {$members->count()} portal accounts for {$chapter->name}. Print the list to hand out the sign-in details.");

        return to_route('portal-accounts.index', ['chapter_id' => $chapter->id]);
    }

    /**
     * Clubs the signed-in officer may create accounts in: their own club, or every club for administrators.
     *
     * @return Collection<int, Chapter>
     */
    private function manageableChapters(Request $request): Collection
    {
        /** @var User $user */
        $user = $request->user();
        $chapterIds = $user->manageableChapterIds();

        return Chapter::query()
            ->when($chapterIds !== null, fn ($query) => $query->whereIn('id', $chapterIds))
            ->orderBy('name')
            ->get(['id', 'name']);
    }
}
