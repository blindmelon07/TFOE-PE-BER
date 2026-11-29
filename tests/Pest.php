<?php

use App\Models\Chapter;
use App\Models\Member;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(fn () => $this->seed(RolesAndPermissionsSeeder::class))
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
*/

/**
 * Create a back-office user with the given role. Officers other than the admin are regional officers,
 * so they see every club but cannot change club records.
 */
function staff(string $role = User::ROLE_ADMIN): User
{
    $factory = User::factory()->role($role);

    return ($role === User::ROLE_ADMIN ? $factory : $factory->atRegion())->create();
}

/**
 * Create a club-level officer who manages the given club.
 */
function clubOfficer(string $role, Chapter $chapter): User
{
    return User::factory()->role($role)->atClub($chapter)->create();
}

/**
 * Create an active member with a portal account and return the member.
 */
function portalMember(array $attributes = []): Member
{
    return Member::factory()->withUser()->create($attributes);
}
