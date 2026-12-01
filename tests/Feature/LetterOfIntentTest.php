<?php

use App\Enums\Gender;
use App\Enums\InductionStep;
use App\Enums\JurisdictionLevel;
use App\Enums\LetterOfIntentType;
use App\Enums\MemberStatus;
use App\Models\ApplicantStep;
use App\Models\Chapter;
use App\Models\District;
use App\Models\LetterOfIntent;
use App\Models\Member;
use App\Models\Setting;
use App\Models\User;
use App\Services\Applicants\ApplicantProgress;
use App\Services\Documents\LetterOfIntentDocument;
use Inertia\Testing\AssertableInertia as Assert;

function applicant(Chapter $chapter, array $steps = [], array $attributes = []): Member
{
    $member = Member::factory()->withStatus(MemberStatus::Applicant)->create(['chapter_id' => $chapter->id, ...$attributes]);

    foreach ($steps as $step) {
        ApplicantStep::factory()->create(['member_id' => $member->id, 'step' => $step]);
    }

    return $member;
}

function letterData(array $overrides = []): array
{
    return [
        'type' => LetterOfIntentType::Initiation->value,
        'letter_date' => '2026-05-15',
        'event_date' => '2026-05-23',
        'event_time' => '13:00',
        'venue' => 'Sample Resort, Sorsogon City',
        'salutation' => 'Dear Kuya NP,',
        'body' => LetterOfIntentType::Initiation->defaultBody(),
        'applicant_ids' => [],
        ...$overrides,
    ];
}

it('lets a club secretary prepare a letter for their own applicants', function () {
    $chapter = Chapter::factory()->create();
    $applicant = applicant($chapter, [InductionStep::Introduction, InductionStep::Interview]);

    $this->actingAs(clubOfficer(User::ROLE_SECRETARY, $chapter))
        ->post(route('letters.store'), letterData(['applicant_ids' => [$applicant->id]]))
        ->assertRedirect();

    $letter = LetterOfIntent::query()->sole();
    expect($letter->level)->toBe(JurisdictionLevel::Club)
        ->and($letter->chapter_id)->toBe($chapter->id)
        ->and($letter->applicants->modelKeys())->toBe([$applicant->id]);
});

it('lets a district secretary prepare a letter for applicants of any club in the district', function () {
    $district = District::factory()->create();
    $applicant = applicant(Chapter::factory()->for($district)->create());
    $secretary = User::factory()->role(User::ROLE_SECRETARY)->atDistrict($district)->create();

    $this->actingAs($secretary)
        ->post(route('letters.store'), letterData(['type' => LetterOfIntentType::IntroductionInterview->value, 'applicant_ids' => [$applicant->id]]))
        ->assertRedirect();

    expect(LetterOfIntent::query()->sole())
        ->level->toBe(JurisdictionLevel::District)
        ->district_id->toBe($district->id);
});

it('rejects applicants from another club and members who are not applicants', function () {
    $chapter = Chapter::factory()->create();
    $otherClubApplicant = applicant(Chapter::factory()->create());
    $activeMember = Member::factory()->create(['chapter_id' => $chapter->id]);

    $this->actingAs(clubOfficer(User::ROLE_SECRETARY, $chapter))
        ->post(route('letters.store'), letterData(['applicant_ids' => [$otherClubApplicant->id, $activeMember->id]]))
        ->assertSessionHasErrors('applicant_ids');

    expect(LetterOfIntent::query()->count())->toBe(0);
});

it('requires an admin to choose the club or district', function () {
    $this->actingAs(staff())
        ->post(route('letters.store'), letterData())
        ->assertSessionHasErrors('level');
});

it('forbids officers without applicant management from preparing letters', function () {
    $chapter = Chapter::factory()->create();

    $this->actingAs(clubOfficer(User::ROLE_TREASURER, $chapter))
        ->post(route('letters.store'), letterData())
        ->assertForbidden();
});

it("hides other districts' letters from a club officer", function () {
    $chapter = Chapter::factory()->for(District::factory())->create();
    $ownDistrictLetter = LetterOfIntent::factory()->create(['district_id' => $chapter->district_id]);
    $otherLetter = LetterOfIntent::factory()->create();
    $secretary = clubOfficer(User::ROLE_SECRETARY, $chapter);

    $this->actingAs($secretary)->get(route('letters.show', $ownDistrictLetter))->assertOk();
    $this->actingAs($secretary)->get(route('letters.show', $otherLetter))->assertNotFound();
});

it("does not let a club secretary change their district's letter", function () {
    $chapter = Chapter::factory()->for(District::factory())->create();
    $letter = LetterOfIntent::factory()->create(['district_id' => $chapter->district_id]);

    $this->actingAs(clubOfficer(User::ROLE_SECRETARY, $chapter))
        ->put(route('letters.update', $letter), letterData())
        ->assertForbidden();
});

it("records the letter's steps for every applicant when the activity is done", function () {
    $chapter = Chapter::factory()->create();
    $applicants = collect([applicant($chapter), applicant($chapter)]);
    $letter = LetterOfIntent::factory()->type(LetterOfIntentType::IntroductionInterview)->create(['level' => JurisdictionLevel::Club, 'chapter_id' => $chapter->id, 'district_id' => null]);
    $letter->applicants()->attach($applicants->pluck('id'));

    $this->actingAs(clubOfficer(User::ROLE_SECRETARY, $chapter))
        ->post(route('letters.complete', $letter), ['completed_on' => '2026-03-14'])
        ->assertRedirect();

    expect(ApplicantStep::query()->where('letter_of_intent_id', $letter->id)->count())->toBe(4)
        ->and($letter->refresh()->completed_on->toDateString())->toBe('2026-03-14');
});

it('makes inducted applicants active members inducted on that date', function () {
    $chapter = Chapter::factory()->create();
    $applicant = applicant($chapter, [InductionStep::Orientation]);
    $letter = LetterOfIntent::factory()->type(LetterOfIntentType::Induction)->create(['level' => JurisdictionLevel::Club, 'chapter_id' => $chapter->id, 'district_id' => null]);
    $letter->applicants()->attach($applicant);

    $this->actingAs(clubOfficer(User::ROLE_SECRETARY, $chapter))
        ->post(route('letters.complete', $letter), ['completed_on' => '2026-06-19']);

    $applicant->refresh();
    expect($applicant->status)->toBe(MemberStatus::Active)
        ->and($applicant->initiated_at->toDateString())->toBe('2026-06-19')
        ->and($applicant->statusChanges()->latest('id')->first()->reason)->toBe('Inducted');
});

it('records an activity only once', function () {
    $chapter = Chapter::factory()->create();
    $letter = LetterOfIntent::factory()->create(['level' => JurisdictionLevel::Club, 'chapter_id' => $chapter->id, 'district_id' => null, 'completed_on' => '2026-05-23']);

    $this->actingAs(clubOfficer(User::ROLE_SECRETARY, $chapter))
        ->post(route('letters.complete', $letter), ['completed_on' => '2026-05-24'])
        ->assertStatus(422);
});

it('downloads the letter as a PDF and as a Word document', function (string $format, string $contentType) {
    $letter = LetterOfIntent::factory()->create();

    $this->actingAs(staff())
        ->get(route('letters.download', ['letter' => $letter, 'format' => $format]))
        ->assertOk()
        ->assertHeader('content-type', $contentType);
})->with([
    'pdf' => ['pdf', 'application/pdf'],
    'docx' => ['docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
]);

it('fills in the wording, the applicants, and the signatories', function () {
    $district = District::factory()->create(['name' => 'Sorsogon Eagles District', 'governor_name' => 'Juan P. Reyes']);
    Setting::put('national_president_name', 'Jose M. Cruz');
    Setting::put('org_name', 'TFOE(PE) Bicol Eagles Region');
    $chapter = Chapter::factory()->for($district)->create();
    $lady = applicant($chapter, attributes: ['first_name' => 'Maria', 'middle_name' => null, 'last_name' => 'Santos', 'suffix' => null, 'gender' => Gender::Female]);
    $letter = LetterOfIntent::factory()->create(['district_id' => $district->id, 'venue' => 'Sample Resort', 'event_date' => '2026-05-23', 'event_time' => '13:00:00']);
    $letter->applicants()->attach($lady);

    $content = (new LetterOfIntentDocument)->content($letter);
    $paragraphs = collect($content['blocks'])->where('type', 'paragraph')->pluck('text');

    expect($content['district'])->toBe('SORSOGON EAGLES DISTRICT')
        ->and($paragraphs->first())->toContain('the Sorsogon Eagles District accepted')->toContain('Bicol Eagles Region')
        ->and($paragraphs->implode(' '))->toContain('May 23, 2026, Saturday, 1:00 PM, at Sample Resort')
        ->and(collect($content['blocks'])->firstWhere('type', 'list')['items'])->toBe(['Lady Applicant MARIA SANTOS'])
        ->and($content['signer']['name'])->toBe('Eagle JUAN P. REYES')
        ->and($content['approvedBy']['name'])->toBe('Eagle JOSE M. CRUZ');
});

it('knows which applicants are ready for each letter', function () {
    $chapter = Chapter::factory()->create();
    $interviewed = applicant($chapter, [InductionStep::Introduction, InductionStep::Interview])->load('applicantSteps');
    $new = applicant($chapter)->load('applicantSteps');
    $progress = new ApplicantProgress;

    expect($progress->isReadyFor($interviewed, LetterOfIntentType::Initiation))->toBeTrue()
        ->and($progress->isReadyFor($interviewed, LetterOfIntentType::IntroductionInterview))->toBeFalse()
        ->and($progress->isReadyFor($new, LetterOfIntentType::IntroductionInterview))->toBeTrue()
        ->and($progress->isReadyFor($new, LetterOfIntentType::Initiation))->toBeFalse();
});

it('shows the applicants ready for each step on the letter form', function () {
    $chapter = Chapter::factory()->create();
    applicant($chapter, [InductionStep::Introduction, InductionStep::Interview]);

    $this->actingAs(clubOfficer(User::ROLE_SECRETARY, $chapter))
        ->get(route('letters.create'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('letters/form')
            ->has('applicants', 1)
            ->where('applicants.0.ready_for', [LetterOfIntentType::Initiation->value]));
});

it('records and removes a single step from the member page', function () {
    $chapter = Chapter::factory()->create();
    $applicant = applicant($chapter);
    $secretary = clubOfficer(User::ROLE_SECRETARY, $chapter);

    $this->actingAs($secretary)
        ->post(route('members.applicant-steps.store', $applicant), ['step' => InductionStep::Investigation->value, 'completed_on' => '2026-05-30'])
        ->assertRedirect();

    $this->actingAs($secretary)
        ->post(route('members.applicant-steps.store', $applicant), ['step' => InductionStep::Investigation->value, 'completed_on' => '2026-05-30'])
        ->assertSessionHasErrors('step');

    $step = $applicant->applicantSteps()->sole();
    $this->actingAs($secretary)->delete(route('members.applicant-steps.destroy', [$applicant, $step]))->assertRedirect();

    expect($applicant->applicantSteps()->count())->toBe(0);
});

it("does not let a club secretary record another club's applicant", function () {
    $applicant = applicant(Chapter::factory()->create());

    $this->actingAs(clubOfficer(User::ROLE_SECRETARY, Chapter::factory()->create()))
        ->post(route('members.applicant-steps.store', $applicant), ['step' => InductionStep::Introduction->value, 'completed_on' => '2026-05-30'])
        ->assertNotFound();
});

it('lets an admin choose the kind of host before the district', function () {
    $this->actingAs(staff())
        ->get(route('letters.create', ['level' => 'district']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('host.level', 'district')
            ->where('host.district_id', null)
            ->has('applicants', 0));
});
