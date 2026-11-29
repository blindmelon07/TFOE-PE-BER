<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\OfficerTermRequest;
use App\Models\Member;
use App\Models\OfficerTerm;
use Illuminate\Http\RedirectResponse;

class OfficerTermController extends Controller
{
    public function store(OfficerTermRequest $request, Member $member): RedirectResponse
    {
        $member->officerTerms()->create($request->validated());

        $this->toast('Officer term added.');

        return back();
    }

    public function update(OfficerTermRequest $request, OfficerTerm $officerTerm): RedirectResponse
    {
        $officerTerm->update($request->validated());

        $this->toast('Officer term updated.');

        return back();
    }

    public function destroy(OfficerTerm $officerTerm): RedirectResponse
    {
        $this->authorize('officers.manage');

        $officerTerm->delete();

        $this->toast('Officer term removed.');

        return back();
    }
}
