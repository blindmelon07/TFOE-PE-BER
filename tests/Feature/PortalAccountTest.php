<?php

use App\Enums\MemberStatus;
use App\Models\Chapter;
use App\Models\Member;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->club = Chapter::factory()->create();
    $this->secretary = clubOfficer(User::ROLE_SECRETARY, $this->club);
});

describe('creating an account', function () {
    it('gives the member a suggested username and the starting password, to be changed on first sign-in', function () {
        $member = Member::factory()->create(['chapter_id' => $this->club->id, 'first_name' => 'Mario Jose', 'last_name' => 'Dela Peña', 'email' => null]);

        $this->actingAs($this->secretary)->post(route('members.portal-account.store', $member))->assertSessionHasNoErrors();

        $user = $member->fresh()->user;
        expect($user)
            ->username->toBe('mariodelapena')
            ->email->toBeNull()
            ->must_change_password->toBeTrue()
            ->and(Hash::check('mdelapena', $user->password))->toBeTrue()
            ->and($user->hasRole(User::ROLE_MEMBER))->toBeTrue();
    });

    it('adds a number when the suggested username is taken', function () {
        User::factory()->create(['username' => 'mariosantos']);
        $member = Member::factory()->create(['chapter_id' => $this->club->id, 'first_name' => 'Mario', 'last_name' => 'Santos']);

        $this->actingAs($this->secretary)->post(route('members.portal-account.store', $member));

        expect($member->fresh()->user->username)->toBe('mariosantos2');
    });

    it('uses the username the secretary typed, in lowercase', function () {
        $member = Member::factory()->create(['chapter_id' => $this->club->id]);

        $this->actingAs($this->secretary)->post(route('members.portal-account.store', $member), ['username' => 'Kuya.Mario']);

        expect($member->fresh()->user->username)->toBe('kuya.mario');
    });

    it('rejects a taken or badly formed username', function (string $username) {
        User::factory()->create(['username' => 'taken']);
        $member = Member::factory()->create(['chapter_id' => $this->club->id]);

        $this->actingAs($this->secretary)->post(route('members.portal-account.store', $member), ['username' => $username])
            ->assertSessionHasErrors('username');

        expect($member->fresh()->user_id)->toBeNull();
    })->with(['taken' => 'taken', 'spaces' => 'mario abaluado', 'too short' => 'ab']);

    it('refuses a second account or an account for an expelled member', function () {
        $hasAccount = portalMember(['chapter_id' => $this->club->id]);
        $expelled = Member::factory()->create(['chapter_id' => $this->club->id, 'status' => MemberStatus::Expelled]);

        $this->actingAs($this->secretary)->post(route('members.portal-account.store', $hasAccount))->assertSessionHasErrors('username');
        $this->actingAs($this->secretary)->post(route('members.portal-account.store', $expelled))->assertSessionHasErrors('username');

        expect($expelled->fresh()->user_id)->toBeNull();
    });

    it('cannot create accounts for another club\'s members', function () {
        $otherMember = Member::factory()->create();

        $this->actingAs($this->secretary)->post(route('members.portal-account.store', $otherMember))->assertNotFound();

        expect($otherMember->fresh()->user_id)->toBeNull();
    });
});

describe('club accounts page', function () {
    it('creates accounts for every member without one, skipping expelled members', function () {
        Member::factory()->count(2)->create(['chapter_id' => $this->club->id]);
        Member::factory()->create(['chapter_id' => $this->club->id, 'status' => MemberStatus::Deceased]);
        $existing = portalMember(['chapter_id' => $this->club->id]);
        $otherClubMember = Member::factory()->create();

        $this->actingAs($this->secretary)
            ->post(route('portal-accounts.store', ['chapter_id' => $this->club->id]))
            ->assertRedirect(route('portal-accounts.index', ['chapter_id' => $this->club->id]));

        expect(Member::query()->where('chapter_id', $this->club->id)->whereNotNull('user_id')->count())->toBe(3)
            ->and($existing->fresh()->user_id)->toBe($existing->user_id)
            ->and($otherClubMember->fresh()->user_id)->toBeNull();
    });

    it('does not let a secretary create accounts in another club', function () {
        $otherClub = Chapter::factory()->create();
        Member::factory()->create(['chapter_id' => $otherClub->id]);

        $this->actingAs($this->secretary)->post(route('portal-accounts.store', ['chapter_id' => $otherClub->id]))->assertNotFound();

        expect(User::query()->whereNotNull('username')->exists())->toBeFalse();
    });

    it('shows the starting password only until the member changes it', function () {
        $waiting = Member::factory()->create(['chapter_id' => $this->club->id, 'first_name' => 'Ana', 'last_name' => 'Reyes']);
        $changed = Member::factory()->create(['chapter_id' => $this->club->id, 'first_name' => 'Ben', 'last_name' => 'Cruz']);
        $this->actingAs($this->secretary)->post(route('portal-accounts.store', ['chapter_id' => $this->club->id]));
        $changed->fresh()->user->forceFill(['must_change_password' => false])->save();

        $this->actingAs($this->secretary)
            ->get(route('portal-accounts.index'))
            ->assertInertia(fn ($page) => $page
                ->component('portal-accounts/index')
                ->where('chapter.id', $this->club->id)
                ->where('members.0.full_name', $changed->fresh()->full_name)
                ->where('members.0.account.starting_password', null)
                ->where('members.1.account.username', 'anareyes')
                ->where('members.1.account.starting_password', 'areyes'));
    });
});

describe('resetting a password', function () {
    it('puts the starting password back and requires a new one', function () {
        $member = Member::factory()->create(['chapter_id' => $this->club->id, 'first_name' => 'Ana', 'last_name' => 'Reyes']);
        $this->actingAs($this->secretary)->post(route('members.portal-account.store', $member));
        $user = $member->fresh()->user;
        $user->forceFill(['password' => 'her-own-password', 'must_change_password' => false])->save();

        $this->actingAs($this->secretary)->post(route('members.portal-account.reset-password', $member))->assertSessionHasNoErrors();

        $user->refresh();
        expect(Hash::check('areyes', $user->password))->toBeTrue()
            ->and($user->must_change_password)->toBeTrue();
    });

    it('refuses to reset an officer\'s password', function () {
        $officer = clubOfficer(User::ROLE_TREASURER, $this->club);
        $member = Member::factory()->create(['chapter_id' => $this->club->id, 'user_id' => $officer->id]);
        $originalPassword = $officer->password;

        $this->actingAs($this->secretary)->post(route('members.portal-account.reset-password', $member))->assertSessionHasErrors('username');

        expect($officer->fresh()->password)->toBe($originalPassword);
    });
});

describe('first sign-in', function () {
    beforeEach(function () {
        $this->member = Member::factory()->create(['chapter_id' => $this->club->id, 'first_name' => 'Ana', 'last_name' => 'Reyes']);
        $this->actingAs($this->secretary)->post(route('members.portal-account.store', $this->member));
        $this->user = $this->member->fresh()->user;
        auth()->logout();
    });

    it('sends the member to choose a new password before anything else', function () {
        $this->post(route('login.store'), ['login' => 'anareyes', 'password' => 'areyes']);

        $this->get(route('portal.dashboard'))->assertRedirect(route('password.change'));
        $this->get(route('password.change'))->assertOk();
    });

    it('rejects keeping the starting password', function () {
        $this->actingAs($this->user)
            ->put(route('password.change.update'), ['password' => 'areyes', 'password_confirmation' => 'areyes'])
            ->assertSessionHasErrors('password');

        expect($this->user->fresh()->must_change_password)->toBeTrue();
    });

    it('lets the member in once they choose their own password', function () {
        $this->actingAs($this->user)
            ->put(route('password.change.update'), ['password' => 'my-own-secret-1', 'password_confirmation' => 'my-own-secret-1'])
            ->assertRedirect(route('portal.dashboard'));

        $this->user->refresh();
        expect($this->user->must_change_password)->toBeFalse()
            ->and(Hash::check('my-own-secret-1', $this->user->password))->toBeTrue();
        $this->get(route('portal.dashboard'))->assertOk();
    });
});

it('adds the email to a username account when the secretary sends an email invite', function () {
    Notification::fake();
    $member = Member::factory()->create(['chapter_id' => $this->club->id, 'email' => null]);
    $this->actingAs($this->secretary)->post(route('members.portal-account.store', $member));
    $member->update(['email' => 'ana@example.com']);

    $this->actingAs($this->secretary)->post(route('members.account.store', $member))->assertSessionHasNoErrors();

    expect($member->fresh()->user->email)->toBe('ana@example.com');
});
