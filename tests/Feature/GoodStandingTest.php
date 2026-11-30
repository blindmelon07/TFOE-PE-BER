<?php

use App\Enums\MemberStatus;
use App\Models\Billing;
use App\Models\Member;
use App\Models\Setting;

it('keeps good standing while unpaid dues are within the grace period', function (int $daysOverdue, bool $inGoodStanding) {
    $member = Member::factory()->create();
    Billing::factory()->for($member)->overdue($daysOverdue)->create();

    expect($member->isInGoodStanding())->toBe($inGoodStanding)
        ->and($member->isDelinquent())->toBe(! $inGoodStanding);
})->with([
    'not yet due' => [-10, true],
    'exactly at the grace period' => [30, true],
    'one day past the grace period' => [31, false],
]);

it('ignores unpaid billings without a due date', function () {
    $member = Member::factory()->create();
    Billing::factory()->for($member)->create(['due_date' => null]);

    expect($member->isInGoodStanding())->toBeTrue();
});

it('ignores paid billings', function () {
    $member = Member::factory()->create();
    Billing::factory()->for($member)->overdue(90)->paid()->create();

    expect($member->isInGoodStanding())->toBeTrue();
});

it('uses the grace period from organization settings', function () {
    Setting::put('good_standing_grace_days', '0');
    $member = Member::factory()->create();
    Billing::factory()->for($member)->overdue(1)->create();

    expect($member->isInGoodStanding())->toBeFalse();
});

it('is never in good standing unless active', function () {
    $member = Member::factory()->withStatus(MemberStatus::Suspended)->create();

    expect($member->isInGoodStanding())->toBeFalse();
});

it('totals only the balance past the grace period', function () {
    $member = Member::factory()->create();
    Billing::factory()->for($member)->overdue(45)->create(['amount' => 50000]);
    Billing::factory()->for($member)->create(['amount' => 30000]);

    expect($member->delinquentBalance())->toBe(50000);
});

it('filters the members list by standing', function () {
    $delinquent = Member::factory()->create(['last_name' => 'Delinquent']);
    Billing::factory()->for($delinquent)->overdue(45)->create();
    Member::factory()->create(['last_name' => 'Current']);
    Member::factory()->withStatus(MemberStatus::Inactive)->create(['last_name' => 'Inactive']);

    $this->actingAs(staff())->get(route('members.index', ['standing' => 'delinquent']))
        ->assertInertia(fn ($page) => $page
            ->has('members.data', 1)
            ->where('members.data.0.last_name', 'Delinquent')
            ->where('members.data.0.is_delinquent', true));

    $this->actingAs(staff())->get(route('members.index', ['standing' => 'good']))
        ->assertInertia(fn ($page) => $page
            ->has('members.data', 1)
            ->where('members.data.0.last_name', 'Current'));
});

it('saves the grace period in organization settings', function () {
    $this->actingAs(staff())->post(route('settings.update'), [
        ...Setting::publicValues(),
        'good_standing_grace_days' => 60,
    ])->assertSessionHasNoErrors();

    expect(Setting::get('good_standing_grace_days'))->toBe('60');
});
