<?php

use App\Enums\AttendanceStatus;
use App\Enums\JurisdictionLevel;
use App\Enums\MemberStatus;
use App\Models\Chapter;
use App\Models\District;
use App\Models\Meeting;
use App\Models\MeetingAttendance;
use App\Models\Member;
use App\Models\User;

function districtOfficer(string $role, District $district): User
{
    return User::factory()->role($role)->atDistrict($district)->create();
}

describe('creating meetings', function () {
    it('lets a club secretary create a meeting for their own club', function () {
        $chapter = Chapter::factory()->create();

        $this->actingAs(clubOfficer(User::ROLE_SECRETARY, $chapter))
            ->post(route('meetings.store'), ['type' => 'regular', 'title' => 'November meeting', 'held_on' => '2026-11-28', 'starts_at' => '19:00'])
            ->assertSessionHasNoErrors();

        $meeting = Meeting::query()->sole();
        expect($meeting->level)->toBe(JurisdictionLevel::Club)
            ->and($meeting->chapter_id)->toBe($chapter->id)
            ->and($meeting->district_id)->toBeNull();
    });

    it('hosts a district secretary\'s event in their district', function () {
        $district = District::factory()->create();

        $this->actingAs(districtOfficer(User::ROLE_SECRETARY, $district))
            ->post(route('meetings.store'), ['type' => 'event', 'title' => 'District assembly', 'held_on' => '2026-11-28'])
            ->assertSessionHasNoErrors();

        expect(Meeting::query()->sole()->only(['level', 'district_id']))->toBe(['level' => JurisdictionLevel::District, 'district_id' => $district->id]);
    });

    it('ignores a host chosen by a non-admin', function () {
        $chapter = Chapter::factory()->create();

        $this->actingAs(clubOfficer(User::ROLE_SECRETARY, $chapter))
            ->post(route('meetings.store'), ['type' => 'event', 'title' => 'Sneaky', 'held_on' => '2026-11-28', 'level' => 'region'])
            ->assertSessionHasErrors('level');

        expect(Meeting::query()->count())->toBe(0);
    });

    it('lets an admin choose the host', function () {
        $chapter = Chapter::factory()->create();

        $this->actingAs(staff())
            ->post(route('meetings.store'), ['type' => 'regular', 'title' => 'Meeting', 'held_on' => '2026-11-28', 'level' => 'club', 'chapter_id' => $chapter->id])
            ->assertSessionHasNoErrors();

        expect(Meeting::query()->sole()->chapter_id)->toBe($chapter->id);
    });

    it('forbids treasurers and presidents', function (string $role) {
        $chapter = Chapter::factory()->create();

        $this->actingAs(clubOfficer($role, $chapter))
            ->post(route('meetings.store'), ['type' => 'regular', 'title' => 'Meeting', 'held_on' => '2026-11-28'])
            ->assertForbidden();
    })->with([User::ROLE_TREASURER, User::ROLE_PRESIDENT]);
});

describe('visibility', function () {
    it('shows a club its own meetings, its district\'s events, and region events', function () {
        $district = District::factory()->create();
        $club = Chapter::factory()->for($district)->create();
        $neighbour = Chapter::factory()->for($district)->create();

        Meeting::factory()->create(['chapter_id' => $club->id, 'title' => 'Own meeting']);
        Meeting::factory()->create(['chapter_id' => $neighbour->id, 'title' => 'Neighbour meeting']);
        Meeting::factory()->forDistrict($district)->create(['title' => 'District event']);
        Meeting::factory()->forDistrict()->create(['title' => 'Other district event']);
        Meeting::factory()->forRegion()->create(['title' => 'Region event']);

        $this->actingAs(clubOfficer(User::ROLE_PRESIDENT, $club))
            ->get(route('meetings.index'))
            ->assertInertia(fn ($page) => $page->has('meetings.data', 3));

        $this->actingAs(districtOfficer(User::ROLE_PRESIDENT, $district))
            ->get(route('meetings.index'))
            ->assertInertia(fn ($page) => $page->has('meetings.data', 4));
    });
});

describe('roll call', function () {
    it('lists the club\'s active members on the roll', function () {
        $chapter = Chapter::factory()->create();
        Member::factory()->count(2)->for($chapter)->create();
        Member::factory()->for($chapter)->withStatus(MemberStatus::Inactive)->create();
        Member::factory()->create();
        $meeting = Meeting::factory()->create(['chapter_id' => $chapter->id]);

        $this->actingAs(clubOfficer(User::ROLE_SECRETARY, $chapter))
            ->get(route('meetings.show', $meeting))
            ->assertInertia(fn ($page) => $page->has('roll', 2)->where('canManage', true));
    });

    it('saves marks and replaces earlier ones', function () {
        $chapter = Chapter::factory()->create();
        [$present, $excused, $unmarked] = Member::factory()->count(3)->for($chapter)->create();
        $meeting = Meeting::factory()->create(['chapter_id' => $chapter->id]);
        MeetingAttendance::factory()->create(['meeting_id' => $meeting->id, 'member_id' => $unmarked->id, 'status' => AttendanceStatus::Absent]);
        $secretary = clubOfficer(User::ROLE_SECRETARY, $chapter);

        $this->actingAs($secretary)
            ->putJson(route('meetings.attendance.update', $meeting), ['marks' => [
                ['member_id' => $present->id, 'status' => 'present'],
                ['member_id' => $excused->id, 'status' => 'excused', 'note' => 'Out of town'],
            ]])
            ->assertRedirect();

        $marks = $meeting->attendances()->get()->keyBy('member_id');
        expect($marks)->toHaveCount(2)
            ->and($marks[$present->id]->status)->toBe(AttendanceStatus::Present)
            ->and($marks[$excused->id]->note)->toBe('Out of town')
            ->and($marks[$excused->id]->recorded_by)->toBe($secretary->id);
    });

    it('refuses to mark members of another club', function () {
        $chapter = Chapter::factory()->create();
        $meeting = Meeting::factory()->create(['chapter_id' => $chapter->id]);

        $this->actingAs(clubOfficer(User::ROLE_SECRETARY, $chapter))
            ->put(route('meetings.attendance.update', $meeting), ['marks' => [
                ['member_id' => Member::factory()->create()->id, 'status' => 'present'],
            ]])
            ->assertSessionHasErrors('marks');

        expect(MeetingAttendance::query()->count())->toBe(0);
    });

    it('forbids another club\'s secretary', function () {
        $meeting = Meeting::factory()->create();
        $other = Chapter::factory()->create();

        $this->actingAs(clubOfficer(User::ROLE_SECRETARY, $other))
            ->put(route('meetings.attendance.update', $meeting), ['marks' => []])
            ->assertNotFound();
    });
});

describe('events', function () {
    it('lets a district secretary add attendees from clubs in the district only', function () {
        $district = District::factory()->create();
        $inside = Member::factory()->for(Chapter::factory()->for($district))->create();
        $outside = Member::factory()->create();
        $event = Meeting::factory()->forDistrict($district)->create();
        $secretary = districtOfficer(User::ROLE_SECRETARY, $district);

        $this->actingAs($secretary)
            ->put(route('meetings.attendance.update', $event), ['marks' => [['member_id' => $outside->id, 'status' => 'present']]])
            ->assertSessionHasErrors('marks');

        $this->actingAs($secretary)
            ->put(route('meetings.attendance.update', $event), ['marks' => [['member_id' => $inside->id, 'status' => 'present']]])
            ->assertSessionHasNoErrors();

        expect($event->attendances()->pluck('member_id')->all())->toBe([$inside->id]);
    });

    it('lets club officers view but not run a district event', function () {
        $district = District::factory()->create();
        $club = Chapter::factory()->for($district)->create();
        $event = Meeting::factory()->forDistrict($district)->create();

        $this->actingAs(clubOfficer(User::ROLE_SECRETARY, $club))
            ->get(route('meetings.show', $event))
            ->assertInertia(fn ($page) => $page->where('canManage', false));

        $this->actingAs(clubOfficer(User::ROLE_SECRETARY, $club))
            ->put(route('meetings.attendance.update', $event), ['marks' => []])
            ->assertForbidden();
    });
});

describe('summary and report', function () {
    it('computes a member\'s rate from club meetings, leaving out excused absences', function () {
        $member = Member::factory()->create();
        $mark = fn (AttendanceStatus $status, ?Meeting $meeting = null) => MeetingAttendance::factory()->create([
            'meeting_id' => ($meeting ?? Meeting::factory()->create(['chapter_id' => $member->chapter_id]))->id,
            'member_id' => $member->id,
            'status' => $status,
        ]);

        $mark(AttendanceStatus::Present);
        $mark(AttendanceStatus::Present);
        $mark(AttendanceStatus::Present);
        $mark(AttendanceStatus::Absent);
        $mark(AttendanceStatus::Excused);
        $mark(AttendanceStatus::Present, Meeting::factory()->forRegion()->create());

        expect($member->attendanceSummary())->toBe([
            'present' => 3,
            'absent' => 1,
            'excused' => 1,
            'rate' => 75,
            'events_attended' => 1,
        ]);
    });

    it('reports attendance per member for the period', function () {
        $member = Member::factory()->create(['last_name' => 'Rizal']);
        MeetingAttendance::factory()->create([
            'meeting_id' => Meeting::factory()->create(['chapter_id' => $member->chapter_id, 'held_on' => now()->toDateString()])->id,
            'member_id' => $member->id,
        ]);
        MeetingAttendance::factory()->create([
            'meeting_id' => Meeting::factory()->create(['chapter_id' => $member->chapter_id, 'held_on' => now()->subYears(2)->toDateString()])->id,
            'member_id' => $member->id,
            'status' => AttendanceStatus::Absent,
        ]);

        $this->actingAs(staff())
            ->get(route('reports.show', 'attendance'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('rows.data.0.member', 'Rizal, '.$member->first_name)
                ->where('rows.data.0.present', 1)
                ->where('rows.data.0.absent', 0)
                ->where('rows.data.0.rate', '100%'));
    });
});
