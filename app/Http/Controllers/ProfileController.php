<?php

namespace App\Http\Controllers;

use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Account settings (name, password) for any signed-in user.
 */
class ProfileController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('settings/profile');
    }

    public function update(Request $request): RedirectResponse
    {
        $request->user()?->update($request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]));

        $this->toast('Profile updated.');

        return back();
    }

    public function password(Request $request, AuditLogger $audit): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $request->user()?->update(['password' => $validated['password']]);

        $audit->log('password_changed', $request->user(), 'Password changed');

        $this->toast('Password updated.');

        return back();
    }
}
