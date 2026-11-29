<?php

namespace App\Http\Controllers\Portal;

use App\Reports\StatementOfAccountReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends PortalController
{
    public function show(Request $request): Response
    {
        $member = $this->member($request)->load(['chapter:id,name', 'officerTerms.chapter:id,name']);

        return Inertia::render('portal/profile', [
            'member' => $member,
        ]);
    }

    /**
     * Members may update their own contact details only.
     */
    public function update(Request $request): RedirectResponse
    {
        $this->member($request)->update($request->validate([
            'mobile' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
        ]));

        $this->toast('Contact details updated.');

        return back();
    }

    public function statement(Request $request): Response
    {
        $report = new StatementOfAccountReport(['member_id' => $this->member($request)->id]);

        return Inertia::render('portal/statement', [
            'columns' => $report->columns(),
            'rows' => $report->rows()->values(),
            'summary' => $report->summary(),
        ]);
    }
}
