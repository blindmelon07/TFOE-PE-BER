<?php

namespace App\Reports;

use App\Enums\MemberStatus;
use App\Models\Member;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class MemberMasterlistReport extends Report
{
    public function title(): string
    {
        return 'Member Masterlist';
    }

    public function description(): string
    {
        return 'All members with chapter, batch, status, and contact details.';
    }

    public function columns(): array
    {
        return [
            ['key' => 'member_no', 'label' => 'Member No.'],
            ['key' => 'name', 'label' => 'Name'],
            ['key' => 'chapter', 'label' => 'Chapter'],
            ['key' => 'batch', 'label' => 'Batch'],
            ['key' => 'status', 'label' => 'Status'],
            ['key' => 'initiated_at', 'label' => 'Initiated', 'format' => 'date'],
            ['key' => 'mobile', 'label' => 'Mobile'],
            ['key' => 'email', 'label' => 'Email'],
        ];
    }

    public function filterFields(): array
    {
        return [
            ['name' => 'search', 'label' => 'Search', 'type' => 'text'],
            ['name' => 'chapter_id', 'label' => 'Chapter', 'type' => 'select', 'options' => ReportOptions::chapters()],
            ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => MemberStatus::options()],
            ['name' => 'batch', 'label' => 'Batch', 'type' => 'text'],
            ['name' => 'initiated_from', 'label' => 'Initiated from', 'type' => 'date'],
            ['name' => 'initiated_to', 'label' => 'Initiated to', 'type' => 'date'],
        ];
    }

    public function summary(): array
    {
        $counts = $this->baseQuery()->toBase()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        return [
            ['label' => 'Total members', 'value' => (int) $counts->sum(), 'format' => 'number'],
            ['label' => 'Active', 'value' => (int) ($counts[MemberStatus::Active->value] ?? 0), 'format' => 'number'],
            ['label' => 'Inactive / Suspended', 'value' => (int) (($counts[MemberStatus::Inactive->value] ?? 0) + ($counts[MemberStatus::Suspended->value] ?? 0)), 'format' => 'number'],
            ['label' => 'Alumni', 'value' => (int) ($counts[MemberStatus::Alumni->value] ?? 0), 'format' => 'number'],
        ];
    }

    /**
     * @return Builder<Member>
     */
    protected function query(): Builder
    {
        return $this->baseQuery()
            ->with('chapter:id,name')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->orderBy('id');
    }

    /**
     * @return Builder<Member>
     */
    private function baseQuery(): Builder
    {
        return Member::query()
            ->search($this->filter('search'))
            ->when($this->filter('chapter_id'), fn (Builder $query, mixed $id) => $query->where('chapter_id', $id))
            ->when($this->filter('status'), fn (Builder $query, mixed $status) => $query->where('status', $status))
            ->when($this->filter('batch'), fn (Builder $query, mixed $batch) => $query->where('batch_name', 'like', "%{$batch}%"))
            ->when($this->filter('initiated_from'), fn (Builder $query, mixed $date) => $query->whereDate('initiated_at', '>=', $date))
            ->when($this->filter('initiated_to'), fn (Builder $query, mixed $date) => $query->whereDate('initiated_at', '<=', $date));
    }

    /**
     * @param  Member  $row
     */
    protected function mapRow(Model $row): array
    {
        return [
            'member_no' => $row->member_no,
            'name' => "{$row->last_name}, {$row->first_name}".($row->middle_name ? ' '.mb_substr($row->middle_name, 0, 1).'.' : '').($row->suffix ? " {$row->suffix}" : ''),
            'chapter' => $row->chapter->name,
            'batch' => $row->batch_name,
            'status' => $row->status->label(),
            'initiated_at' => $row->initiated_at?->toDateString(),
            'mobile' => $row->mobile,
            'email' => $row->email,
        ];
    }
}
