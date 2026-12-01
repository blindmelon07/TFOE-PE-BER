<?php

namespace Database\Seeders;

use App\Actions\Member\SaveMemberAction;
use App\Enums\MemberStatus;
use App\Models\Chapter;
use App\Models\District;
use App\Models\Member;
use Illuminate\Database\Seeder;

/**
 * Loads the BICOL 2026 roster (database/seeders/data/bicol-roster-2026.php): its districts, their clubs and the
 * clubs' members, all marked Active and given member numbers the usual way.
 *
 * Safe to run more than once: districts and clubs are matched by code, and a member whose full name already exists
 * (in any club, archived included) is skipped.
 *
 * Run with: php artisan db:seed --class=BicolRosterSeeder --force
 */
class BicolRosterSeeder extends Seeder
{
    public const string STATUS_REASON = 'Loaded from the BICOL 2026 roster';

    public function __construct(private SaveMemberAction $saveMember) {}

    public function run(): void
    {
        /** @var list<array{name: string, code: string, clubs: list<array{name: string, code: string, members: list<array{0: string, 1: string|null, 2: string, 3: string|null}>}>}> $districts */
        $districts = require database_path('seeders/data/bicol-roster-2026.php');

        $created = 0;
        $skipped = 0;

        foreach ($districts as $districtData) {
            $district = District::query()->firstOrCreate(
                ['code' => $districtData['code']],
                ['name' => $districtData['name'], 'is_active' => true],
            );

            foreach ($districtData['clubs'] as $clubData) {
                $club = Chapter::query()->firstOrCreate(
                    ['code' => $clubData['code']],
                    ['name' => $clubData['name'], 'district_id' => $district->id, 'is_active' => true],
                );

                foreach ($clubData['members'] as [$firstName, $middleName, $lastName, $suffix]) {
                    if ($this->memberExists($firstName, $middleName, $lastName, $suffix)) {
                        $skipped++;

                        continue;
                    }

                    $this->saveMember->handle([
                        'chapter_id' => $club->id,
                        'first_name' => $firstName,
                        'middle_name' => $middleName,
                        'last_name' => $lastName,
                        'suffix' => $suffix,
                        'status' => MemberStatus::Active->value,
                        'status_reason' => self::STATUS_REASON,
                    ]);
                    $created++;
                }
            }
        }

        $this->command?->info("BICOL 2026 roster: {$created} members added, {$skipped} already present.");
    }

    private function memberExists(string $firstName, ?string $middleName, string $lastName, ?string $suffix): bool
    {
        return Member::query()
            ->withoutGlobalScope(Member::JURISDICTION_SCOPE)
            ->withTrashed()
            ->where('first_name', $firstName)
            ->where('middle_name', $middleName)
            ->where('last_name', $lastName)
            ->where('suffix', $suffix)
            ->exists();
    }
}
