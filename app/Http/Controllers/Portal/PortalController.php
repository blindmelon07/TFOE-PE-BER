<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Member;
use Illuminate\Http\Request;

abstract class PortalController extends Controller
{
    /**
     * The member record of the signed-in user (guaranteed by the `member` middleware).
     */
    protected function member(Request $request): Member
    {
        /** @var Member $member */
        $member = $request->user()?->member;

        return $member;
    }
}
