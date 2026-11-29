<?php

namespace App\Reports;

use App\Enums\OfficerPosition;
use App\Models\OfficerTerm;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class OfficersRosterReport extends Report
{
    public function title(): string
    {
        return 'Officers Roster';
    }

    public function description(): string
    {
        return 'Officers per chapter and term.';
    }

    public function columns(): array
    {
        return [
            ['key' => 'chapter', 'label' => 'Chapter'],
            ['key' => 'position', 'label' => 'Position'],
            ['key' => 'member_no', 'label' => 'Member No.'],
            ['key' => 'member', 'label' => 'Name'],
            ['key' => 'term_start', 'label' => 'Term Start', 'format' => 'date'],
            ['key' => 'term_end', 'label' => 'Term End', 'format' => 'date'],
            ['key' => 'mobile', 'label' => 'Mobile'],
        ];
    }

    public function filterFields(): array
    {
        return [
            ['name' => 'chapter_id', 'label' => 'Chapter', 'type' => 'select', 'options' => ReportOptions::chapters()],
            ['name' => 'position', 'label' => 'Position', 'type' => 'select', 'options' => OfficerPosition::options()],
            ['name' => 'current', 'label' => 'Current terms only', 'type' => 'boolean'],
        ];
    }

    /**
     * @return Builder<OfficerTerm>
     */
    protected function query(): Builder
    {
        return OfficerTerm::query()
            ->with(['member:id,member_no,first_name,last_name,mobile', 'chapter:id,name'])
            ->when($this->filter('chapter_id'), fn (Builder $query, mixed $id) => $query->where('chapter_id', $id))
            ->when($this->filter('position'), fn (Builder $query, mixed $position) => $query->where('position', $position))
            ->when(filter_var($this->filter('current'), FILTER_VALIDATE_BOOLEAN), fn (Builder $query) => $query->current())
            ->orderBy('chapter_id')
            ->orderByDesc('term_start')
            ->orderBy('id');
    }

    /**
     * @param  OfficerTerm  $row
     */
    protected function mapRow(Model $row): array
    {
        return [
            'chapter' => $row->chapter->name,
            'position' => $row->position->label(),
            'member_no' => $row->member->member_no,
            'member' => "{$row->member->last_name}, {$row->member->first_name}",
            'term_start' => $row->term_start->toDateString(),
            'term_end' => $row->term_end?->toDateString(),
            'mobile' => $row->member->mobile,
        ];
    }
}
