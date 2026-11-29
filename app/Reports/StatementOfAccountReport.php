<?php

namespace App\Reports;

use App\Enums\BillingStatus;
use App\Enums\PaymentStatus;
use App\Models\Billing;
use App\Models\Member;
use App\Models\Payment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator as Paginator;
use Illuminate\Pagination\Paginator as BasePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Enumerable;

/**
 * Ledger of charges and payments for one member with a running balance.
 *
 * @phpstan-type LedgerEntry array{date: string|null, reference: string, particulars: string, charge: int, payment: int, balance: int}
 */
class StatementOfAccountReport extends Report
{
    /**
     * @var Collection<int, LedgerEntry>|null
     */
    private ?Collection $ledger = null;

    public function title(): string
    {
        $member = $this->member();

        return $member ? "Statement of Account — {$member->full_name}" : 'Statement of Account';
    }

    public function description(): string
    {
        return 'Charges and payments of a member with a running balance.';
    }

    public function columns(): array
    {
        return [
            ['key' => 'date', 'label' => 'Date', 'format' => 'date'],
            ['key' => 'reference', 'label' => 'Reference'],
            ['key' => 'particulars', 'label' => 'Particulars'],
            ['key' => 'charge', 'label' => 'Charges', 'format' => 'money', 'align' => 'right'],
            ['key' => 'payment', 'label' => 'Payments', 'format' => 'money', 'align' => 'right'],
            ['key' => 'balance', 'label' => 'Balance', 'format' => 'money', 'align' => 'right'],
        ];
    }

    public function filterFields(): array
    {
        return [
            ['name' => 'member_id', 'label' => 'Member', 'type' => 'member', 'required' => true],
            ['name' => 'from', 'label' => 'From', 'type' => 'date'],
            ['name' => 'to', 'label' => 'To', 'type' => 'date'],
        ];
    }

    public function filterSummary(): string
    {
        $member = $this->member();
        $parts = $member ? ["Member: {$member->member_no} {$member->full_name}"] : [];

        foreach (['from' => 'From', 'to' => 'To'] as $key => $label) {
            if ($this->filter($key)) {
                $parts[] = "{$label}: {$this->filter($key)}";
            }
        }

        return implode(' · ', $parts);
    }

    public function summary(): array
    {
        if (! $this->isReady()) {
            return [];
        }

        $ledger = $this->ledger();

        return [
            ['label' => 'Total charges', 'value' => (int) $ledger->sum('charge'), 'format' => 'money'],
            ['label' => 'Total payments', 'value' => (int) $ledger->sum('payment'), 'format' => 'money'],
            ['label' => 'Ending balance', 'value' => (int) ($ledger->last()['balance'] ?? 0), 'format' => 'money'],
        ];
    }

    public function paginate(int $perPage = 25): LengthAwarePaginator
    {
        $rows = $this->isReady() ? $this->ledger() : collect();
        $page = BasePaginator::resolveCurrentPage();

        return (new Paginator($rows->forPage($page, $perPage)->values(), $rows->count(), $perPage, $page, [
            'path' => BasePaginator::resolveCurrentPath(),
        ]))->withQueryString();
    }

    public function rows(): Enumerable
    {
        return $this->isReady() ? $this->ledger() : collect();
    }

    public function member(): ?Member
    {
        $id = $this->filter('member_id');

        return is_numeric($id) ? Member::query()->find((int) $id) : null;
    }

    /**
     * @return Collection<int, LedgerEntry>
     */
    private function ledger(): Collection
    {
        if ($this->ledger !== null) {
            return $this->ledger;
        }

        $memberId = (int) $this->filter('member_id');
        $from = $this->filter('from');
        $to = $this->filter('to');

        $charges = Billing::query()
            ->where('member_id', $memberId)
            ->whereNotIn('status', [BillingStatus::Cancelled])
            ->get()
            ->map(fn (Billing $billing): array => [
                'sort' => $billing->created_at?->toDateTimeString(),
                'date' => $billing->created_at?->toDateString(),
                'reference' => $billing->reference_no,
                'particulars' => trim($billing->description.' '.($billing->period_label ? "({$billing->period_label})" : '').($billing->status === BillingStatus::Waived ? ' — waived' : '')),
                'charge' => $billing->status === BillingStatus::Waived ? 0 : $billing->amount,
                'payment' => 0,
            ]);

        $payments = Payment::query()
            ->where('member_id', $memberId)
            ->where('status', PaymentStatus::Paid)
            ->get()
            ->map(fn (Payment $payment): array => [
                'sort' => $payment->paid_at?->toDateTimeString(),
                'date' => $payment->paid_at?->toDateString(),
                'reference' => $payment->or_number ?? $payment->reference_no,
                'particulars' => 'Payment — '.($payment->method?->label() ?? $payment->channel->label()),
                'charge' => 0,
                'payment' => $payment->amount,
            ]);

        $balance = 0;
        $opening = 0;
        $entries = [];

        foreach ($charges->concat($payments)->sortBy('sort')->values() as $entry) {
            $balance += $entry['charge'] - $entry['payment'];

            if ($from && $entry['date'] < $from) {
                $opening = $balance;

                continue;
            }

            if ($to && $entry['date'] > $to) {
                continue;
            }

            $entries[] = [
                'date' => $entry['date'],
                'reference' => $entry['reference'],
                'particulars' => $entry['particulars'],
                'charge' => $entry['charge'],
                'payment' => $entry['payment'],
                'balance' => $balance,
            ];
        }

        if ($from) {
            array_unshift($entries, [
                'date' => (string) $from, 'reference' => '', 'particulars' => 'Opening balance',
                'charge' => 0, 'payment' => 0, 'balance' => $opening,
            ]);
        }

        return $this->ledger = collect($entries);
    }

    /**
     * Not used: the ledger is assembled in memory from two sources.
     *
     * @return Builder<Billing>
     */
    protected function query(): Builder
    {
        return Billing::query()->whereRaw('1 = 0');
    }

    protected function mapRow(Model $row): array
    {
        return [];
    }
}
