<?php

namespace App\Reports;

use App\Enums\BillingStatus;
use App\Enums\MemberStatus;
use App\Enums\PaymentStatus;
use App\Models\Chapter;
use App\Models\District;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * Collections and outstanding balances rolled up per club or per district.
 */
class CollectionsSummaryReport extends Report
{
    public function isFinancial(): bool
    {
        return true;
    }

    public function title(): string
    {
        return $this->groupsByDistrict() ? 'Collections Summary by District' : 'Collections Summary by Club';
    }

    public function description(): string
    {
        return 'Amount collected for a date range and current outstanding balances, per club or per district.';
    }

    public function columns(): array
    {
        return [
            ['key' => 'district', 'label' => 'District'],
            $this->groupsByDistrict()
                ? ['key' => 'clubs', 'label' => 'Clubs', 'format' => 'number', 'align' => 'right']
                : ['key' => 'club', 'label' => 'Club'],
            ['key' => 'active_members', 'label' => 'Active Members', 'format' => 'number', 'align' => 'right'],
            ['key' => 'transactions', 'label' => 'Payments', 'format' => 'number', 'align' => 'right'],
            ['key' => 'collected', 'label' => 'Collected', 'format' => 'money', 'align' => 'right'],
            ['key' => 'outstanding', 'label' => 'Outstanding', 'format' => 'money', 'align' => 'right'],
        ];
    }

    public function filterFields(): array
    {
        return [
            ['name' => 'group_by', 'label' => 'Group by', 'type' => 'select', 'options' => [
                ['value' => 'club', 'label' => 'Club'],
                ['value' => 'district', 'label' => 'District'],
            ]],
            ['name' => 'from', 'label' => 'From', 'type' => 'date'],
            ['name' => 'to', 'label' => 'To', 'type' => 'date'],
            ...$this->orgFilterFields(),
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
        $rows = $this->query()->get();

        return [
            ['label' => 'Total collected', 'value' => (int) $rows->sum('collected'), 'format' => 'money'],
            ['label' => 'Payments', 'value' => (int) $rows->sum('transactions'), 'format' => 'number'],
            ['label' => 'Total outstanding', 'value' => (int) $rows->sum('outstanding'), 'format' => 'money'],
            ['label' => 'Active members', 'value' => (int) $rows->sum('active_members'), 'format' => 'number'],
        ];
    }

    /**
     * @return Builder<Chapter>|Builder<District>
     */
    protected function query(): Builder
    {
        return $this->groupsByDistrict() ? $this->districtQuery() : $this->clubQuery();
    }

    protected function mapRow(Model $row): array
    {
        return [
            'district' => $row instanceof District ? $row->name : ($row->getAttribute('district_name') ?? '—'),
            'clubs' => (int) $row->getAttribute('clubs'),
            'club' => $row instanceof Chapter ? $row->name : null,
            'active_members' => (int) $row->getAttribute('active_members'),
            'transactions' => (int) $row->getAttribute('transactions'),
            'collected' => (int) $row->getAttribute('collected'),
            'outstanding' => (int) $row->getAttribute('outstanding'),
        ];
    }

    /**
     * @return Builder<Chapter>
     */
    private function clubQuery(): Builder
    {
        return Chapter::query()
            ->leftJoin('districts', 'districts.id', '=', 'chapters.district_id')
            ->whereIn('chapters.id', $this->includedClubIds())
            ->select('chapters.id', 'chapters.name', 'districts.name as district_name')
            ->selectSub($this->aggregate($this->activeMembers(), 'COUNT(*)')->whereColumn('members.chapter_id', 'chapters.id'), 'active_members')
            ->selectSub($this->aggregate($this->paidPayments(), 'COUNT(*)', 'payments.chapter_id')->whereColumn('payments.chapter_id', 'chapters.id'), 'transactions')
            ->selectSub($this->aggregate($this->paidPayments(), 'SUM(payments.amount)', 'payments.chapter_id')->whereColumn('payments.chapter_id', 'chapters.id'), 'collected')
            ->selectSub($this->aggregate($this->outstandingBillings(), 'SUM(billings.amount - billings.amount_paid)')->whereColumn('members.chapter_id', 'chapters.id'), 'outstanding')
            ->orderBy('districts.name')
            ->orderBy('chapters.name')
            ->orderBy('chapters.id');
    }

    /**
     * @return Builder<District>
     */
    private function districtQuery(): Builder
    {
        $inDistrict = fn (QueryBuilder $query, string $clubColumn = 'members.chapter_id'): QueryBuilder => $query
            ->join('chapters', 'chapters.id', '=', $clubColumn)
            ->whereColumn('chapters.district_id', 'districts.id');

        return District::query()
            ->whereIn('districts.id', $this->includedClubs()->select('chapters.district_id'))
            ->select('districts.id', 'districts.name')
            ->selectSub(
                DB::table('chapters')->selectRaw('COUNT(*)')->whereColumn('chapters.district_id', 'districts.id')->whereIn('chapters.id', $this->includedClubIds()),
                'clubs',
            )
            ->selectSub($inDistrict($this->aggregate($this->activeMembers(), 'COUNT(*)')), 'active_members')
            ->selectSub($inDistrict($this->aggregate($this->paidPayments(), 'COUNT(*)', 'payments.chapter_id'), 'payments.chapter_id'), 'transactions')
            ->selectSub($inDistrict($this->aggregate($this->paidPayments(), 'SUM(payments.amount)', 'payments.chapter_id'), 'payments.chapter_id'), 'collected')
            ->selectSub($inDistrict($this->aggregate($this->outstandingBillings(), 'SUM(billings.amount - billings.amount_paid)')), 'outstanding')
            ->orderBy('districts.name')
            ->orderBy('districts.id');
    }

    /**
     * Clubs included in the report: the officer's jurisdiction (the Chapter scope) narrowed by the filters.
     *
     * @return Builder<Chapter>
     */
    private function includedClubs(): Builder
    {
        return $this->applyOrgFilters(Chapter::query(), 'chapters.id');
    }

    /**
     * @return Builder<Chapter>
     */
    private function includedClubIds(): Builder
    {
        return $this->includedClubs()->select('chapters.id');
    }

    /**
     * Wrap a subquery in an aggregate that returns 0 instead of null, limited to the included clubs.
     * Payments count under the club that collected them; members and billings under the member's club.
     */
    private function aggregate(QueryBuilder $query, string $expression, string $clubColumn = 'members.chapter_id'): QueryBuilder
    {
        return $query
            ->selectRaw("COALESCE({$expression}, 0)")
            ->whereIn($clubColumn, $this->includedClubIds());
    }

    private function activeMembers(): QueryBuilder
    {
        return DB::table('members')
            ->whereNull('members.deleted_at')
            ->where('members.status', MemberStatus::Active->value);
    }

    private function paidPayments(): QueryBuilder
    {
        return DB::table('payments')
            ->where('payments.status', PaymentStatus::Paid->value)
            ->where('payments.paid_at', '>=', $this->from()->startOfDay())
            ->where('payments.paid_at', '<=', $this->to()->endOfDay());
    }

    private function outstandingBillings(): QueryBuilder
    {
        return DB::table('billings')
            ->join('members', 'members.id', '=', 'billings.member_id')
            ->whereIn('billings.status', array_map(fn (BillingStatus $status): string => $status->value, BillingStatus::outstanding()));
    }

    private function groupsByDistrict(): bool
    {
        return $this->filter('group_by') === 'district';
    }

    private function from(): CarbonImmutable
    {
        return now()->parse($this->filter('from') ?? now()->startOfMonth()->toDateString());
    }

    private function to(): CarbonImmutable
    {
        return now()->parse($this->filter('to') ?? now()->toDateString());
    }
}
