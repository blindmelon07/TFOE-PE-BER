<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Member\InviteMemberToPortalAction;
use App\Http\Controllers\Controller;
use App\Models\Member;
use Illuminate\Http\RedirectResponse;

class MemberAccountController extends Controller
{
    /**
     * Create or link the member's portal account and send a set-password email.
     */
    public function store(Member $member, InviteMemberToPortalAction $invite): RedirectResponse
    {
        $this->authorize('members.manage');

        $user = $invite->handle($member);

        $this->toast("Portal invitation sent to {$user->email}.");

        return back();
    }
}
