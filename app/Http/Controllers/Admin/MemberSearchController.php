<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BillingStatus;
use App\Http\Controllers\Controller;
use App\Models\Member;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * JSON lookup used by the member picker (record payment, issue document, statement of account).
 */
class MemberSearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $members = Member::query()
            ->search($request->string('q')->trim()->toString())
            ->when($request->integer('id'), fn ($query, int $id) => $query->whereKey($id))
            ->with(['chapter:id,name'])
            ->withSum(['billings as outstanding_balance' => fn ($query) => $query->whereIn('status', BillingStatus::outstanding())], 'amount')
            ->withSum(['billings as outstanding_paid' => fn ($query) => $query->whereIn('status', BillingStatus::outstanding())], 'amount_paid')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->limit(15)
            ->get()
            ->map(fn (Member $member): array => [
                'id' => $member->id,
                'member_no' => $member->member_no,
                'full_name' => $member->full_name,
                'chapter' => $member->chapter->name,
                'status' => $member->status->value,
                'balance' => (int) $member->getAttribute('outstanding_balance') - (int) $member->getAttribute('outstanding_paid'),
            ]);

        return response()->json(['data' => $members]);
    }
}
