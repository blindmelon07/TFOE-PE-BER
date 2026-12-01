<?php

use App\Enums\FeeFrequency;
use App\Enums\MemberStatus;
use App\Enums\OfficerPosition;
use App\Models\Billing;
use App\Models\Chapter;
use App\Models\FeeType;
use App\Models\Member;
use App\Models\OfficerTerm;
use App\Models\User;
use App\Reports\IdRenewalFormsReport;
use App\Reports\MembershipFormsReport;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

it('lists officers first in position order, then members alphabetically', function () {
    $chapter = Chapter::factory()->create();
    $member = Member::factory()->create(['chapter_id' => $chapter->id, 'first_name' => 'Ana', 'last_name' => 'Abad', 'middle_name' => null, 'suffix' => null]);
    $secretary = Member::factory()->create(['chapter_id' => $chapter->id, 'last_name' => 'Cruz']);
    $president = Member::factory()->create(['chapter_id' => $chapter->id, 'last_name' => 'Zamora']);
    OfficerTerm::factory()->create(['chapter_id' => $chapter->id, 'member_id' => $secretary->id, 'position' => OfficerPosition::Secretary]);
    OfficerTerm::factory()->create(['chapter_id' => $chapter->id, 'member_id' => $secretary->id, 'position' => OfficerPosition::TribunalMember]);
    OfficerTerm::factory()->create(['chapter_id' => $chapter->id, 'member_id' => $president->id, 'position' => OfficerPosition::President]);

    $rows = (new MembershipFormsReport(['chapter_id' => $chapter->id]))->rows();

    expect($rows->pluck('no')->all())->toBe([1, 2, 3])
        ->and($rows->pluck('position')->all())->toBe(['President', 'Secretary/Tribunal/Grievance Member', 'Member'])
        ->and($rows->last()['name'])->toBe("Eagle {$member->full_name}");
});

it('marks members inducted in the report year as new and leaves out former members', function () {
    $chapter = Chapter::factory()->create();
    Member::factory()->create(['chapter_id' => $chapter->id, 'initiated_at' => '2026-03-01', 'last_name' => 'Bautista']);
    Member::factory()->create(['chapter_id' => $chapter->id, 'initiated_at' => '2019-06-01', 'last_name' => 'Aquino']);
    Member::factory()->create(['chapter_id' => $chapter->id, 'initiated_at' => '2027-01-15']);
    Member::factory()->withStatus(MemberStatus::Deceased)->create(['chapter_id' => $chapter->id]);
    Member::factory()->withStatus(MemberStatus::Applicant)->create(['chapter_id' => $chapter->id]);

    $rows = (new MembershipFormsReport(['chapter_id' => $chapter->id, 'year' => '2026']))->rows();

    expect($rows->pluck('old_new')->all())->toBe(['Old', 'New']);
});

it("marks remarks from the year's membership billings and ignores monthly dues", function () {
    $chapter = Chapter::factory()->create();
    $renewal = FeeType::factory()->create(['frequency' => FeeFrequency::Annual]);
    $monthly = FeeType::factory()->create(['frequency' => FeeFrequency::Monthly]);
    $paid = Member::factory()->create(['chapter_id' => $chapter->id, 'last_name' => 'Aguilar']);
    $unpaid = Member::factory()->create(['chapter_id' => $chapter->id, 'last_name' => 'Bello']);
    $noBilling = Member::factory()->create(['chapter_id' => $chapter->id, 'last_name' => 'Castro']);

    Billing::factory()->for($paid)->paid()->create(['fee_type_id' => $renewal->id, 'period_label' => '2026']);
    Billing::factory()->for($paid)->create(['fee_type_id' => $monthly->id, 'period_label' => '2026-05']);
    Billing::factory()->for($unpaid)->create(['fee_type_id' => $renewal->id, 'period_label' => '2026']);
    Billing::factory()->for($noBilling)->create(['fee_type_id' => $renewal->id, 'period_label' => '2025', 'due_date' => '2025-12-31']);

    $report = new MembershipFormsReport(['chapter_id' => $chapter->id, 'year' => '2026']);

    expect($report->rows()->pluck('remarks')->all())->toBe(['Paid', 'Unpaid', ''])
        ->and(collect($report->summary())->pluck('value', 'label')->only(['Paid', 'Unpaid'])->all())->toBe(['Paid' => 1, 'Unpaid' => 1]);
});

it('previews the forms once a club is chosen', function () {
    $chapter = Chapter::factory()->create();
    Member::factory()->count(2)->create(['chapter_id' => $chapter->id]);
    $secretary = clubOfficer(User::ROLE_SECRETARY, $chapter);

    $this->actingAs($secretary)
        ->get(route('reports.show', 'membership-forms'))
        ->assertInertia(fn (Assert $page) => $page->where('ready', false));

    $this->actingAs($secretary)
        ->get(route('reports.show', ['report' => 'membership-forms', 'chapter_id' => $chapter->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('ready', true)
            ->where('filters.year', (string) now()->year)
            ->has('rows.data', 2));
});

it('downloads the forms as a PDF and as an Excel workbook', function (string $format, string $contentType) {
    $chapter = Chapter::factory()->create();
    Member::factory()->create(['chapter_id' => $chapter->id]);

    $this->actingAs(clubOfficer(User::ROLE_SECRETARY, $chapter))
        ->get(route('reports.export', ['report' => 'membership-forms', 'format' => $format, 'chapter_id' => $chapter->id]))
        ->assertOk()
        ->assertHeader('content-type', $contentType);

    $this->assertDatabaseHas('audit_logs', ['event' => 'report_exported']);
})->with([
    'pdf' => ['pdf', 'application/pdf'],
    'xlsx' => ['xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
]);

it("does not let a club officer generate another club's forms", function () {
    $ownClub = Chapter::factory()->create();
    $otherClub = Chapter::factory()->create();
    Member::factory()->create(['chapter_id' => $otherClub->id]);

    $this->actingAs(clubOfficer(User::ROLE_SECRETARY, $ownClub))
        ->get(route('reports.export', ['report' => 'membership-forms', 'format' => 'pdf', 'chapter_id' => $otherClub->id]))
        ->assertNotFound();
});

it('saves the national I.D. number, other positions, and signature on a member', function () {
    Storage::fake('public');
    $member = Member::factory()->create();

    $this->actingAs(staff())->put(route('members.update', $member), [
        'first_name' => $member->first_name,
        'last_name' => $member->last_name,
        'status' => $member->status->value,
        'national_id_no' => '001234',
        'other_positions' => 'District Auditor',
        'signature' => UploadedFile::fake()->image('signature.png', 300, 120),
    ])->assertRedirect();

    $member->refresh();
    expect($member->national_id_no)->toBe('001234')
        ->and($member->other_positions)->toBe('District Auditor');
    Storage::disk('public')->assertExists($member->signature_path);
});

it('lists only members with a paid renewal on the I.D. renewal forms, numbered from one', function () {
    $chapter = Chapter::factory()->create();
    $renewal = FeeType::factory()->create(['frequency' => FeeFrequency::Annual]);
    $paid = Member::factory()->create(['chapter_id' => $chapter->id, 'last_name' => 'Zamora']);
    $unpaid = Member::factory()->create(['chapter_id' => $chapter->id, 'last_name' => 'Abad']);
    Member::factory()->create(['chapter_id' => $chapter->id, 'last_name' => 'Bello']);
    Billing::factory()->for($paid)->paid()->create(['fee_type_id' => $renewal->id, 'period_label' => '2026']);
    Billing::factory()->for($unpaid)->create(['fee_type_id' => $renewal->id, 'period_label' => '2026']);

    $rows = (new IdRenewalFormsReport(['chapter_id' => $chapter->id, 'year' => '2026']))->rows();

    expect($rows->pluck('name')->all())->toBe(["Eagle {$paid->full_name}"])
        ->and($rows->first()['no'])->toBe(1);
});

it('downloads the I.D. renewal forms as a PDF and as an Excel workbook', function (string $format, string $contentType) {
    $chapter = Chapter::factory()->create();

    $this->actingAs(clubOfficer(User::ROLE_SECRETARY, $chapter))
        ->get(route('reports.export', ['report' => 'id-renewal-forms', 'format' => $format, 'chapter_id' => $chapter->id]))
        ->assertOk()
        ->assertHeader('content-type', $contentType);
})->with([
    'pdf' => ['pdf', 'application/pdf'],
    'xlsx' => ['xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
]);
