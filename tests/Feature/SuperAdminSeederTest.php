<?php

use App\Models\User;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Support\Facades\Hash;

it('creates an active, verified admin from the superadmin settings', function () {
    config(['auth.superadmin' => ['name' => 'Site Owner', 'email' => 'Owner@Example.com', 'password' => 'a-long-secret-pass']]);

    $this->seed(SuperAdminSeeder::class);

    $admin = User::query()->sole();
    expect($admin)
        ->name->toBe('Site Owner')
        ->email->toBe('owner@example.com')
        ->is_active->toBeTrue()
        ->email_verified_at->not->toBeNull()
        ->and($admin->isAdmin())->toBeTrue()
        ->and(Hash::check('a-long-secret-pass', $admin->password))->toBeTrue();
});

it('generates a password when none is configured', function () {
    config(['auth.superadmin' => ['name' => 'Site Owner', 'email' => 'owner@example.com', 'password' => null]]);

    $this->seed(SuperAdminSeeder::class);

    expect(User::query()->sole()->password)->not->toBeEmpty();
});

it('keeps the password of an existing account and makes it an active admin', function () {
    $existing = User::factory()->inactive()->create(['email' => 'owner@example.com', 'password' => 'original-password']);
    config(['auth.superadmin' => ['name' => 'Site Owner', 'email' => 'owner@example.com', 'password' => 'a-different-password']]);

    $this->seed(SuperAdminSeeder::class);

    $existing->refresh();
    expect(User::query()->count())->toBe(1)
        ->and($existing->is_active)->toBeTrue()
        ->and($existing->isAdmin())->toBeTrue()
        ->and(Hash::check('original-password', $existing->password))->toBeTrue();
});

it('refuses to run without an email or with a short password', function (array $settings, string $message) {
    config(['auth.superadmin' => ['name' => 'Site Owner', ...$settings]]);

    expect(fn () => $this->seed(SuperAdminSeeder::class))->toThrow(InvalidArgumentException::class, $message);
    expect(User::query()->count())->toBe(0);
})->with([
    'missing email' => [['email' => null, 'password' => null], 'SUPERADMIN_EMAIL'],
    'short password' => [['email' => 'owner@example.com', 'password' => 'short'], 'at least 12 characters'],
]);
