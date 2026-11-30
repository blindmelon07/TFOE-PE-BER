<?php

use App\Models\Chapter;
use App\Models\Member;
use App\Models\User;

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function newMemberPayload(Chapter $chapter, array $overrides = []): array
{
    return [
        'chapter_id' => $chapter->id,
        'first_name' => 'Jose',
        'last_name' => 'Rizal',
        'status' => 'active',
        ...$overrides,
    ];
}

it('blocks a new member who matches someone in another club until confirmed', function () {
    $otherClub = Chapter::factory()->create(['name' => 'Bulan Eagles']);
    $existing = Member::factory()->for($otherClub)->create(['first_name' => 'Jose', 'last_name' => 'Rizal', 'birthdate' => '1990-06-19']);
    $chapter = Chapter::factory()->create();
    $officer = clubOfficer(User::ROLE_SECRETARY, $chapter);

    $this->actingAs($officer)
        ->post(route('members.store'), newMemberPayload($chapter, ['first_name' => ' jose ', 'birthdate' => '1990-06-19']))
        ->assertSessionHasErrors('confirmed_not_duplicate');

    expect(Member::query()->withoutGlobalScopes()->count())->toBe(1);

    $this->actingAs($officer)
        ->post(route('members.store'), newMemberPayload($chapter, ['birthdate' => '1990-06-19', 'confirmed_not_duplicate' => '1']))
        ->assertSessionHasNoErrors();

    expect(Member::query()->withoutGlobalScopes()->count())->toBe(2)
        ->and($existing->fresh())->not->toBeNull();
});

it('treats the same name with different birthdates as different people', function () {
    $chapter = Chapter::factory()->create();
    Member::factory()->for($chapter)->create(['first_name' => 'Jose', 'last_name' => 'Rizal', 'birthdate' => '1990-06-19']);

    $this->actingAs(staff())
        ->post(route('members.store'), newMemberPayload($chapter, ['birthdate' => '1985-01-01']))
        ->assertSessionHasNoErrors();
});

it('flags the same name when a birthdate is missing', function () {
    $chapter = Chapter::factory()->create();
    Member::factory()->for($chapter)->create(['first_name' => 'Jose', 'last_name' => 'Rizal', 'birthdate' => null]);

    $this->actingAs(staff())
        ->post(route('members.store'), newMemberPayload($chapter, ['birthdate' => '1990-06-19']))
        ->assertSessionHasErrors('confirmed_not_duplicate');
});

it('flags a matching email or mobile number written differently', function (array $existing, array $incoming) {
    $chapter = Chapter::factory()->create();
    Member::factory()->for($chapter)->create(['first_name' => 'Andres', 'last_name' => 'Bonifacio', ...$existing]);

    $this->actingAs(staff())
        ->post(route('members.store'), newMemberPayload($chapter, $incoming))
        ->assertSessionHasErrors('confirmed_not_duplicate');
})->with([
    'email' => [['email' => 'Jose@Example.com'], ['email' => 'jose@example.com']],
    'local vs international mobile' => [['mobile' => '09171234567'], ['mobile' => '+63 917 123 4567']],
]);

it('includes archived members', function () {
    $chapter = Chapter::factory()->create();
    Member::factory()->for($chapter)->create(['first_name' => 'Jose', 'last_name' => 'Rizal'])->delete();

    $this->actingAs(staff())
        ->post(route('members.store'), newMemberPayload($chapter))
        ->assertSessionHasErrors('confirmed_not_duplicate');
});

it('does not check when editing a member', function () {
    $member = Member::factory()->create(['first_name' => 'Jose', 'last_name' => 'Rizal']);
    Member::factory()->create(['first_name' => 'Jose', 'last_name' => 'Rizal']);

    $this->actingAs(staff())
        ->put(route('members.update', $member), [
            ...$member->only(['chapter_id', 'first_name', 'last_name']),
            'status' => $member->status->value,
        ])
        ->assertSessionHasNoErrors();
});

describe('lookup', function () {
    it('returns possible matches across clubs with only identifying details', function () {
        $otherClub = Chapter::factory()->create(['name' => 'Bulan Eagles']);
        $match = Member::factory()->for($otherClub)->create(['first_name' => 'Jose', 'last_name' => 'Rizal', 'birthdate' => '1990-06-19', 'mobile' => '09171234567']);
        $officer = clubOfficer(User::ROLE_SECRETARY, Chapter::factory()->create());

        $this->actingAs($officer)
            ->getJson(route('members.duplicates', ['first_name' => 'Jose', 'last_name' => 'Rizal', 'birthdate' => '1990-06-19', 'mobile' => '639171234567']))
            ->assertOk()
            ->assertExactJson(['data' => [[
                'id' => $match->id,
                'member_no' => $match->member_no,
                'full_name' => $match->full_name,
                'chapter' => 'Bulan Eagles',
                'status' => 'active',
                'archived' => false,
                'reasons' => ['Same name and birthdate', 'Same mobile number'],
            ]]]);
    });

    it('returns nothing until a full name, email, or mobile is given', function () {
        Member::factory()->create(['first_name' => 'Jose', 'last_name' => 'Rizal']);

        $this->actingAs(staff())
            ->getJson(route('members.duplicates', ['first_name' => 'Jose']))
            ->assertExactJson(['data' => []]);
    });

    it('is limited to officers who can add members', function () {
        $this->actingAs(staff(User::ROLE_TREASURER))
            ->getJson(route('members.duplicates', ['first_name' => 'Jose', 'last_name' => 'Rizal']))
            ->assertForbidden();
    });
});
