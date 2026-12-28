<?php

namespace Database\Seeders;

use App\Models\Chapter;
use App\Models\District;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

/**
 * Sets up the districts and clubs of the BICOL 2026 roster (database/seeders/data/bicol-roster-2026.php) without its
 * members, then a Secretary sign-in for every active club through ClubSecretarySeeder.
 *
 * Safe to run more than once: districts and clubs are matched by code and never changed when they already exist, and
 * clubs that already have a secretary are skipped.
 *
 * Run with: php artisan db:seed --class=ClubSeeder --force
 */
class ClubSeeder extends Seeder
{
    public function run(): void
    {
        /** @var list<array{name: string, code: string, clubs: list<array{name: string, code: string}>}> $districts */
        $districts = require database_path('seeders/data/bicol-roster-2026.php');

        $created = 0;
        $existing = 0;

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

                $club->wasRecentlyCreated ? $created++ : $existing++;
            }
        }

        $this->command?->info("Clubs: {$created} created, {$existing} already present.");

        // Only when missing, because the roles seeder resets every role to its default permissions.
        if (! Role::query()->where('name', User::ROLE_SECRETARY)->exists()) {
            $this->call(RolesAndPermissionsSeeder::class);
        }

        $this->call(ClubSecretarySeeder::class);
    }
}
