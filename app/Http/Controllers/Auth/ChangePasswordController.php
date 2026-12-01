<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The first-sign-in step for accounts created with a starting password: the user must choose their own password.
 */
class ChangePasswordController extends Controller
{
    public function edit(Request $request): Response|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->must_change_password) {
            return redirect($user->homeRoute());
        }

        return Inertia::render('auth/change-password', ['username' => $user->loginName()]);
    }

    public function update(Request $request, AuditLogger $audit): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'password' => [
                'required',
                'confirmed',
                Password::defaults(),
                function (string $attribute, mixed $value, Closure $fail) use ($user): void {
                    if (Hash::check((string) $value, $user->password)) {
                        $fail('Choose a password different from your starting password.');
                    }
                },
            ],
        ]);

        $user->forceFill(['password' => $validated['password'], 'must_change_password' => false])->save();

        $audit->log('password_changed', $user, 'Starting password replaced on first sign-in');

        $this->toast('Password saved. Welcome!');

        return redirect($user->homeRoute());
    }
}
