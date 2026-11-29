<?php

namespace App\Reports;

use App\Enums\PaymentChannel;
use App\Enums\PaymentStatus;
use App\Enums\RemittanceStatus;
use App\Enums\RemittanceType;
use App\Models\Chapter;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * Per club: what is owed up the chain from cash collections and how much of it has been remitted,
 * and what is owed down to the club from online payments and how much it has received.
 */
class RemittanceStatusReport extends Report
{
    public function isFinancial(): bool
    {
        return true;
    }

    public function title(): string
    {
        return 'Remittance Status by Club';
    }

    public function description(): string
    {
        return 'District and regional shares owed and remitted per club, and club shares of online payments received.';
    }

    public function columns(): array
    {
        return [
            ['key' => 'district', 'label' => 'District'],
            ['key' => 'club', 'label' => 'Club'],
            ['key' => 'cash_collected', 'label' => 'Cash Collected', 'format' => 'money', 'align' => 'right'],
            ['key' => 'owed_up', 'label' => 'Shares Owed Up', 'format' => 'money', 'align' => 'right'],
            ['key' => 'remitted_up', 'label' => 'Remitted (Confirmed)', 'format' => 'money', 'align' => 'right'],
            ['key' => 'pending_up', 'label' => 'Awaiting Confirmation', 'format' => 'money', 'align' => 'right'],
            ['key' => 'unremitted_up', 'label' => 'Not Yet Remitted', 'format' => 'money', 'align' => 'right'],
            ['key' => 'online_collected', 'label' => 'Online Collected', 'format' => 'money', 'align' => 'right'],
            ['key' => 'owed_down', 'label' => 'Club Share Owed Down', 'format' => 'money', 'align' => 'right'],
            ['key' => 'received_down', 'label' => 'Received by Club', 'format' => 'money', 'align' => 'right'],
        ];
    }

    public function filterFields(): array
    {
        return [
            ['name' => 'from', 'label' => 'Paid from', 'type' => 'date'],
            ['name' => 'to', 'label' => 'Paid to', 'type' => 'date'],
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
        $rows = $this->query()->get()->map(fn (Model $row): array => $this->mapRow($row));

        return [
            ['label' => 'Shares owed up', 'value' => (int) $rows->sum('owed_up'), 'format' => 'money'],
            ['label' => 'Remitted (confirmed)', 'value' => (int) $rows->sum('remitted_up'), 'format' => 'money'],
            ['label' => 'Awaiting confirmation', 'value' => (int) $rows->sum('pending_up'), 'format' => 'money'],
            ['label' => 'Not yet remitted', 'value' => (int) $rows->sum('unremitted_up'), 'format' => 'money'],
            ['label' => 'Club shares owed down', 'value' => (int) $rows->sum('owed_down'), 'format' => 'money'],
            ['label' => 'Received by clubs', 'value' => (int) $rows->sum('received_down'), 'format' => 'money'],
        ];
    }

    /**
     * @return Builder<Chapter>
     */
    protected function query(): Builder
    {
        $club = fn (QueryBuilder $query): QueryBuilder => $query->whereColumn('members.chapter_id', 'chapters.id');

        return $this->applyOrgFilters(Chapter::query(), 'chapters.id')
            ->leftJoin('districts', 'districts.id', '=', 'chapters.district_id')
            ->select('chapters.id', 'chapters.name', 'districts.name as district_name')
            ->selectSub($club($this->payments(PaymentChannel::Manual, 'SUM(payments.amount)')), 'cash_collected')
            ->selectSub($club($this->paymentItems(PaymentChannel::Manual, RemittanceType::ClubToDistrict)), 'owed_up')
            ->selectSub($club($this->remitted(RemittanceType::ClubToDistrict, RemittanceStatus::Confirmed)), 'remitted_up')
            ->selectSub($club($this->remitted(RemittanceType::ClubToDistrict, RemittanceStatus::Submitted)), 'pending_up')
            ->selectSub($club($this->payments(PaymentChannel::Online, 'SUM(payments.amount)')), 'online_collected')
            ->selectSub($club($this->paymentItems(PaymentChannel::Online, RemittanceType::DistrictToClub)), 'owed_down')
            ->selectSub($club($this->remitted(RemittanceType::DistrictToClub, RemittanceStatus::Confirmed)), 'received_down')
            ->orderBy('districts.name')
            ->orderBy('chapters.name')
            ->orderBy('chapters.id');
    }

    protected function mapRow(Model $row): array
    {
        $owedUp = (int) $row->getAttribute('owed_up');
        $remittedUp = (int) $row->getAttribute('remitted_up');
        $pendingUp = (int) $row->getAttribute('pending_up');

        return [
            'district' => $row->getAttribute('district_name') ?? '—',
            'club' => $row->getAttribute('name'),
            'cash_collected' => (int) $row->getAttribute('cash_collected'),
            'owed_up' => $owedUp,
            'remitted_up' => $remittedUp,
            'pending_up' => $pendingUp,
            'unremitted_up' => max(0, $owedUp - $remittedUp - $pendingUp),
            'online_collected' => (int) $row->getAttribute('online_collected'),
            'owed_down' => (int) $row->getAttribute('owed_down'),
            'received_down' => (int) $row->getAttribute('received_down'),
        ];
    }

    private function payments(PaymentChannel $channel, string $aggregate): QueryBuilder
    {
        return $this->paidInPeriod(DB::table('payments'), $channel)
            ->join('members', 'members.id', '=', 'payments.member_id')
            ->selectRaw("COALESCE({$aggregate}, 0)");
    }

    /**
     * Total of a leg's share over the club's paid payments in the period.
     */
    private function paymentItems(PaymentChannel $channel, RemittanceType $type): QueryBuilder
    {
        return $this->paidInPeriod(DB::table('payment_items')->join('payments', 'payments.id', '=', 'payment_items.payment_id'), $channel)
            ->join('members', 'members.id', '=', 'payments.member_id')
            ->selectRaw("COALESCE(SUM({$type->shareExpression()}), 0)");
    }

    /**
     * Amount of the club's payments in the period covered by remittances of a leg in the given status.
     */
    private function remitted(RemittanceType $type, RemittanceStatus $status): QueryBuilder
    {
        return $this->paidInPeriod(DB::table('remittance_payment')->join('payments', 'payments.id', '=', 'remittance_payment.payment_id'), $type->channels()[0])
            ->join('remittances', 'remittances.id', '=', 'remittance_payment.remittance_id')
            ->join('members', 'members.id', '=', 'payments.member_id')
            ->where('remittance_payment.type', $type->value)
            ->where('remittance_payment.active', true)
            ->where('remittances.status', $status->value)
            ->selectRaw('COALESCE(SUM(remittance_payment.amount), 0)');
    }

    private function paidInPeriod(QueryBuilder $query, PaymentChannel $channel): QueryBuilder
    {
        return $query
            ->where('payments.status', PaymentStatus::Paid->value)
            ->where('payments.channel', $channel->value)
            ->where('payments.paid_at', '>=', $this->from()->startOfDay())
            ->where('payments.paid_at', '<=', $this->to()->endOfDay());
    }

    private function from(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->filter('from') ?? now()->startOfYear()->toDateString());
    }

    private function to(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->filter('to') ?? now()->toDateString());
    }
}
