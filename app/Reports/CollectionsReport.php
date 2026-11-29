<?php

namespace App\Reports;

use App\Enums\PaymentChannel;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CollectionsReport extends Report
{
    public function isFinancial(): bool
    {
        return true;
    }

    public function title(): string
    {
        return 'Collections Report';
    }

    public function description(): string
    {
        return 'Settled payments for a date range, with totals per payment method.';
    }

    public function columns(): array
    {
        return [
            ['key' => 'paid_at', 'label' => 'Date Paid', 'format' => 'datetime'],
            ['key' => 'or_number', 'label' => 'OR No.'],
            ['key' => 'reference_no', 'label' => 'Reference'],
            ['key' => 'member_no', 'label' => 'Member No.'],
            ['key' => 'member', 'label' => 'Member'],
            ['key' => 'chapter', 'label' => 'Chapter'],
            ['key' => 'method', 'label' => 'Method'],
            ['key' => 'channel', 'label' => 'Channel'],
            ['key' => 'amount', 'label' => 'Amount', 'format' => 'money', 'align' => 'right'],
        ];
    }

    public function filterFields(): array
    {
        return [
            ['name' => 'from', 'label' => 'From', 'type' => 'date'],
            ['name' => 'to', 'label' => 'To', 'type' => 'date'],
            ['name' => 'chapter_id', 'label' => 'Chapter', 'type' => 'select', 'options' => ReportOptions::chapters()],
            ['name' => 'method', 'label' => 'Method', 'type' => 'select', 'options' => PaymentMethod::options()],
            ['name' => 'channel', 'label' => 'Channel', 'type' => 'select', 'options' => PaymentChannel::options()],
        ];
    }

    public function summary(): array
    {
        $totals = $this->baseQuery()
            ->toBase()
            ->selectRaw('method, COUNT(*) as count, SUM(amount) as total')
            ->groupBy('method')
            ->get();

        $summary = [
            ['label' => 'Total collected', 'value' => (int) $totals->sum('total'), 'format' => 'money'],
            ['label' => 'Transactions', 'value' => (int) $totals->sum('count'), 'format' => 'number'],
        ];

        foreach ($totals as $row) {
            $summary[] = [
                'label' => PaymentMethod::tryFrom((string) $row->method)?->label() ?? 'Unspecified',
                'value' => (int) $row->total,
                'format' => 'money',
            ];
        }

        return $summary;
    }

    /**
     * @return Builder<Payment>
     */
    protected function query(): Builder
    {
        return $this->baseQuery()
            ->with('member:id,member_no,first_name,last_name,chapter_id', 'member.chapter:id,name')
            ->orderBy('paid_at')
            ->orderBy('id');
    }

    /**
     * @return Builder<Payment>
     */
    private function baseQuery(): Builder
    {
        $from = $this->filter('from') ?? now()->startOfMonth()->toDateString();
        $to = $this->filter('to') ?? now()->toDateString();

        return Payment::query()
            ->where('status', PaymentStatus::Paid)
            ->where('paid_at', '>=', now()->parse($from)->startOfDay())
            ->where('paid_at', '<=', now()->parse($to)->endOfDay())
            ->when($this->filter('method'), fn (Builder $query, mixed $method) => $query->where('method', $method))
            ->when($this->filter('channel'), fn (Builder $query, mixed $channel) => $query->where('channel', $channel))
            ->when($this->filter('chapter_id'), fn (Builder $query, mixed $id) => $query->whereHas('member', fn (Builder $member) => $member->where('chapter_id', $id)));
    }

    public function filterSummary(): string
    {
        $this->filters['from'] ??= now()->startOfMonth()->toDateString();
        $this->filters['to'] ??= now()->toDateString();

        return parent::filterSummary();
    }

    /**
     * @param  Payment  $row
     */
    protected function mapRow(Model $row): array
    {
        return [
            'paid_at' => $row->paid_at?->toDateTimeString(),
            'or_number' => $row->or_number,
            'reference_no' => $row->reference_no,
            'member_no' => $row->member->member_no,
            'member' => "{$row->member->last_name}, {$row->member->first_name}",
            'chapter' => $row->member->chapter->name,
            'method' => $row->method?->label(),
            'channel' => $row->channel->label(),
            'amount' => $row->amount,
        ];
    }
}
