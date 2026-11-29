<?php

namespace App\Reports;

use App\Enums\BillingStatus;
use App\Models\Billing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Outstanding balances per member, bucketed by how long they are overdue.
 */
class AgingReport extends Report
{
    public function isFinancial(): bool
    {
        return true;
    }

    public function title(): string
    {
        return 'Outstanding Balances (Aging)';
    }

    public function description(): string
    {
        return 'Unpaid balances per member grouped by days overdue as of today.';
    }

    public function columns(): array
    {
        return [
            ['key' => 'member_no', 'label' => 'Member No.'],
            ['key' => 'member', 'label' => 'Member'],
            ['key' => 'current', 'label' => 'Not yet due', 'format' => 'money', 'align' => 'right'],
            ['key' => 'd1_30', 'label' => '1–30 days', 'format' => 'money', 'align' => 'right'],
            ['key' => 'd31_60', 'label' => '31–60 days', 'format' => 'money', 'align' => 'right'],
            ['key' => 'd61_90', 'label' => '61–90 days', 'format' => 'money', 'align' => 'right'],
            ['key' => 'd90_plus', 'label' => 'Over 90 days', 'format' => 'money', 'align' => 'right'],
            ['key' => 'total', 'label' => 'Total', 'format' => 'money', 'align' => 'right'],
        ];
    }

    public function filterFields(): array
    {
        return [
            ['name' => 'chapter_id', 'label' => 'Chapter', 'type' => 'select', 'options' => ReportOptions::chapters()],
        ];
    }

    public function summary(): array
    {
        $totals = $this->bucketQuery()->toBase()->first();

        return [
            ['label' => 'Total outstanding', 'value' => (int) ($totals->total ?? 0), 'format' => 'money'],
            ['label' => 'Not yet due', 'value' => (int) ($totals->current ?? 0), 'format' => 'money'],
            ['label' => '1–30 days', 'value' => (int) ($totals->d1_30 ?? 0), 'format' => 'money'],
            ['label' => '31–60 days', 'value' => (int) ($totals->d31_60 ?? 0), 'format' => 'money'],
            ['label' => '61–90 days', 'value' => (int) ($totals->d61_90 ?? 0), 'format' => 'money'],
            ['label' => 'Over 90 days', 'value' => (int) ($totals->d90_plus ?? 0), 'format' => 'money'],
        ];
    }

    /**
     * @return Builder<Billing>
     */
    protected function query(): Builder
    {
        return $this->bucketQuery()
            ->join('members', 'members.id', '=', 'billings.member_id')
            ->addSelect(['billings.member_id', 'members.member_no', 'members.first_name', 'members.last_name'])
            ->groupBy('billings.member_id', 'members.member_no', 'members.first_name', 'members.last_name')
            ->orderByDesc('total')
            ->orderBy('members.member_no');
    }

    /**
     * @return Builder<Billing>
     */
    private function bucketQuery(): Builder
    {
        $today = now()->toDateString();
        $d30 = now()->subDays(30)->toDateString();
        $d60 = now()->subDays(60)->toDateString();
        $d90 = now()->subDays(90)->toDateString();
        $balance = '(billings.amount - billings.amount_paid)';

        return Billing::query()
            ->whereIn('billings.status', array_map(fn (BillingStatus $status): string => $status->value, BillingStatus::outstanding()))
            ->when($this->filter('chapter_id'), fn (Builder $query, mixed $id) => $query->whereHas('member', fn (Builder $member) => $member->where('chapter_id', $id)))
            ->selectRaw("SUM(CASE WHEN billings.due_date IS NULL OR billings.due_date >= ? THEN {$balance} ELSE 0 END) as current", [$today])
            ->selectRaw("SUM(CASE WHEN billings.due_date < ? AND billings.due_date >= ? THEN {$balance} ELSE 0 END) as d1_30", [$today, $d30])
            ->selectRaw("SUM(CASE WHEN billings.due_date < ? AND billings.due_date >= ? THEN {$balance} ELSE 0 END) as d31_60", [$d30, $d60])
            ->selectRaw("SUM(CASE WHEN billings.due_date < ? AND billings.due_date >= ? THEN {$balance} ELSE 0 END) as d61_90", [$d60, $d90])
            ->selectRaw("SUM(CASE WHEN billings.due_date < ? THEN {$balance} ELSE 0 END) as d90_plus", [$d90])
            ->selectRaw("SUM({$balance}) as total");
    }

    protected function mapRow(Model $row): array
    {
        return [
            'member_no' => $row->getAttribute('member_no'),
            'member' => $row->getAttribute('last_name').', '.$row->getAttribute('first_name'),
            'current' => (int) $row->getAttribute('current'),
            'd1_30' => (int) $row->getAttribute('d1_30'),
            'd31_60' => (int) $row->getAttribute('d31_60'),
            'd61_90' => (int) $row->getAttribute('d61_90'),
            'd90_plus' => (int) $row->getAttribute('d90_plus'),
            'total' => (int) $row->getAttribute('total'),
        ];
    }
}
