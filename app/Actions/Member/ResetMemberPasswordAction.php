<?php

namespace App\Actions\Member;

use App\Models\Member;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\MemberCredentials;
use Illuminate\Validation\ValidationException;

/**
 * Puts a member's portal password back to the starting password so the secretary can hand it out again, for members
 * who forgot their password and have no email to reset it with. The member must choose a new one on next sign-in.
 */
class ResetMemberPasswordAction
{
    public function __construct(private MemberCredentials $credentials, private AuditLogger $audit) {}

    /**
     * @throws ValidationException
     */
    public function handle(Member $member): User
    {
        $user = $member->user;

        if (! $user instanceof User) {
            throw ValidationException::withMessages(['username' => "{$member->full_name} has no portal account yet."]);
        }

        if ($user->isStaff()) {
            throw ValidationException::withMessages(['username' => 'This is an officer account. Officers reset their password from the sign-in page or through an administrator.']);
        }

        $user->forceFill([
            'password' => $this->credentials->startingPassword($member),
            'must_change_password' => true,
        ])->save();

        $this->audit->log('portal_password_reset', $member, "Portal password for {$user->loginName()} reset to the starting password");

        return $user;
    }
}
