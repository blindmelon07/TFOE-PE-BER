<?php

use App\Enums\DocumentType;
use App\Enums\MemberStatus;
use App\Models\AuditLog;
use App\Models\Billing;
use App\Models\GeneratedDocument;
use App\Models\Member;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => Storage::fake('local'));

it('generates a document PDF for each type that applies to an active member', function (DocumentType $type) {
    $member = Member::factory()->create();

    $this->actingAs(clubOfficer(User::ROLE_SECRETARY, $member->chapter))
        ->post(route('documents.store'), ['member_id' => $member->id, 'type' => $type->value])
        ->assertSessionHasNoErrors();

    $document = GeneratedDocument::query()->sole();
    expect($document->type)->toBe($type);
    Storage::disk('local')->assertExists($document->file_path);
    expect(Storage::disk('local')->get($document->file_path))->toStartWith('%PDF');
})->with([DocumentType::MembershipCertificate, DocumentType::GoodStanding, DocumentType::IdCard]);

it('refuses a good standing certificate when the member has dues overdue past the grace period', function () {
    $member = Member::factory()->create();
    Billing::factory()->for($member)->overdue(31)->create();

    $this->actingAs(clubOfficer(User::ROLE_SECRETARY, $member->chapter))
        ->post(route('documents.store'), ['member_id' => $member->id, 'type' => DocumentType::GoodStanding->value])
        ->assertSessionHasErrors(['type' => 'A good standing certificate can only be issued to active members with no dues overdue past the grace period.']);

    expect(GeneratedDocument::query()->count())->toBe(0);
});

it('refuses a membership certificate for an expelled member', function () {
    $member = Member::factory()->withStatus(MemberStatus::Expelled)->create();

    $this->actingAs(clubOfficer(User::ROLE_SECRETARY, $member->chapter))
        ->post(route('documents.store'), ['member_id' => $member->id, 'type' => DocumentType::MembershipCertificate->value])
        ->assertSessionHasErrors('type');
});

it('shows a valid document on the public verification page', function () {
    $document = GeneratedDocument::factory()->create();

    $this->get(route('documents.verify', $document->verification_code))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('verify/show')
            ->where('document.document_no', $document->document_no)
            ->where('document.revoked', false));
});

it('flags a revoked document on the verification page', function () {
    $document = GeneratedDocument::factory()->revoked()->create();

    $this->get(route('documents.verify', $document->verification_code))
        ->assertInertia(fn (Assert $page) => $page->where('document.revoked', true));
});

it('reports an unknown verification code as not found', function () {
    $this->get(route('documents.verify', 'not-a-real-code'))
        ->assertInertia(fn (Assert $page) => $page->where('document', null));
});

it('lets a member download their own document and audits the download', function () {
    $member = portalMember();
    $document = GeneratedDocument::factory()->for($member)->create();
    Storage::disk('local')->put($document->file_path, '%PDF-1.4 test');

    $this->actingAs($member->user)->get(route('documents.download', $document))->assertOk();

    expect(AuditLog::query()->where('event', 'document_downloaded')->exists())->toBeTrue();
});

it('revokes a document with a reason', function () {
    $document = GeneratedDocument::factory()->create();

    $this->actingAs(clubOfficer(User::ROLE_SECRETARY, $document->member->chapter))
        ->post(route('documents.revoke', $document), ['reason' => 'Issued in error'])
        ->assertSessionHasNoErrors();

    expect($document->fresh()->revoke_reason)->toBe('Issued in error');
});
