<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Events\Dispatcher;

/**
 * Writes authentication activity to the audit trail.
 */
class AuthEventSubscriber
{
    public function __construct(private AuditLogger $audit) {}

    public function handleLogin(Login $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        $event->user->forceFill(['last_login_at' => now()])->saveQuietly();

        $this->audit->log('login', $event->user, "{$event->user->loginName()} signed in", userId: $event->user->id);
    }

    public function handleLogout(Logout $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        $this->audit->log('logout', $event->user, "{$event->user->loginName()} signed out", userId: $event->user->id);
    }

    public function handleFailed(Failed $event): void
    {
        $email = (string) ($event->credentials['email'] ?? $event->credentials['username'] ?? 'unknown');

        $this->audit->log('login_failed', $event->user instanceof User ? $event->user : null, "Failed sign-in attempt for {$email}");
    }

    public function handleLockout(Lockout $event): void
    {
        $email = (string) $event->request->input('login', 'unknown');

        $this->audit->log('login_lockout', null, "Too many sign-in attempts for {$email}");
    }

    public function handlePasswordReset(PasswordReset $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        $this->audit->log('password_reset', $event->user, "{$event->user->loginName()} reset their password", userId: $event->user->id);
    }

    /**
     * @return array<class-string, string>
     */
    public function subscribe(Dispatcher $events): array
    {
        return [
            Login::class => 'handleLogin',
            Logout::class => 'handleLogout',
            Failed::class => 'handleFailed',
            Lockout::class => 'handleLockout',
            PasswordReset::class => 'handlePasswordReset',
        ];
    }
}
