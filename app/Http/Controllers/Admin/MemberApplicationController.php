<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ApplicationType;
use App\Enums\CompanyType;
use App\Enums\EmploymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\MemberApplicationRequest;
use App\Models\Member;
use App\Models\MemberApplication;
use App\Services\AuditLogger;
use App\Services\Documents\ApplicationFormPdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The member's Eagles Membership Application Form (TFOE(PE) Form No. 1): its details and the printed form.
 */
class MemberApplicationController extends Controller
{
    public function edit(Member $member): Response
    {
        $application = $member->application ?? new MemberApplication;

        return Inertia::render('members/application', [
            'member' => $member->only(['id', 'member_no', 'full_name', 'address', 'email']),
            'application' => $application->makeVisible(MemberApplication::GOVERNMENT_IDS)->toArray(),
            'applicationTypes' => ApplicationType::options(),
            'employmentStatuses' => EmploymentStatus::options(),
            'companyTypes' => CompanyType::options(),
        ]);
    }

    public function update(MemberApplicationRequest $request, Member $member): RedirectResponse
    {
        $member->application()->updateOrCreate([], $request->validated());

        $this->toast('Application details saved.');

        return to_route('members.show', $member);
    }

    /**
     * Government ID numbers print only for officers who manage members.
     */
    public function download(Request $request, Member $member, ApplicationFormPdf $pdf, AuditLogger $audit): HttpResponse
    {
        $audit->log('application_form_downloaded', $member, "Membership application form of {$member->member_no} downloaded");

        return $pdf->make([$member], $request->user()?->can('members.manage') ?? false)
            ->download("application-form-{$member->member_no}.pdf");
    }
}
