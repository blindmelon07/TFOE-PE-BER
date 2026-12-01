<?php

namespace App\Http\Controllers\Admin;

use App\Enums\JurisdictionLevel;
use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Models\Chapter;
use App\Models\District;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('users.manage');

        $users = User::query()
            ->with(['roles:id,name', 'member:id,user_id,member_no', 'district:id,name', 'chapter:id,name'])
            ->when($request->string('search')->toString(), fn ($query, string $term) => $query->where(fn ($query) => $query
                ->where('name', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")
                ->orWhere('username', 'like', "%{$term}%")))
            ->when($request->string('role')->toString(), fn ($query, string $role) => $query->role($role))
            ->when($request->string('level')->toString(), fn ($query, string $level) => $query->where('level', $level))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'is_active' => $user->is_active,
                'last_login_at' => $user->last_login_at?->toIso8601String(),
                'role' => $user->getRoleNames()->first(),
                'member_no' => $user->member?->member_no,
                'level' => $user->level?->value,
                'district_id' => $user->district_id,
                'chapter_id' => $user->chapter_id,
                'jurisdiction' => $user->jurisdictionLabel(),
            ]);

        return Inertia::render('settings/users', [
            'users' => $users,
            'filters' => $request->only(['search', 'role', 'level']),
            'roles' => [...User::STAFF_ROLES, User::ROLE_MEMBER],
            'levels' => JurisdictionLevel::options(),
            'districts' => District::query()->orderBy('name')->get(['id', 'name']),
            'chapters' => Chapter::query()->orderBy('name')->get(['id', 'name', 'district_id']),
        ]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $user = User::create([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'password' => Str::password(32),
            'is_active' => $request->boolean('is_active', true),
            ...$request->jurisdiction(),
        ]);

        $user->syncRoles([$request->validated('role')]);

        Password::sendResetLink(['email' => $user->email]);

        $this->toast("User created. A set-password link was sent to {$user->email}.");

        return back();
    }

    public function update(UserRequest $request, User $user, AuditLogger $audit): RedirectResponse
    {
        $isSelf = $request->user()?->is($user);
        $role = $request->validated('role');

        if ($isSelf && ($role !== User::ROLE_ADMIN || ! $request->boolean('is_active')) && $user->hasRole(User::ROLE_ADMIN)) {
            $this->toast('You cannot remove your own admin access or deactivate yourself.', 'error');

            return back();
        }

        $previousRole = $user->getRoleNames()->first();
        $previousJurisdiction = $user->jurisdictionLabel();

        $user->update([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'is_active' => $request->boolean('is_active'),
            ...$request->jurisdiction(),
        ]);

        if ($previousRole !== $role) {
            $user->syncRoles([$role]);
            $audit->log('role_changed', $user, "{$user->email} role changed from ".($previousRole ?? 'none')." to {$role}", ['role' => $previousRole], ['role' => $role]);
        }

        $user->unsetRelation('district')->unsetRelation('chapter')->unsetRelation('roles');
        $jurisdiction = $user->jurisdictionLabel();

        if ($previousJurisdiction !== $jurisdiction) {
            $audit->log(
                'jurisdiction_changed',
                $user,
                "{$user->email} assignment changed from ".($previousJurisdiction ?? 'none').' to '.($jurisdiction ?? 'none'),
                ['jurisdiction' => $previousJurisdiction],
                ['jurisdiction' => $jurisdiction],
            );
        }

        $this->toast('User updated.');

        return back();
    }

    public function sendResetLink(User $user): RedirectResponse
    {
        $this->authorize('users.manage');

        if (blank($user->email)) {
            $this->toast("{$user->name} has no email. Reset their password from their member page instead.", 'error');

            return back();
        }

        Password::sendResetLink(['email' => $user->email]);

        $this->toast("Password reset link sent to {$user->email}.");

        return back();
    }
}
