<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restricts the member portal to users linked to a member record.
 */
class EnsureUserIsMember
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->member === null) {
            if ($user?->isStaff()) {
                return redirect()->route('dashboard');
            }

            abort(403, 'Your account is not linked to a member record.');
        }

        return $next($request);
    }
}
