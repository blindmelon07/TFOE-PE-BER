<?php

namespace App\Reports;

use App\Enums\AttendanceStatus;
use App\Enums\JurisdictionLevel;
use App\Enums\MemberStatus;
use App\Models\Member;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Club meeting attendance per member over a period. The rate leaves out excused absences.
 */
class AttendanceReport extends Report
{
    public function title(): string
    {
        return 'Attendance';
    }

    public function description(): string
    {
        return 'Club meeting attendance and events attended per member.';
    }

    public function columns(): array
    {
        return [
            ['key' => 'chapter', 'label' => 'Club'],
            ['key' => 'member_no', 'label' => 'Member No.'],
            ['key' => 'member', 'label' => 'Name'],
            ['key' => 'present', 'label' => 'Present', 'format' => 'number', 'align' => 'right'],
            ['key' => 'excused', 'label' => 'Excused', 'format' => 'number', 'align' => 'right'],
            ['key' => 'absent', 'label' => 'Absent', 'format' => 'number', 'align' => 'right'],
            ['key' => 'rate', 'label' => 'Rate'],
            ['key' => 'events', 'label' => 'Events attended', 'format' => 'number', 'align' => 'right'],
        ];
    }

    public function filterFields(): array
    {
        return [
            ...$this->orgFilterFields(),
            ['name' => 'from', 'label' => 'From', 'type' => 'date'],
            ['name' => 'to', 'label' => 'To', 'type' => 'date'],
            ['name' => 'status', 'label' => 'Member status', 'type' => 'select', 'options' => MemberStatus::options()],
        ];
    }

    public function filterSummary(): string
    {
        $this->filters['from'] ??= $this->from()->toDateString();
        $this->filters['to'] ??= $this->to()->toDateString();

        return parent::filterSummary();
    }

    public function summary(): array
    {
        $totals = DB::query()
            ->fromSub($this->query()->toBase()->reorder(), 'rows')
            ->selectRaw('COALESCE(SUM(present), 0) as present, COALESCE(SUM(absent), 0) as absent, COALESCE(SUM(excused), 0) as excused')
            ->first();

        $present = (int) ($totals->present ?? 0);
        $absent = (int) ($totals->absent ?? 0);

        return [
            ['label' => 'Present marks', 'value' => $present, 'format' => 'number'],
            ['label' => 'Absent marks', 'value' => $absent, 'format' => 'number'],
            ['label' => 'Excused marks', 'value' => (int) ($totals->excused ?? 0), 'format' => 'number'],
            ['label' => 'Overall rate', 'value' => $this->rate($present, $absent), 'format' => 'text'],
        ];
    }

    /**
     * @return Builder<Member>
     */
    protected function query(): Builder
    {
        return $this->applyOrgFilters(Member::query(), 'members.chapter_id')
            ->with('chapter:id,name')
            ->when($this->filter('status'), fn (Builder $query, mixed $status) => $query->where('members.status', $status))
            ->select('members.id', 'members.member_no', 'members.first_name', 'members.last_name', 'members.chapter_id')
            ->selectSub($this->marks(true, AttendanceStatus::Present), 'present')
            ->selectSub($this->marks(true, AttendanceStatus::Excused), 'excused')
            ->selectSub($this->marks(true, AttendanceStatus::Absent), 'absent')
            ->selectSub($this->marks(false, AttendanceStatus::Present), 'events')
            ->orderBy('members.chapter_id')
            ->orderBy('members.last_name')
            ->orderBy('members.first_name')
            ->orderBy('members.id');
    }

    /**
     * @param  Member  $row
     */
    protected function mapRow(Model $row): array
    {
        $present = (int) $row->getAttribute('present');
        $absent = (int) $row->getAttribute('absent');

        return [
            'chapter' => $row->chapter->name,
            'member_no' => $row->member_no,
            'member' => "{$row->last_name}, {$row->first_name}",
            'present' => $present,
            'excused' => (int) $row->getAttribute('excused'),
            'absent' => $absent,
            'rate' => $this->rate($present, $absent),
            'events' => (int) $row->getAttribute('events'),
        ];
    }

    /**
     * Count of a member's marks with the given status, at club meetings or at district/region events, in the period.
     */
    private function marks(bool $clubMeetings, AttendanceStatus $status): QueryBuilder
    {
        return DB::table('meeting_attendances')
            ->join('meetings', 'meetings.id', '=', 'meeting_attendances.meeting_id')
            ->selectRaw('COUNT(*)')
            ->whereColumn('meeting_attendances.member_id', 'members.id')
            ->where('meeting_attendances.status', $status->value)
            ->when(
                $clubMeetings,
                fn (QueryBuilder $query) => $query->where('meetings.level', JurisdictionLevel::Club->value),
                fn (QueryBuilder $query) => $query->where('meetings.level', '!=', JurisdictionLevel::Club->value),
            )
            ->whereDate('meetings.held_on', '>=', $this->from()->toDateString())
            ->whereDate('meetings.held_on', '<=', $this->to()->toDateString());
    }

    private function rate(int $present, int $absent): string
    {
        return $present + $absent === 0 ? '—' : round($present * 100 / ($present + $absent)).'%';
    }

    private function from(): Carbon
    {
        return Carbon::parse($this->filter('from') ?? now()->startOfYear()->toDateString());
    }

    private function to(): Carbon
    {
        return Carbon::parse($this->filter('to') ?? now()->toDateString());
    }
}
