<?php

use App\Enums\MemberStatus;
use App\Models\Chapter;
use App\Models\Member;
use App\Models\User;
use App\Services\CelebrationFinder;
use Carbon\CarbonImmutable;

beforeEach(fn () => $this->travelTo(CarbonImmutable::parse('2026-11-30 09:00')));

it('lists birthdays and induction anniversaries in the month, in date order', function () {
    $chapter = Chapter::factory()->create();
    Member::factory()->for($chapter)->create(['middle_name' => null, 'first_name' => 'Jose', 'last_name' => 'Rizal', 'birthdate' => '1990-12-19', 'initiated_at' => '2015-12-05']);
    Member::factory()->for($chapter)->create(['middle_name' => null, 'initiated_at' => null, 'first_name' => 'Andres', 'last_name' => 'Bonifacio', 'birthdate' => '1985-12-01']);
    Member::factory()->for($chapter)->create(['middle_name' => null, 'initiated_at' => null, 'first_name' => 'Outside', 'last_name' => 'Month', 'birthdate' => '1985-11-30']);

    $this->actingAs(clubOfficer(User::ROLE_PRESIDENT, $chapter))
        ->get(route('celebrations.index', ['month' => '2026-12']))
        ->assertInertia(fn ($page) => $page
            ->where('monthLabel', 'December 2026')
            ->has('celebrations', 3)
            ->where('celebrations.0.date', '2026-12-01')
            ->where('celebrations.0.type', 'birthday')
            ->where('celebrations.0.years', 41)
            ->where('celebrations.1.date', '2026-12-05')
            ->where('celebrations.1.type', 'anniversary')
            ->where('celebrations.1.years', 11)
            ->where('celebrations.2.member.full_name', 'Jose Rizal'));
});

it('filters by type', function () {
    $chapter = Chapter::factory()->create();
    Member::factory()->for($chapter)->create(['middle_name' => null, 'birthdate' => '1990-12-19', 'initiated_at' => '2015-12-05']);

    $this->actingAs(staff())
        ->get(route('celebrations.index', ['month' => '2026-12', 'type' => 'anniversary']))
        ->assertInertia(fn ($page) => $page->has('celebrations', 1)->where('celebrations.0.type', 'anniversary'));
});

it('leaves out deceased, expelled, and archived members and other clubs', function () {
    $chapter = Chapter::factory()->create();
    Member::factory()->for($chapter)->withStatus(MemberStatus::Deceased)->create(['middle_name' => null, 'initiated_at' => null, 'birthdate' => '1990-12-19']);
    Member::factory()->for($chapter)->withStatus(MemberStatus::Expelled)->create(['middle_name' => null, 'initiated_at' => null, 'birthdate' => '1990-12-19']);
    Member::factory()->for($chapter)->create(['middle_name' => null, 'initiated_at' => null, 'birthdate' => '1990-12-19'])->delete();
    Member::factory()->create(['middle_name' => null, 'initiated_at' => null, 'birthdate' => '1990-12-19']);
    Member::factory()->for($chapter)->withStatus(MemberStatus::Alumni)->create(['middle_name' => null, 'initiated_at' => null, 'birthdate' => '1990-12-19']);

    $this->actingAs(clubOfficer(User::ROLE_SECRETARY, $chapter))
        ->get(route('celebrations.index', ['month' => '2026-12']))
        ->assertInertia(fn ($page) => $page->has('celebrations', 1));
});

it('skips the induction date itself and the year of birth', function () {
    Member::factory()->create(['middle_name' => null, 'birthdate' => '2026-12-10', 'initiated_at' => '2026-12-03']);

    expect(app(CelebrationFinder::class)->between(CarbonImmutable::parse('2026-12-01'), CarbonImmutable::parse('2026-12-31')))->toBe([]);
});

it('celebrates a February 29 birthday on February 28 in other years', function () {
    Member::factory()->create(['middle_name' => null, 'initiated_at' => null, 'birthdate' => '1996-02-29']);

    $found = app(CelebrationFinder::class)->between(CarbonImmutable::parse('2027-02-01'), CarbonImmutable::parse('2027-02-28'));

    expect($found)->toHaveCount(1)
        ->and($found[0]['date'])->toBe('2027-02-28')
        ->and($found[0]['years'])->toBe(31);
});

it('handles a range across the new year', function () {
    Member::factory()->create(['middle_name' => null, 'initiated_at' => null, 'birthdate' => '1990-12-31']);
    Member::factory()->create(['middle_name' => null, 'initiated_at' => null, 'birthdate' => '1990-01-02']);

    $found = app(CelebrationFinder::class)->between(CarbonImmutable::parse('2026-12-20'), CarbonImmutable::parse('2027-01-10'));

    expect(array_column($found, 'date'))->toBe(['2026-12-31', '2027-01-02']);
});

it('shows the next 30 days on the officer dashboard', function () {
    $chapter = Chapter::factory()->create();
    Member::factory()->for($chapter)->create(['middle_name' => null, 'initiated_at' => null, 'birthdate' => '1990-12-15']);
    Member::factory()->for($chapter)->create(['middle_name' => null, 'initiated_at' => null, 'birthdate' => '1990-02-15']);

    $this->actingAs(clubOfficer(User::ROLE_TREASURER, $chapter))
        ->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page->has('celebrations', 1)->where('celebrations.0.date', '2026-12-15'));
});
