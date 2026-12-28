<?php

use App\Models\Chapter;
use App\Models\District;
use App\Models\Member;
use App\Models\User;
use Database\Seeders\ClubSeeder;
use Spatie\Permission\Models\Role;

it('creates every roster club with its own secretary and no members', function () {
    $this->seed(ClubSeeder::class);

    expect(District::query()->count())->toBe(11)
        ->and(Chapter::query()->count())->toBe(50)
        ->and(Member::query()->count())->toBe(0)
        ->and(User::role(User::ROLE_SECRETARY)->distinct()->count('chapter_id'))->toBe(50)
        ->and(Chapter::query()->where('code', 'BULAN')->sole()->district->code)->toBe('SORSOGON');
});

it('keeps existing clubs as they are and adds nothing when run again', function () {
    Chapter::factory()->create(['code' => 'BULAN', 'name' => 'Renamed Club']);

    $this->seed(ClubSeeder::class);
    $this->seed(ClubSeeder::class);

    expect(Chapter::query()->count())->toBe(50)
        ->and(Chapter::query()->where('code', 'BULAN')->sole()->name)->toBe('Renamed Club')
        ->and(User::query()->count())->toBe(50);
});

it('sets up the roles first on an empty database', function () {
    Role::query()->delete();

    $this->seed(ClubSeeder::class);

    expect(User::query()->where('username', 'sec.bulan')->sole()->can('members.manage'))->toBeTrue();
});
