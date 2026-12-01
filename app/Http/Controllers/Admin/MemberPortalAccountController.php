<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Member\CreateMemberAccountAction;
use App\Actions\Member\ResetMemberPasswordAction;
use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Services\MemberCredentials;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Club secretaries create a member's portal account (username + starting password) and reset it when forgotten.
 */
class MemberPortalAccountController extends Controller
{
    public function store(Request $request, Member $member, CreateMemberAccountAction $create, MemberCredentials $credentials): RedirectResponse
    {
        $validated = $request->validate(['username' => ['nullable', 'string', 'max:50']]);

        $user = $create->handle($member, $validated['username'] ?? null);

        $this->toast("Account created. Username: {$user->username} · Starting password: {$credentials->startingPassword($member)}");

        return back();
    }

    public function resetPassword(Member $member, ResetMemberPasswordAction $reset, MemberCredentials $credentials): RedirectResponse
    {
        $user = $reset->handle($member);

        $this->toast("Password reset. {$user->loginName()} can sign in with {$credentials->startingPassword($member)} and must choose a new password.");

        return back();
    }
}
