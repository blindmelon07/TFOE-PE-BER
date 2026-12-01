<?php

use App\Enums\ApplicationType;
use App\Enums\OfficerPosition;
use App\Models\AuditLog;
use App\Models\Chapter;
use App\Models\District;
use App\Models\Member;
use App\Models\MemberApplication;
use App\Models\OfficerTerm;
use App\Models\Setting;
use App\Models\User;
use App\Services\Documents\ApplicationFormPdf;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

it('saves application details and encrypts government ID numbers', function () {
    $chapter = Chapter::factory()->create();
    $member = Member::factory()->create(['chapter_id' => $chapter->id]);

    $this->actingAs(clubOfficer(User::ROLE_SECRETARY, $chapter))
        ->put(route('members.application.update', $member), [
            'application_type' => ApplicationType::New->value,
            'place_of_birth' => 'Bulan, Sorsogon',
            'tin' => '123-456-789-000',
            'emergency_contact_name' => 'Maria Santos',
            'present_city' => 'Bulan, Sorsogon',
        ])
        ->assertRedirect(route('members.show', $member));

    $application = $member->application()->sole();
    expect($application->application_type)->toBe(ApplicationType::New)
        ->and($application->tin)->toBe('123-456-789-000')
        ->and(DB::table('member_applications')->value('tin'))->not->toContain('123-456-789-000');

    $log = AuditLog::query()->where('auditable_type', $application->getMorphClass())->sole();
    expect($log->new_values['tin'])->toBe('********');
});

it('updates the existing application details instead of adding another', function () {
    $application = MemberApplication::factory()->create(['religion' => 'Catholic']);

    $this->actingAs(staff())
        ->put(route('members.application.update', $application->member_id), ['religion' => 'Iglesia ni Cristo'])
        ->assertRedirect();

    expect(MemberApplication::query()->sole()->religion)->toBe('Iglesia ni Cristo');
});

it('rejects an unknown application type', function () {
    $member = Member::factory()->create();

    $this->actingAs(staff())
        ->put(route('members.application.update', $member), ['application_type' => 'returning'])
        ->assertSessionHasErrors('application_type');
});

it('lets only officers who manage members edit application details', function () {
    $chapter = Chapter::factory()->create();
    $member = Member::factory()->create(['chapter_id' => $chapter->id]);
    $treasurer = clubOfficer(User::ROLE_TREASURER, $chapter);

    $this->actingAs($treasurer)->get(route('members.application.edit', $member))->assertForbidden();
    $this->actingAs($treasurer)->put(route('members.application.update', $member), ['religion' => 'Catholic'])->assertForbidden();
});

it('shows the government ID numbers on the edit page', function () {
    $application = MemberApplication::factory()->create(['tin' => '123-456-789-000']);

    $this->actingAs(staff())
        ->get(route('members.application.edit', $application->member_id))
        ->assertInertia(fn (Assert $page) => $page
            ->component('members/application')
            ->where('application.tin', '123-456-789-000'));
});

it("does not let a club officer edit another club's member", function () {
    $member = Member::factory()->create();

    $this->actingAs(clubOfficer(User::ROLE_SECRETARY, Chapter::factory()->create()))
        ->get(route('members.application.edit', $member))
        ->assertNotFound();
});

it('downloads the filled application form as a PDF', function () {
    $application = MemberApplication::factory()->create();

    $this->actingAs(staff(User::ROLE_TREASURER))
        ->get(route('members.application.download', $application->member_id))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    $this->assertDatabaseHas('audit_logs', ['event' => 'application_form_downloaded']);
});

it('prints government ID numbers only when allowed', function () {
    $application = MemberApplication::factory()->create(['tin' => '123-456-789-000']);
    $member = $application->member;

    expect((new ApplicationFormPdf)->forms([$member], true)[0]['governmentIds']['tin'])->toBe('123-456-789-000')
        ->and((new ApplicationFormPdf)->forms([$member], false)[0]['governmentIds']['tin'])->toBeNull();
});

it('fills the endorsement names from club officers, the district, and settings', function () {
    $district = District::factory()->create(['governor_name' => 'Juan P. Reyes']);
    $chapter = Chapter::factory()->for($district)->create();
    $member = Member::factory()->create(['chapter_id' => $chapter->id]);
    $president = Member::factory()->create(['chapter_id' => $chapter->id]);
    OfficerTerm::factory()->create(['chapter_id' => $chapter->id, 'member_id' => $president->id, 'position' => OfficerPosition::President]);
    OfficerTerm::factory()->create(['chapter_id' => $chapter->id, 'member_id' => $member->id, 'position' => OfficerPosition::Treasurer]);
    Setting::put('national_president_name', 'Jose M. Cruz');

    $form = (new ApplicationFormPdf)->forms([$member], false)[0];

    expect($form['clubPosition'])->toBe('Treasurer')
        ->and($form['signatories'])->toMatchArray([
            'club_president' => $president->full_name,
            'district_governor' => 'Juan P. Reyes',
            'national_president' => 'Jose M. Cruz',
            'membership_chairman' => null,
        ]);
});

it('lets a member download their own application form from the portal', function () {
    $member = portalMember();

    $this->actingAs($member->user)
        ->get(route('portal.application-form'))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});

it("downloads a club's application forms from Reports as a PDF only", function () {
    $chapter = Chapter::factory()->create();
    MemberApplication::factory()->for(Member::factory()->state(['chapter_id' => $chapter->id]))->create();
    Member::factory()->create(['chapter_id' => $chapter->id]);
    $secretary = clubOfficer(User::ROLE_SECRETARY, $chapter);

    $this->actingAs($secretary)
        ->get(route('reports.show', ['report' => 'application-forms', 'chapter_id' => $chapter->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('formats', ['pdf'])
            ->has('rows.data', 2)
            ->where('summary.1.value', 1));

    $this->actingAs($secretary)
        ->get(route('reports.export', ['report' => 'application-forms', 'format' => 'pdf', 'chapter_id' => $chapter->id]))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    $this->actingAs($secretary)
        ->get(route('reports.export', ['report' => 'application-forms', 'format' => 'xlsx', 'chapter_id' => $chapter->id]))
        ->assertNotFound();
});

it("does not let a club officer download another club's application forms", function () {
    $otherClub = Chapter::factory()->create();
    Member::factory()->create(['chapter_id' => $otherClub->id]);

    $this->actingAs(clubOfficer(User::ROLE_SECRETARY, Chapter::factory()->create()))
        ->get(route('reports.export', ['report' => 'application-forms', 'format' => 'pdf', 'chapter_id' => $otherClub->id]))
        ->assertNotFound();
});

it('saves the district governor', function () {
    $district = District::factory()->create();

    $this->actingAs(staff())
        ->put(route('districts.update', $district), ['name' => $district->name, 'code' => $district->code, 'governor_name' => 'Juan P. Reyes', 'is_active' => '1'])
        ->assertRedirect();

    expect($district->refresh()->governor_name)->toBe('Juan P. Reyes');
});
