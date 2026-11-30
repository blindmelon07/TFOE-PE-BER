<?php

use App\Actions\Member\ImportMembersAction;
use App\Enums\Gender;
use App\Enums\MemberStatus;
use App\Models\Chapter;
use App\Models\Member;
use App\Models\User;
use Illuminate\Http\UploadedFile;

/**
 * Build a CSV upload with the template headings and the given rows.
 *
 * @param  list<array<string, string>>  $rows
 */
function memberCsv(array $rows): UploadedFile
{
    $headings = ['Member No', 'First Name', 'Middle Name', 'Last Name', 'Suffix', 'Alias', 'Batch', 'Birthdate', 'Gender',
        'Civil Status', 'Address', 'Mobile', 'Email', 'Date Inducted', 'Status', 'Club Code'];

    $lines = [implode(',', $headings)];

    foreach ($rows as $row) {
        $lines[] = implode(',', array_map(fn (string $heading): string => $row[$heading] ?? '', $headings));
    }

    return UploadedFile::fake()->createWithContent('members.csv', implode("\n", $lines));
}

it('creates members from a spreadsheet into the officer\'s own club', function () {
    $chapter = Chapter::factory()->create();
    $otherClub = Chapter::factory()->create();

    $this->actingAs(clubOfficer(User::ROLE_SECRETARY, $chapter))
        ->post(route('members.import.store'), ['file' => memberCsv([
            ['First Name' => 'Andres', 'Last Name' => 'Bonifacio', 'Gender' => 'Male', 'Birthdate' => '1990-11-30', 'Mobile' => '9171234567', 'Club Code' => $otherClub->code],
            ['First Name' => 'Emilio', 'Last Name' => 'Aguinaldo', 'Status' => 'Applicant', 'Date Inducted' => '2024-03-22'],
        ])])
        ->assertRedirect(route('members.import.create'))
        ->assertInertiaFlash('importResult.created', 2);

    $andres = Member::query()->where('first_name', 'Andres')->sole();
    expect($andres->chapter_id)->toBe($chapter->id)
        ->and($andres->gender)->toBe(Gender::Male)
        ->and($andres->birthdate->toDateString())->toBe('1990-11-30')
        ->and($andres->mobile)->toBe('09171234567')
        ->and($andres->member_no)->not->toBeEmpty()
        ->and($andres->statusChanges()->sole()->reason)->toBe(ImportMembersAction::IMPORT_REASON);

    $emilio = Member::query()->where('first_name', 'Emilio')->sole();
    expect($emilio->status)->toBe(MemberStatus::Applicant)
        ->and($emilio->initiated_at->toDateString())->toBe('2024-03-22');
});

it('skips rows that match an existing member or an earlier row', function () {
    $chapter = Chapter::factory()->create();
    Member::factory()->for($chapter)->create(['member_no' => 'MEM-0001']);
    Member::factory()->for($chapter)->create(['first_name' => 'Apolinario', 'last_name' => 'Mabini', 'birthdate' => '1980-07-23']);

    $this->actingAs(clubOfficer(User::ROLE_SECRETARY, $chapter))
        ->post(route('members.import.store'), ['file' => memberCsv([
            ['Member No' => 'MEM-0001', 'First Name' => 'Juan', 'Last Name' => 'Luna'],
            ['First Name' => 'Apolinario', 'Last Name' => 'Mabini', 'Birthdate' => '1980-07-23'],
            ['First Name' => 'Marcelo', 'Last Name' => 'del Pilar', 'Birthdate' => '1985-08-30'],
            ['First Name' => 'Marcelo', 'Last Name' => 'del Pilar', 'Birthdate' => '1985-08-30'],
        ])])
        ->assertInertiaFlash('importResult.created', 1)
        ->assertInertiaFlash('importResult.skipped.0.row', 2)
        ->assertInertiaFlash('importResult.skipped.0.reason', 'Member no. MEM-0001 already exists.')
        ->assertInertiaFlash('importResult.skipped.1.row', 3)
        ->assertInertiaFlash('importResult.skipped.2.row', 5);

    expect(Member::query()->count())->toBe(3);
});

it('reports invalid rows with their row number and reason', function () {
    $chapter = Chapter::factory()->create();

    $this->actingAs(clubOfficer(User::ROLE_SECRETARY, $chapter))
        ->post(route('members.import.store'), ['file' => memberCsv([
            ['First Name' => 'Gabriela'],
            ['First Name' => 'Melchora', 'Last Name' => 'Aquino', 'Gender' => 'Unknown'],
            ['First Name' => 'Gregorio', 'Last Name' => 'del Pilar', 'Birthdate' => 'not a date'],
        ])])
        ->assertInertiaFlash('importResult.created', 0)
        ->assertInertiaFlash('importResult.failed.0.row', 2)
        ->assertInertiaFlash('importResult.failed.0.reason', 'The last name field is required.')
        ->assertInertiaFlash('importResult.failed.1.reason', 'The selected gender is invalid.')
        ->assertInertiaFlash('importResult.failed.2.reason', 'The birthdate is not a valid date. Use YYYY-MM-DD.');

    expect(Member::query()->count())->toBe(0);
});

it('places members by club code for an admin', function () {
    $chapter = Chapter::factory()->create(['code' => 'SOR-01']);

    $this->actingAs(staff())
        ->post(route('members.import.store'), ['file' => memberCsv([
            ['First Name' => 'Jose', 'Last Name' => 'Rizal', 'Club Code' => 'sor-01'],
            ['First Name' => 'Antonio', 'Last Name' => 'Luna', 'Club Code' => 'NOPE'],
            ['First Name' => 'Juan', 'Last Name' => 'Luna'],
        ])])
        ->assertInertiaFlash('importResult.created', 1)
        ->assertInertiaFlash('importResult.failed.0.reason', 'Club code NOPE does not match a club you can import into.')
        ->assertInertiaFlash('importResult.failed.1.reason', 'The club code is missing.');

    expect(Member::query()->sole()->chapter_id)->toBe($chapter->id);
});

it('rejects a file whose columns do not match the template', function () {
    $file = UploadedFile::fake()->createWithContent('members.csv', "Name,Phone\nJose Rizal,0917");

    $this->actingAs(staff())
        ->post(route('members.import.store'), ['file' => $file])
        ->assertSessionHasErrors(['file' => 'The file has no member rows, or its columns do not match the template.']);
});

it('forbids officers who cannot manage members', function () {
    $this->actingAs(staff(User::ROLE_TREASURER))
        ->post(route('members.import.store'), ['file' => memberCsv([])])
        ->assertForbidden();

    $this->actingAs(staff(User::ROLE_SECRETARY))
        ->get(route('members.import.create'))
        ->assertForbidden();
});

it('downloads the import template', function () {
    $this->actingAs(staff())
        ->get(route('members.import.template'))
        ->assertOk()
        ->assertDownload('member-import-template.xlsx');
});
