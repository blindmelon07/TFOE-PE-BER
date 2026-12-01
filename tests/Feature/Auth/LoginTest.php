<?php

use App\Http\Requests\Auth\LoginRequest;
use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

it('signs staff in and sends them to the dashboard', function () {
    $user = staff(User::ROLE_TREASURER);

    $response = $this->post(route('login.store'), ['login' => $user->email, 'password' => 'password']);

    $response->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->last_login_at)->not->toBeNull();
});

it('sends members to the member portal after signing in', function () {
    $member = portalMember();

    $response = $this->post(route('login.store'), ['login' => $member->user->email, 'password' => 'password']);

    $response->assertRedirect(route('portal.dashboard'));
});

it('rejects wrong credentials and records the failed attempt', function () {
    $user = staff();

    $response = $this->from(route('login'))->post(route('login.store'), ['login' => $user->email, 'password' => 'wrong']);

    $response->assertRedirect(route('login'))->assertSessionHasErrors(['login' => __('auth.failed')]);
    $this->assertGuest();
    expect(AuditLog::query()->where('event', 'login_failed')->exists())->toBeTrue();
});

it('refuses to sign in a deactivated account', function () {
    $user = User::factory()->inactive()->role(User::ROLE_SECRETARY)->create();

    $this->post(route('login.store'), ['login' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors(['login' => 'Your account has been deactivated. Please contact an administrator.']);

    $this->assertGuest();
});

it('locks the email out after too many failed attempts', function () {
    $user = staff();

    for ($i = 0; $i < LoginRequest::MAX_ATTEMPTS; $i++) {
        $this->post(route('login.store'), ['login' => $user->email, 'password' => 'wrong']);
    }

    $this->post(route('login.store'), ['login' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('login');

    $this->assertGuest();
    expect(AuditLog::query()->where('event', 'login_lockout')->exists())->toBeTrue();
});

it('signs out a user whose account was deactivated mid-session', function () {
    $user = staff();
    $this->actingAs($user);
    $user->update(['is_active' => false]);

    $this->get(route('dashboard'))->assertRedirect(route('login'));

    $this->assertGuest();
});

it('records sign-in and sign-out in the audit trail', function () {
    $user = staff();

    $this->post(route('login.store'), ['login' => $user->email, 'password' => 'password']);
    $this->post(route('logout'));

    expect(AuditLog::query()->where('user_id', $user->id)->pluck('event')->all())->toContain('login', 'logout');
});

it('emails a reset link without revealing whether the email exists', function () {
    Notification::fake();
    $user = staff();

    $this->post(route('password.email'), ['email' => $user->email])->assertSessionHasNoErrors();
    $this->post(route('password.email'), ['email' => 'nobody@example.com'])->assertSessionHasNoErrors();

    Notification::assertSentTo($user, ResetPasswordNotification::class);
});

it('sets a new password with a valid reset token', function () {
    $user = staff();
    $token = Password::createToken($user);

    $this->post(route('password.store'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'new-secret-password',
        'password_confirmation' => 'new-secret-password',
    ])->assertRedirect(route('login'));

    $this->post(route('login.store'), ['login' => $user->email, 'password' => 'new-secret-password'])
        ->assertRedirect(route('dashboard'));
});

it('signs a member in with their username, ignoring case', function () {
    $member = portalMember();
    $member->user->update(['username' => 'marioabaluado']);

    $this->post(route('login.store'), ['login' => ' MarioAbaluado ', 'password' => 'password'])
        ->assertRedirect(route('portal.dashboard'));

    $this->assertAuthenticatedAs($member->user);
});
