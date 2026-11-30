<?php

use App\Enums\MemberStatus;
use App\Models\Chapter;
use App\Models\Member;
use App\Models\MemberStatusChange;
use App\Models\User;

it('records the starting status when a member is created', function () {
    $chapter = Chapter::factory()->create();
    $officer = clubOfficer(User::ROLE_SECRETARY, $chapter);

    $this->actingAs($officer)->post(route('members.store'), [
        'chapter_id' => $chapter->id,
        'first_name' => 'Jose',
        'last_name' => 'Rizal',
        'status' => MemberStatus::Applicant->value,
    ]);

    $change = MemberStatusChange::query()->sole();
    expect($change->from_status)->toBeNull()
        ->and($change->to_status)->toBe(MemberStatus::Applicant)
        ->and($change->effective_on->toDateString())->toBe(now()->toDateString())
        ->and($change->changed_by)->toBe($officer->id);
});

it('records a status change with its effective date and reason', function () {
    $member = Member::factory()->create();
    $officer = clubOfficer(User::ROLE_SECRETARY, $member->chapter);

    $this->actingAs($officer)->put(route('members.update', $member), [
        ...$member->only(['chapter_id', 'first_name', 'last_name']),
        'status' => MemberStatus::Suspended->value,
        'status_effective_on' => '2026-03-01',
        'status_reason' => 'Six months of unpaid dues',
    ])->assertSessionHasNoErrors();

    $change = $member->statusChanges()->sole();
    expect($change->from_status)->toBe(MemberStatus::Active)
        ->and($change->to_status)->toBe(MemberStatus::Suspended)
        ->and($change->effective_on->toDateString())->toBe('2026-03-01')
        ->and($change->reason)->toBe('Six months of unpaid dues');
});

it('does not record history when the status is unchanged', function () {
    $member = Member::factory()->create();

    $this->actingAs(staff())->put(route('members.update', $member), [
        ...$member->only(['chapter_id', 'first_name']),
        'last_name' => 'Changed',
        'status' => $member->status->value,
        'status_reason' => 'Ignored because the status stayed the same',
    ])->assertSessionHasNoErrors();

    expect($member->statusChanges()->count())->toBe(0);
});

it('rejects a future effective date', function () {
    $member = Member::factory()->create();

    $this->actingAs(staff())->put(route('members.update', $member), [
        ...$member->only(['chapter_id', 'first_name', 'last_name']),
        'status' => MemberStatus::Suspended->value,
        'status_effective_on' => now()->addDay()->toDateString(),
    ])->assertSessionHasErrors('status_effective_on');

    expect($member->fresh()->status)->toBe(MemberStatus::Active);
});

it('shows the status history on the member page', function () {
    $member = Member::factory()->create();
    MemberStatusChange::factory()->for($member)->create(['reason' => 'Unpaid dues']);

    $this->actingAs(staff())->get(route('members.show', $member))
        ->assertInertia(fn ($page) => $page
            ->has('statusChanges', 1)
            ->where('statusChanges.0.reason', 'Unpaid dues'));
});
