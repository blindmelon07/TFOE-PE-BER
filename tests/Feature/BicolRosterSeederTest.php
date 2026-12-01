<?php

use App\Enums\MemberStatus;
use App\Models\Chapter;
use App\Models\District;
use App\Models\Member;
use Database\Seeders\BicolRosterSeeder;

it('loads the roster districts, clubs and active members with member numbers', function () {
    $this->seed(BicolRosterSeeder::class);

    expect(District::query()->count())->toBe(11)
        ->and(Chapter::query()->count())->toBe(50)
        ->and(Member::query()->count())->toBe(1067)
        ->and(Member::query()->where('status', '!=', MemberStatus::Active)->exists())->toBeFalse()
        ->and(Member::query()->distinct()->count('member_no'))->toBe(1067);

    $member = Member::query()->where('last_name', 'Que')->sole();
    expect($member)
        ->first_name->toBe('Roberto')
        ->middle_name->toBe('M.')
        ->suffix->toBe('Jr.')
        ->and($member->chapter->name)->toBe('Bulan EC')
        ->and($member->chapter->district->name)->toBe('Sorsogon District')
        ->and($member->statusChanges()->sole()->reason)->toBe(BicolRosterSeeder::STATUS_REASON);
});

it('adds nothing when run again', function () {
    $this->seed(BicolRosterSeeder::class);
    $this->seed(BicolRosterSeeder::class);

    expect(District::query()->count())->toBe(11)
        ->and(Chapter::query()->count())->toBe(50)
        ->and(Member::query()->count())->toBe(1067);
});

it('skips a roster member who already exists, even in another club', function () {
    $existing = Member::factory()->create(['first_name' => 'Roberto', 'middle_name' => 'M.', 'last_name' => 'Que', 'suffix' => 'Jr.']);

    $this->seed(BicolRosterSeeder::class);

    expect(Member::query()->where('last_name', 'Que')->sole()->is($existing))->toBeTrue()
        ->and(Member::query()->count())->toBe(1067);
});
