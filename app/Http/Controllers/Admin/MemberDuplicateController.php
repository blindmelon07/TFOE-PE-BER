<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DuplicateMemberFinder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * JSON lookup used by the new-member form to warn about people who may already be on record.
 */
class MemberDuplicateController extends Controller
{
    public function __invoke(Request $request, DuplicateMemberFinder $duplicates): JsonResponse
    {
        $identity = $request->validate([
            'first_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'birthdate' => ['nullable', 'date'],
            'email' => ['nullable', 'string', 'max:255'],
            'mobile' => ['nullable', 'string', 'max:30'],
        ]);

        return response()->json(['data' => $duplicates->find($identity)]);
    }
}
