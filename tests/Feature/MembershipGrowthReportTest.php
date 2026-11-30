<?php

use App\Enums\MemberStatus;
use App\Enums\TransferStatus;
use App\Models\Chapter;
use App\Models\Member;
use App\Models\MemberStatusChange;
use App\Models\MemberTransfer;
use App\Models\User;
use App\Services\MembershipGrowthCalculator;
use Illuminate\Support\Carbon;

beforeEach(fn () => $this->travelTo(Carbon::parse('2026-11-30 09:00')));

/**
 * A member with an explicit status history: [[date, status], ...].
 *
 * @param  list<array{0: string, 1: MemberStatus}>  $history
 */
function memberWithHistory(Chapter $chapter, array $history, array $attributes = []): Member
{
    $member = Member::factory()->for($chapter)->create([
        'status' => end($history)[1],
        'initiated_at' => null,
        ...$attributes,
    ]);

    $previous = null;

    foreach ($history as [$date, $status]) {
        MemberStatusChange::factory()->for($member)->create([
            'from_status' => $previous,
            'to_status' => $status,
            'effective_on' => $date,
        ]);
        $previous = $status;
    }

    return $member;
}

function growthFor(string $from, string $to): array
{
    return app(MembershipGrowthCalculator::class)->forPeriod(Carbon::parse($from), Carbon::parse($to));
}

it('counts active members at the start and end and the inductions in between', function () {
    $club = Chapter::factory()->create();
    memberWithHistory($club, [['2020-01-10', MemberStatus::Active]]);
    memberWithHistory($club, [['2026-03-01', MemberStatus::Active]], ['initiated_at' => '2026-03-01']);
    memberWithHistory($club, [['2026-12-15', MemberStatus::Active]], ['initiated_at' => '2026-12-15']);

    expect(growthFor('2026-01-01', '2026-11-30')[$club->id])->toMatchArray([
        'active_start' => 1,
        'inducted' => 1,
        'active_end' => 2,
    ]);
});

it('counts losses and reinstatements from status history', function () {
    $club = Chapter::factory()->create();
    memberWithHistory($club, [['2020-01-10', MemberStatus::Active], ['2026-05-01', MemberStatus::Deceased]]);
    memberWithHistory($club, [['2020-01-10', MemberStatus::Active], ['2025-06-01', MemberStatus::Inactive], ['2026-04-01', MemberStatus::Active]]);
    memberWithHistory($club, [['2026-02-01', MemberStatus::Applicant], ['2026-03-01', MemberStatus::Active]]);

    expect(growthFor('2026-01-01', '2026-11-30')[$club->id])->toMatchArray([
        'active_start' => 1,
        'lost' => 1,
        'reinstated' => 1,
        'active_end' => 2,
    ]);
});

it('counts an archived active member as lost', function () {
    $club = Chapter::factory()->create();
    memberWithHistory($club, [['2020-01-10', MemberStatus::Active]])->delete();

    expect(growthFor('2026-01-01', '2026-11-30')[$club->id])->toMatchArray([
        'active_start' => 1,
        'lost' => 1,
        'active_end' => 0,
    ]);
});

it('credits members to the club they belonged to at the time', function () {
    $old = Chapter::factory()->create();
    $new = Chapter::factory()->create();
    $member = memberWithHistory($new, [['2020-01-10', MemberStatus::Active]]);
    MemberTransfer::factory()->for($member)->create([
        'from_chapter_id' => $old->id,
        'to_chapter_id' => $new->id,
        'status' => TransferStatus::Completed,
        'decided_at' => '2026-06-15 10:00:00',
    ]);

    $growth = growthFor('2026-01-01', '2026-11-30');

    expect($growth[$old->id])->toMatchArray(['active_start' => 1, 'transferred_out' => 1, 'active_end' => 0])
        ->and($growth[$new->id])->toMatchArray(['active_start' => 0, 'transferred_in' => 1, 'active_end' => 1]);
});

it('ignores transfers that were not completed', function () {
    $club = Chapter::factory()->create();
    $member = memberWithHistory($club, [['2020-01-10', MemberStatus::Active]]);
    MemberTransfer::factory()->for($member)->create(['status' => TransferStatus::Declined, 'decided_at' => '2026-06-15']);

    expect(growthFor('2026-01-01', '2026-11-30')[$club->id])->toMatchArray(['transferred_out' => 0, 'active_end' => 1]);
});

it('shows the report per club with net change and growth, limited to the officer\'s club', function () {
    $club = Chapter::factory()->create(['name' => 'Bulan Eagles']);
    memberWithHistory($club, [['2020-01-10', MemberStatus::Active]]);
    memberWithHistory($club, [['2020-01-10', MemberStatus::Active]]);
    memberWithHistory($club, [['2026-03-01', MemberStatus::Active]], ['initiated_at' => '2026-03-01']);
    Chapter::factory()->create();

    $this->actingAs(clubOfficer(User::ROLE_PRESIDENT, $club))
        ->get(route('reports.show', ['report' => 'growth', 'from' => '2026-01-01', 'to' => '2026-11-30']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('rows.data', 1)
            ->where('rows.data.0.chapter', 'Bulan Eagles')
            ->where('rows.data.0.active_start', 2)
            ->where('rows.data.0.active_end', 3)
            ->where('rows.data.0.net', '+1')
            ->where('rows.data.0.growth', '+50%')
            ->where('summary.4.value', '+1'));
});

it('exports to Excel', function () {
    Chapter::factory()->create();

    $this->actingAs(staff())
        ->get(route('reports.export', ['report' => 'growth', 'format' => 'xlsx']))
        ->assertOk()
        ->assertDownload();
});
