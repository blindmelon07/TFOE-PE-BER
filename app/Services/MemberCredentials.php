<?php

namespace App\Services;

use App\Models\Member;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Sign-in details for member portal accounts that club secretaries create.
 *
 * The suggested username is the first word of the first name plus the last name ("marioabaluado"), with a number added
 * when taken. The starting password is the first letter of the first name plus the last name ("mabaluado"); members
 * must replace it on first sign-in.
 */
class MemberCredentials
{
    /**
     * Allowed usernames: lowercase letters, digits, dots, dashes and underscores.
     */
    public const string USERNAME_PATTERN = '/^[a-z0-9._-]{3,50}$/';

    public function suggestUsername(Member $member): string
    {
        $base = $this->plain(Str::before(trim($member->first_name), ' ')).$this->plain($member->last_name);
        $base = Str::limit($base === '' ? 'member' : $base, 45, '');

        $username = $base;

        for ($number = 2; $this->usernameTaken($username); $number++) {
            $username = $base.$number;
        }

        return $username;
    }

    public function startingPassword(Member $member): string
    {
        return mb_substr($this->plain($member->first_name), 0, 1).$this->plain($member->last_name);
    }

    public function usernameTaken(string $username): bool
    {
        return User::query()->where('username', $username)->exists();
    }

    /**
     * Lowercase ASCII letters and digits only: "Dela Peña" becomes "delapena".
     */
    private function plain(?string $value): string
    {
        return preg_replace('/[^a-z0-9]/', '', Str::lower(Str::ascii((string) $value))) ?? '';
    }
}
