<?php

use App\Models\GeneratedDocument;
use App\Models\Payment;
use App\Models\User;

it('redirects guests to the sign-in page', function () {
    $this->get(route('members.index'))->assertRedirect(route('login'));
    $this->get(route('portal.dashboard'))->assertRedirect(route('login'));
});

it('grants each role only its own back-office areas', function (string $role, string $routeName, int $status) {
    $this->actingAs(staff($role))->get(route($routeName))->assertStatus($status);
})->with([
    'admin sees settings' => [User::ROLE_ADMIN, 'settings.edit', 200],
    'admin sees audit trail' => [User::ROLE_ADMIN, 'audit-logs.index', 200],
    'treasurer sees payments' => [User::ROLE_TREASURER, 'payments.index', 200],
    'treasurer manages fee types' => [User::ROLE_TREASURER, 'fee-types.index', 200],
    'treasurer cannot manage users' => [User::ROLE_TREASURER, 'users.index', 403],
    'treasurer cannot see audit trail' => [User::ROLE_TREASURER, 'audit-logs.index', 403],
    'secretary manages chapters' => [User::ROLE_SECRETARY, 'chapters.index', 200],
    'secretary cannot see payments' => [User::ROLE_SECRETARY, 'payments.index', 403],
    'secretary cannot record payments' => [User::ROLE_SECRETARY, 'payments.create', 403],
    'president sees audit trail' => [User::ROLE_PRESIDENT, 'audit-logs.index', 200],
    'president cannot edit settings' => [User::ROLE_PRESIDENT, 'settings.edit', 403],
]);

it('keeps members out of the back office', function () {
    $member = portalMember();

    $this->actingAs($member->user)->get(route('members.index'))->assertRedirect(route('portal.dashboard'));
});

it('hides financial reports from roles without the financial permission', function () {
    $this->actingAs(staff(User::ROLE_SECRETARY))
        ->get(route('reports.show', 'collections'))
        ->assertForbidden();
});

it('forbids a member from viewing another member\'s payment', function () {
    $member = portalMember();
    $othersPayment = Payment::factory()->create();

    $this->actingAs($member->user)
        ->get(route('portal.payments.status', $othersPayment))
        ->assertForbidden();
});

it('forbids a member from downloading another member\'s document', function () {
    $member = portalMember();
    $othersDocument = GeneratedDocument::factory()->create();

    $this->actingAs($member->user)
        ->get(route('documents.download', $othersDocument))
        ->assertForbidden();
});
