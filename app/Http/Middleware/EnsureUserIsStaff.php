<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restricts the officer back office to staff roles. Members are sent to the portal.
 */
class EnsureUserIsStaff
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->isStaff()) {
            if ($user?->member !== null && ! $request->expectsJson()) {
                return redirect()->route('portal.dashboard');
            }

            abort(403);
        }

        return $next($request);
    }
}
