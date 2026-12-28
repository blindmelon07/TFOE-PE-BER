<?php

namespace App\Http\Controllers\Auth;

use App\Enums\RegistrationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Chapter;
use App\Models\MemberRegistration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public registration. It only files a request: the account is created once the club secretary approves it.
 */
class RegisterController extends Controller
{
    public function create(Request $request): Response
    {
        $chapters = Chapter::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'code']);

        return Inertia::render('auth/register', [
            'chapters' => $chapters->map->only(['id', 'name'])->values(),
            'selectedChapterId' => $chapters->firstWhere('code', $request->string('club')->toString())?->id,
            'passwordHint' => app()->isProduction()
                ? 'At least 12 characters with a capital letter, a small letter, a number and a symbol.'
                : 'At least 8 characters.',
        ]);
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        MemberRegistration::query()->create([
            ...$request->safe()->except('consent'),
            'status' => RegistrationStatus::Pending,
        ]);

        return to_route('register.submitted');
    }

    public function submitted(): Response
    {
        return Inertia::render('auth/register-submitted');
    }
}
