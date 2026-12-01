<?php

namespace App\Actions\Member;

use App\Models\Member;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Creates (or links) a portal account for a member and emails a link to set their password.
 */
class InviteMemberToPortalAction
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @throws ValidationException
     */
    public function handle(Member $member): User
    {
        if (blank($member->email)) {
            throw ValidationException::withMessages(['email' => 'Add an email address to the member before inviting them.']);
        }

        $user = DB::transaction(function () use ($member): User {
            $user = $member->user ?? User::query()->where('email', $member->email)->first();

            if ($user !== null && $user->member !== null && $user->member->isNot($member)) {
                throw ValidationException::withMessages(['email' => 'This email is already linked to another member.']);
            }

            $user ??= User::create([
                'name' => "{$member->first_name} {$member->last_name}",
                'email' => $member->email,
                'password' => Str::password(32),
                'is_active' => true,
            ]);

            if (blank($user->email)) {
                if (User::query()->where('email', $member->email)->exists()) {
                    throw ValidationException::withMessages(['email' => 'This email is already used by another account.']);
                }

                $user->update(['email' => $member->email]);
            }

            if (! $user->hasRole(User::ROLE_MEMBER) && ! $user->isStaff()) {
                $user->assignRole(User::ROLE_MEMBER);
            }

            $member->update(['user_id' => $user->id]);

            return $user;
        });

        Password::sendResetLink(['email' => $user->email]);

        $this->audit->log('portal_invite_sent', $member, "Portal invitation sent to {$user->email}");

        return $user;
    }
}
