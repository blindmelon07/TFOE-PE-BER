<?php

use App\Enums\MemberStatus;
use App\Enums\RegistrationStatus;
use App\Mail\RegistrationDecidedMail;
use App\Models\AuditLog;
use App\Models\Chapter;
use App\Models\Member;
use App\Models\MemberRegistration;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    Mail::fake();
    $this->club = Chapter::factory()->create();
    $this->secretary = clubOfficer(User::ROLE_SECRETARY, $this->club);
    $this->details = [
        'chapter_id' => $this->club->id,
        'first_name' => 'Mario',
        'last_name' => 'Abaluado',
        'birthdate' => '1985-04-12',
        'mobile' => '0917 123 4567',
        'email' => 'Mario@Example.com',
        'password' => 'my-own-password',
        'password_confirmation' => 'my-own-password',
        'consent' => '1',
    ];
});

describe('registering', function () {
    it('files a pending request without creating an account', function () {
        $this->post(route('register.store'), $this->details)->assertRedirect(route('register.submitted'));

        $registration = MemberRegistration::query()->sole();
        expect($registration)
            ->status->toBe(RegistrationStatus::Pending)
            ->email->toBe('mario@example.com')
            ->and(Hash::check('my-own-password', $registration->password))->toBeTrue()
            ->and(User::query()->where('email', 'mario@example.com')->exists())->toBeFalse();
        expect(AuditLog::query()->where('auditable_type', $registration->getMorphClass())->sole()->new_values['password'])->toBe('********');
    });

    it('preselects the club from the poster link', function () {
        $this->get(route('register', ['club' => $this->club->code]))
            ->assertInertia(fn (AssertableInertia $page) => $page->component('auth/register')->where('selectedChapterId', $this->club->id));
    });

    it('does not reveal that a person or email is already on file', function () {
        portalMember(['chapter_id' => $this->club->id, 'first_name' => 'Mario', 'last_name' => 'Abaluado', 'email' => 'mario@example.com']);

        $this->post(route('register.store'), $this->details)
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('register.submitted'));
    });

    it('rejects invalid details', function (string $field, mixed $value) {
        $this->post(route('register.store'), [...$this->details, $field => $value])->assertSessionHasErrors($field);

        expect(MemberRegistration::query()->count())->toBe(0);
    })->with([
        'no name' => ['first_name', ''],
        'future birthdate' => ['birthdate', '2999-01-01'],
        'bad mobile' => ['mobile', '12345'],
        'bad email' => ['email', 'mario'],
        'no consent' => ['consent', '0'],
        'password mismatch' => ['password', 'something-else'],
    ]);

    it('refuses an inactive club', function () {
        $this->club->update(['is_active' => false]);

        $this->post(route('register.store'), $this->details)->assertSessionHasErrors('chapter_id');
    });
});

describe('reviewing', function () {
    it('shows possible matches without exposing the password hash', function () {
        $member = Member::factory()->create(['chapter_id' => $this->club->id, 'first_name' => 'Mario', 'last_name' => 'Abaluado', 'birthdate' => null]);
        $registration = MemberRegistration::factory()->create(['chapter_id' => $this->club->id, 'first_name' => 'mario', 'last_name' => 'ABALUADO']);

        $this->actingAs($this->secretary)->get(route('registrations.show', $registration))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('registrations/show')
                ->missing('registration.password')
                ->has('matches', 1)
                ->where('matches.0.id', $member->id)
                ->where('matches.0.can_link', true));
    });

    it('links the account to the chosen member and fills only the missing details', function () {
        $member = Member::factory()->create(['chapter_id' => $this->club->id, 'mobile' => '09990000000', 'email' => null, 'birthdate' => null]);
        $registration = MemberRegistration::factory()->create(['chapter_id' => $this->club->id, 'email' => 'mario@example.com']);

        $this->actingAs($this->secretary)
            ->post(route('registrations.approve', $registration), ['add_as_applicant' => '0', 'member_id' => $member->id])
            ->assertSessionHasNoErrors();

        $member->refresh();
        expect($member)->mobile->toBe('09990000000')->email->toBe('mario@example.com')
            ->and($member->birthdate->toDateString())->toBe($registration->birthdate->toDateString())
            ->and($member->user->must_change_password)->toBeFalse()
            ->and($member->user->hasRole(User::ROLE_MEMBER))->toBeTrue()
            ->and($registration->fresh())->status->toBe(RegistrationStatus::Approved)->password->toBeNull()->member_id->toBe($member->id);
        Mail::assertQueued(RegistrationDecidedMail::class, fn (RegistrationDecidedMail $mail) => $mail->hasTo('mario@example.com')
            && str_contains($mail->render(), 'Your account is ready'));

        $this->post(route('logout'));
        $this->post(route('login.store'), ['login' => 'mario@example.com', 'password' => 'my-own-password'])
            ->assertRedirect(route('portal.dashboard'));
    });

    it('gives a member without an email a username', function () {
        $member = Member::factory()->create(['chapter_id' => $this->club->id, 'first_name' => 'Mario', 'last_name' => 'Abaluado', 'email' => null]);
        $registration = MemberRegistration::factory()->create(['chapter_id' => $this->club->id, 'email' => null]);

        $this->actingAs($this->secretary)
            ->post(route('registrations.approve', $registration), ['add_as_applicant' => '0', 'member_id' => $member->id])
            ->assertSessionHasNoErrors();

        expect($member->fresh()->user)->username->toBe('marioabaluado')->email->toBeNull();
        Mail::assertNothingQueued();
    });

    it('adds a person who is not on the list as an applicant', function () {
        $registration = MemberRegistration::factory()->create(['chapter_id' => $this->club->id]);

        $this->actingAs($this->secretary)
            ->post(route('registrations.approve', $registration), ['add_as_applicant' => '1', 'member_id' => ''])
            ->assertSessionHasNoErrors();

        expect($registration->fresh()->member)
            ->status->toBe(MemberStatus::Applicant)
            ->chapter_id->toBe($this->club->id)
            ->user_id->not->toBeNull();
    });

    it('refuses a missing choice, another club\'s member, or a member who has an account', function () {
        $registration = MemberRegistration::factory()->create(['chapter_id' => $this->club->id]);
        $approve = fn (mixed $memberId) => $this->actingAs($this->secretary)
            ->post(route('registrations.approve', $registration), ['add_as_applicant' => '0', 'member_id' => $memberId]);

        $approve('')->assertSessionHasErrors('member_id');
        $approve(Member::factory()->create()->id)->assertSessionHasErrors('member_id');
        $approve(portalMember(['chapter_id' => $this->club->id])->id)->assertSessionHasErrors('username');

        expect($registration->fresh()->status)->toBe(RegistrationStatus::Pending);
    });

    it('changes nothing when another account uses the email', function () {
        User::factory()->create(['email' => 'taken@example.com']);
        $registration = MemberRegistration::factory()->create(['chapter_id' => $this->club->id, 'email' => 'taken@example.com']);

        $this->actingAs($this->secretary)
            ->post(route('registrations.approve', $registration), ['add_as_applicant' => '1'])
            ->assertSessionHasErrors('email');

        expect(Member::query()->count())->toBe(0)
            ->and($registration->fresh()->status)->toBe(RegistrationStatus::Pending);
    });

    it('rejects with a reason, and a decided registration cannot be approved', function () {
        $registration = MemberRegistration::factory()->create(['chapter_id' => $this->club->id]);

        $this->actingAs($this->secretary)
            ->post(route('registrations.reject', $registration), ['reason' => 'Not a member of our club'])
            ->assertSessionHasNoErrors();
        $this->post(route('registrations.approve', $registration), ['add_as_applicant' => '1'])->assertSessionHasErrors('status');

        expect($registration->fresh())->status->toBe(RegistrationStatus::Rejected)->password->toBeNull();
        Mail::assertQueued(RegistrationDecidedMail::class, fn (RegistrationDecidedMail $mail) => str_contains($mail->render(), 'Not a member of our club'));
    });
});

describe('access', function () {
    it('hides registrations from other clubs', function () {
        $registration = MemberRegistration::factory()->create();

        $this->actingAs($this->secretary)->get(route('registrations.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('registrations.data', 0)->where('pending_registrations', 0));
        $this->get(route('registrations.show', $registration))->assertNotFound();
        $this->post(route('registrations.approve', $registration), ['add_as_applicant' => '1'])->assertNotFound();
        $this->post(route('registrations.reject', $registration), ['reason' => 'No'])->assertNotFound();
    });

    it('is closed to officers who do not manage members', function (string $role) {
        $this->actingAs(clubOfficer($role, $this->club))->get(route('registrations.index'))->assertForbidden();
    })->with([User::ROLE_PRESIDENT, User::ROLE_TREASURER]);

    it('downloads posters only for clubs the officer manages', function () {
        $this->actingAs($this->secretary)->get(route('registrations.poster', ['chapter_id' => $this->club->id]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->get(route('registrations.poster', ['chapter_id' => Chapter::factory()->create()->id]))->assertNotFound();
    });
});
