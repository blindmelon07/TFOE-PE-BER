<?php

namespace App\Reports;

use App\Models\Chapter;
use App\Services\MembershipGrowthCalculator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Active membership per club at the start and end of a period, with inductions, transfers, reinstatements, and losses.
 *
 * @phpstan-import-type GrowthStats from MembershipGrowthCalculator
 */
class MembershipGrowthReport extends Report
{
    /**
     * @var array<int, GrowthStats>|null
     */
    private ?array $stats = null;

    public function title(): string
    {
        return 'Membership Growth';
    }

    public function description(): string
    {
        return 'Active members per club over a period: new inductions, transfers, reinstatements, and losses.';
    }

    public function columns(): array
    {
        return [
            ['key' => 'district', 'label' => 'District'],
            ['key' => 'chapter', 'label' => 'Club'],
            ['key' => 'active_start', 'label' => 'Active at start', 'format' => 'number', 'align' => 'right'],
            ['key' => 'inducted', 'label' => 'Inducted', 'format' => 'number', 'align' => 'right'],
            ['key' => 'transferred_in', 'label' => 'Transfers in', 'format' => 'number', 'align' => 'right'],
            ['key' => 'transferred_out', 'label' => 'Transfers out', 'format' => 'number', 'align' => 'right'],
            ['key' => 'reinstated', 'label' => 'Reinstated', 'format' => 'number', 'align' => 'right'],
            ['key' => 'lost', 'label' => 'Lost', 'format' => 'number', 'align' => 'right'],
            ['key' => 'active_end', 'label' => 'Active at end', 'format' => 'number', 'align' => 'right'],
            ['key' => 'net', 'label' => 'Net change', 'align' => 'right'],
            ['key' => 'growth', 'label' => 'Growth', 'align' => 'right'],
        ];
    }

    public function filterFields(): array
    {
        return [
            ...$this->orgFilterFields(),
            ['name' => 'from', 'label' => 'From', 'type' => 'date'],
            ['name' => 'to', 'label' => 'To', 'type' => 'date'],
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
        $clubIds = $this->query()->pluck('chapters.id')->all();
        $totals = ['active_start' => 0, 'inducted' => 0, 'transferred_in' => 0, 'transferred_out' => 0, 'reinstated' => 0, 'lost' => 0, 'active_end' => 0];

        foreach ($clubIds as $clubId) {
            foreach ($this->statsFor((int) $clubId) as $key => $value) {
                $totals[$key] += $value;
            }
        }

        return [
            ['label' => 'Active at start', 'value' => $totals['active_start'], 'format' => 'number'],
            ['label' => 'Active at end', 'value' => $totals['active_end'], 'format' => 'number'],
            ['label' => 'New inductions', 'value' => $totals['inducted'], 'format' => 'number'],
            ['label' => 'Lost', 'value' => $totals['lost'], 'format' => 'number'],
            ['label' => 'Net change', 'value' => $this->signed($totals['active_end'] - $totals['active_start']), 'format' => 'text'],
            ['label' => 'Growth', 'value' => $this->growth($totals['active_start'], $totals['active_end']), 'format' => 'text'],
        ];
    }

    /**
     * The clubs in the report: the officer's jurisdiction (the Chapter scope) narrowed by the filters.
     *
     * @return Builder<Chapter>
     */
    protected function query(): Builder
    {
        return $this->applyOrgFilters(Chapter::query(), 'chapters.id')
            ->leftJoin('districts', 'districts.id', '=', 'chapters.district_id')
            ->select('chapters.id', 'chapters.name', 'districts.name as district_name')
            ->orderBy('districts.name')
            ->orderBy('chapters.name')
            ->orderBy('chapters.id');
    }

    /**
     * @param  Chapter  $row
     */
    protected function mapRow(Model $row): array
    {
        $stats = $this->statsFor($row->id);

        return [
            'district' => $row->getAttribute('district_name') ?? '—',
            'chapter' => $row->name,
            ...$stats,
            'net' => $this->signed($stats['active_end'] - $stats['active_start']),
            'growth' => $this->growth($stats['active_start'], $stats['active_end']),
        ];
    }

    /**
     * @return GrowthStats
     */
    private function statsFor(int $clubId): array
    {
        $this->stats ??= app(MembershipGrowthCalculator::class)->forPeriod($this->from(), $this->to());

        return $this->stats[$clubId] ?? ['active_start' => 0, 'inducted' => 0, 'transferred_in' => 0, 'transferred_out' => 0, 'reinstated' => 0, 'lost' => 0, 'active_end' => 0];
    }

    private function signed(int $value): string
    {
        return $value > 0 ? "+{$value}" : (string) $value;
    }

    private function growth(int $start, int $end): string
    {
        if ($start === 0) {
            return $end > 0 ? 'New' : '—';
        }

        $percent = round(($end - $start) * 100 / $start, 1);

        return ($percent > 0 ? '+' : '').$percent.'%';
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
