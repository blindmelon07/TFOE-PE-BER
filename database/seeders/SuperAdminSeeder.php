<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Creates the system administrator for a live site from the SUPERADMIN_* environment values.
 *
 * Safe to run more than once: an existing account with the same email keeps its password and is only made sure to be
 * an active, verified Admin. When no password is configured, a strong one is generated and printed once.
 *
 * Run with: php artisan db:seed --class=SuperAdminSeeder --force
 */
class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        /** @var array{name: string|null, email: string|null, password: string|null} $config */
        $config = config('auth.superadmin');

        $validator = Validator::make($config, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['nullable', 'string', 'min:12'],
        ], [
            'email.required' => 'Set SUPERADMIN_EMAIL in .env before running this seeder.',
            'password.min' => 'SUPERADMIN_PASSWORD must be at least 12 characters, or leave it empty to generate one.',
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException(implode(' ', $validator->errors()->all()));
        }

        $this->call(RolesAndPermissionsSeeder::class);

        $email = Str::lower($config['email']);
        $user = User::query()->where('email', $email)->first();

        if ($user instanceof User) {
            $user->forceFill(['is_active' => true, 'email_verified_at' => $user->email_verified_at ?? now()])->save();
            $user->assignRole(User::ROLE_ADMIN);

            $this->command?->info("{$email} already exists. Made sure it is an active Admin; its password was not changed.");

            return;
        }

        $password = filled($config['password']) ? $config['password'] : Str::password(20);

        $user = User::query()->create([
            'name' => $config['name'],
            'email' => $email,
            'password' => $password,
            'is_active' => true,
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();
        $user->assignRole(User::ROLE_ADMIN);

        $this->command?->info("Super administrator {$email} created.");

        if (blank($config['password'])) {
            $this->command?->warn("Generated password (shown only once, change it after signing in): {$password}");
        }
    }
}
