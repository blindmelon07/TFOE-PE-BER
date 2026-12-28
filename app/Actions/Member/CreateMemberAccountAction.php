<?php

namespace App\Actions\Member;

use App\Enums\MemberStatus;
use App\Models\Member;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\MemberCredentials;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Creates a member's portal account with a username and the starting password (first initial + last name). The member
 * must choose a new password on first sign-in. Used by club secretaries for members with or without an email.
 *
 * An approved registration passes the email and password the member already chose, so nothing has to be changed.
 */
class CreateMemberAccountAction
{
    /**
     * @var list<MemberStatus>
     */
    public const array STATUSES_WITHOUT_ACCOUNTS = [MemberStatus::Expelled, MemberStatus::Deceased];

    public function __construct(private MemberCredentials $credentials, private AuditLogger $audit) {}

    /**
     * @param  string|null  $username  Chosen by the secretary; a username is suggested when left empty.
     * @param  string|null  $email  Sign-in email from the member's registration; defaults to the email on record when free.
     * @param  string|null  $password  Password (or its hash) the member chose; defaults to the starting password.
     *
     * @throws ValidationException
     */
    public function handle(Member $member, ?string $username = null, ?string $email = null, ?string $password = null): User
    {
        if ($member->user_id !== null) {
            throw ValidationException::withMessages(['username' => "{$member->full_name} already has a portal account."]);
        }

        if (in_array($member->status, self::STATUSES_WITHOUT_ACCOUNTS, true)) {
            throw ValidationException::withMessages(['username' => "{$member->status->label()} members cannot get a portal account."]);
        }

        $username = blank($username) ? $this->credentials->suggestUsername($member) : Str::lower(trim($username));

        if (preg_match(MemberCredentials::USERNAME_PATTERN, $username) !== 1) {
            throw ValidationException::withMessages(['username' => 'Use 3 to 50 lowercase letters, numbers, dots, dashes or underscores.']);
        }

        if ($this->credentials->usernameTaken($username)) {
            throw ValidationException::withMessages(['username' => "The username {$username} is already taken."]);
        }

        if ($email !== null && User::query()->where('email', $email)->exists()) {
            throw ValidationException::withMessages(['email' => "Another account already uses {$email}."]);
        }

        $user = DB::transaction(function () use ($member, $username, $email, $password): User {
            $emailIsFree = filled($member->email) && ! User::query()->where('email', $member->email)->exists();

            $user = User::create([
                'name' => $member->full_name,
                'username' => $username,
                'email' => $email ?? ($emailIsFree ? $member->email : null),
                'password' => $password ?? $this->credentials->startingPassword($member),
                'is_active' => true,
            ]);
            $user->forceFill(['must_change_password' => $password === null])->save();
            $user->assignRole(User::ROLE_MEMBER);

            $member->update(['user_id' => $user->id]);

            return $user;
        });

        $this->audit->log('portal_account_created', $member, "Portal account {$username} created");

        return $user;
    }
}
