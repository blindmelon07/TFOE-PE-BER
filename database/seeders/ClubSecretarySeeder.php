<?php

namespace Database\Seeders;

use App\Enums\JurisdictionLevel;
use App\Models\Chapter;
use App\Models\User;
use App\Services\MemberCredentials;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Creates a Secretary sign-in for every active club that has none, so each club can approve its own registrations.
 *
 * Each account gets a username made from the club code (e.g. "sec.bulan") and its own random starting password, which
 * must be changed on first sign-in. The passwords are printed once and are not stored anywhere readable.
 *
 * Safe to run more than once: a club that already has a secretary, active or not, is skipped and its account is left
 * untouched.
 *
 * Run with: php artisan db:seed --class=ClubSecretarySeeder --force
 */
class ClubSecretarySeeder extends Seeder
{
    public const string USERNAME_PREFIX = 'sec.';

    public function __construct(private MemberCredentials $credentials) {}

    public function run(): void
    {
        $clubsWithSecretary = User::role(User::ROLE_SECRETARY)
            ->where('level', JurisdictionLevel::Club)
            ->whereNotNull('chapter_id')
            ->pluck('chapter_id');

        $clubs = Chapter::query()->where('is_active', true)->orderBy('name')->get();
        $clubsToSeed = $clubs->whereNotIn('id', $clubsWithSecretary);

        $accounts = DB::transaction(fn (): array => $clubsToSeed
            ->map(fn (Chapter $club): array => $this->createSecretary($club))
            ->values()
            ->all());

        $skipped = $clubs->count() - count($accounts);
        $this->command?->info('Club secretaries: '.count($accounts)." created, {$skipped} clubs already had one.");

        if ($accounts !== []) {
            $this->command?->table(['Club', 'Username', 'Starting password'], $accounts);
            $this->command?->warn('Copy this list now: the passwords are shown only once.');
        }
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    private function createSecretary(Chapter $club): array
    {
        $username = $this->availableUsername($club);
        $password = $this->startingPassword();

        $user = User::query()->create([
            'name' => Str::limit("{$club->name} Secretary", 255, ''),
            'username' => $username,
            'password' => $password,
            'is_active' => true,
            'level' => JurisdictionLevel::Club,
            'chapter_id' => $club->id,
        ]);
        $user->forceFill(['must_change_password' => true])->save();
        $user->assignRole(User::ROLE_SECRETARY);

        return [$club->name, $username, $password];
    }

    private function availableUsername(Chapter $club): string
    {
        $base = self::USERNAME_PREFIX.Str::limit(Str::slug($club->code), 40, '');
        $username = $base;

        for ($number = 2; $this->credentials->usernameTaken($username); $number++) {
            $username = "{$base}{$number}";
        }

        return $username;
    }

    /**
     * Three random groups such as "kwmt-7394-hbxp", without characters that are easily confused when copied by hand.
     */
    private function startingPassword(): string
    {
        $pick = fn (string $characters): string => implode('', array_map(
            fn (): string => $characters[random_int(0, strlen($characters) - 1)],
            range(1, 4),
        ));

        return implode('-', [$pick('abcdefghjkmnpqrstuvwxyz'), $pick('23456789'), $pick('abcdefghjkmnpqrstuvwxyz')]);
    }
}
