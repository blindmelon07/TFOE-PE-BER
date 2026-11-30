<?php

namespace App\Services;

use App\Models\Chapter;
use App\Models\Member;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * Finds existing members (in any club, archived included) who may be the person about to be added.
 *
 * A name match counts when the birthdates agree or either is unknown; the same email or mobile number always counts.
 * Results show only what an officer needs to tell people apart, since they can come from clubs outside the
 * officer's jurisdiction.
 */
class DuplicateMemberFinder
{
    public const int LIMIT = 5;

    /**
     * @param  array{first_name?: string|null, last_name?: string|null, birthdate?: string|null, email?: string|null, mobile?: string|null}  $identity
     * @return list<array{id: int, member_no: string, full_name: string, chapter: string|null, status: string, archived: bool, reasons: list<string>}>
     */
    public function find(array $identity): array
    {
        $firstName = $this->normalizeName($identity['first_name'] ?? null);
        $lastName = $this->normalizeName($identity['last_name'] ?? null);
        $birthdate = $this->normalizeDate($identity['birthdate'] ?? null);
        $email = blank($identity['email'] ?? null) ? null : mb_strtolower(trim((string) $identity['email']));
        $mobiles = $this->mobileVariants($identity['mobile'] ?? null);
        $hasName = $firstName !== null && $lastName !== null;

        if (! $hasName && $email === null && $mobiles === []) {
            return [];
        }

        return Member::query()
            ->withoutGlobalScope(Member::JURISDICTION_SCOPE)
            ->withTrashed()
            ->with(['chapter' => fn ($query) => $query->withoutGlobalScope(Chapter::JURISDICTION_SCOPE)->select('id', 'name')])
            ->where(function (Builder $query) use ($hasName, $firstName, $lastName, $email, $mobiles): void {
                if ($hasName) {
                    $query->orWhere(fn (Builder $query) => $query
                        ->whereRaw('LOWER(TRIM(first_name)) = ?', [$firstName])
                        ->whereRaw('LOWER(TRIM(last_name)) = ?', [$lastName]));
                }

                if ($email !== null) {
                    $query->orWhereRaw('LOWER(TRIM(email)) = ?', [$email]);
                }

                if ($mobiles !== []) {
                    $query->orWhereIn('mobile', $mobiles);
                }
            })
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->limit(50)
            ->get()
            ->map(fn (Member $member): array => [
                'member' => $member,
                'reasons' => $this->reasons($member, $firstName, $lastName, $birthdate, $email, $mobiles),
            ])
            ->filter(fn (array $match): bool => $match['reasons'] !== [])
            ->take(self::LIMIT)
            ->map(fn (array $match): array => [
                'id' => $match['member']->id,
                'member_no' => $match['member']->member_no,
                'full_name' => $match['member']->full_name,
                'chapter' => $match['member']->chapter?->name,
                'status' => $match['member']->status->value,
                'archived' => $match['member']->trashed(),
                'reasons' => $match['reasons'],
            ])
            ->values()
            ->all();
    }

    /**
     * @param  list<string>  $mobiles
     * @return list<string>
     */
    private function reasons(Member $member, ?string $firstName, ?string $lastName, ?string $birthdate, ?string $email, array $mobiles): array
    {
        $reasons = [];
        $sameName = $firstName !== null
            && $this->normalizeName($member->first_name) === $firstName
            && $this->normalizeName($member->last_name) === $lastName;
        $memberBirthdate = $member->birthdate?->toDateString();

        if ($sameName && $birthdate !== null && $memberBirthdate === $birthdate) {
            $reasons[] = 'Same name and birthdate';
        } elseif ($sameName && ($birthdate === null || $memberBirthdate === null)) {
            $reasons[] = 'Same name';
        }

        if ($email !== null && mb_strtolower(trim((string) $member->email)) === $email) {
            $reasons[] = 'Same email';
        }

        if ($mobiles !== [] && in_array($member->mobile, $mobiles, true)) {
            $reasons[] = 'Same mobile number';
        }

        return $reasons;
    }

    private function normalizeName(?string $name): ?string
    {
        $name = $name === null ? '' : mb_strtolower(trim(preg_replace('/\s+/', ' ', $name) ?? ''));

        return $name === '' ? null : $name;
    }

    private function normalizeDate(?string $date): ?string
    {
        if (blank($date)) {
            return null;
        }

        try {
            return Carbon::parse($date)->toDateString();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * The ways a Philippine mobile number is commonly written: 09171234567, +639171234567, 639171234567.
     *
     * @return list<string>
     */
    private function mobileVariants(?string $mobile): array
    {
        $digits = preg_replace('/\D+/', '', (string) $mobile) ?? '';

        if (preg_match('/^(?:0|63)?(9\d{9})$/', $digits, $matches) !== 1) {
            return $digits === '' ? [] : [trim((string) $mobile)];
        }

        $local = $matches[1];

        return ["0{$local}", "+63{$local}", "63{$local}", $local];
    }
}
