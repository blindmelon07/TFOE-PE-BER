import { Head, useForm } from '@inertiajs/react';
import { BillingBreakdown } from '@/components/billing-breakdown';
import type { FormEvent } from 'react';
import { StatusBadge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardHeader, EmptyState, PageHeader } from '@/components/ui/card';
import { Checkbox, InputError } from '@/components/ui/form';
import { Table, Td, Th, Tr } from '@/components/ui/table';
import { date, money } from '@/lib/format';
import { checkout } from '@/routes/portal';
import type { Billing } from '@/types';

type Props = {
    outstanding: Billing[];
    history: Billing[];
    onlinePaymentsEnabled: boolean;
    minimumAmount: number;
};

export default function PortalBillings({
    outstanding,
    history,
    onlinePaymentsEnabled,
    minimumAmount,
}: Props) {
    const form = useForm<{ billing_ids: number[] }>({
        billing_ids: outstanding.map((billing) => billing.id),
    });
    const selected = outstanding.filter((billing) =>
        form.data.billing_ids.includes(billing.id),
    );
    const total = selected.reduce((sum, billing) => sum + billing.balance, 0);
    const errors = form.errors as Record<string, string | undefined>;

    const toggle = (id: number) =>
        form.setData(
            'billing_ids',
            form.data.billing_ids.includes(id)
                ? form.data.billing_ids.filter((value) => value !== id)
                : [...form.data.billing_ids, id],
        );

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(checkout.url());
    };

    return (
        <>
            <Head title="Dues & Payments" />
            <PageHeader
                title="Dues & payments"
                description="Select the dues you want to settle, then pay securely through PayMongo."
            />

            <form onSubmit={submit}>
                <Card>
                    <CardHeader title="Outstanding dues" />
                    {outstanding.length === 0 ? (
                        <EmptyState
                            title="You have no outstanding dues"
                            description="Thank you for keeping your membership up to date."
                        />
                    ) : (
                        <>
                            <Table>
                                <thead>
                                    <tr>
                                        <Th className="w-10">
                                            <Checkbox
                                                aria-label="Select all"
                                                checked={
                                                    selected.length ===
                                                    outstanding.length
                                                }
                                                onChange={(event) =>
                                                    form.setData(
                                                        'billing_ids',
                                                        event.target.checked
                                                            ? outstanding.map(
                                                                  (billing) =>
                                                                      billing.id,
                                                              )
                                                            : [],
                                                    )
                                                }
                                            />
                                        </Th>
                                        <Th>Description</Th>
                                        <Th>Due date</Th>
                                        <Th>Status</Th>
                                        <Th className="text-right">Balance</Th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {outstanding.map((billing) => {
                                        const overdue =
                                            billing.due_date !== null &&
                                            new Date(billing.due_date) <
                                                new Date(
                                                    new Date().toDateString(),
                                                );

                                        return (
                                            <Tr
                                                key={billing.id}
                                                className="cursor-pointer"
                                                onClick={() =>
                                                    toggle(billing.id)
                                                }
                                            >
                                                <Td>
                                                    <Checkbox
                                                        aria-label={`Select ${billing.description}`}
                                                        checked={form.data.billing_ids.includes(
                                                            billing.id,
                                                        )}
                                                        onChange={() =>
                                                            toggle(billing.id)
                                                        }
                                                        onClick={(event) =>
                                                            event.stopPropagation()
                                                        }
                                                    />
                                                </Td>
                                                <Td>
                                                    <p className="font-medium">
                                                        {billing.description}
                                                        {billing.period_label && (
                                                            <span className="text-fg-subtle">
                                                                {' '}
                                                                ·{' '}
                                                                {
                                                                    billing.period_label
                                                                }
                                                            </span>
                                                        )}
                                                    </p>
                                                    <p className="font-mono text-xs text-fg-subtle">
                                                        {billing.reference_no}
                                                    </p>
                                                    <BillingBreakdown
                                                        items={billing.items}
                                                    />
                                                </Td>
                                                <Td
                                                    className={
                                                        overdue
                                                            ? 'font-medium text-red-600 dark:text-red-400'
                                                            : undefined
                                                    }
                                                >
                                                    {date(billing.due_date)}
                                                    {overdue && ' (overdue)'}
                                                </Td>
                                                <Td>
                                                    <StatusBadge
                                                        status={billing.status}
                                                    />
                                                </Td>
                                                <Td className="text-right font-medium tabular-nums">
                                                    {money(billing.balance)}
                                                </Td>
                                            </Tr>
                                        );
                                    })}
                                </tbody>
                            </Table>
                            <div className="flex flex-wrap items-center justify-between gap-4 p-5">
                                <div>
                                    <p className="text-sm text-fg-muted">
                                        {selected.length} selected · Total{' '}
                                        <span className="text-lg font-semibold text-fg tabular-nums">
                                            {money(total)}
                                        </span>
                                    </p>
                                    <InputError message={errors.billing_ids} />
                                    {!onlinePaymentsEnabled && (
                                        <p className="text-sm text-amber-700 dark:text-amber-300">
                                            Online payments are not available
                                            yet. Please pay your treasurer
                                            directly.
                                        </p>
                                    )}
                                </div>
                                <Button
                                    type="submit"
                                    loading={form.processing}
                                    disabled={
                                        !onlinePaymentsEnabled ||
                                        total < minimumAmount
                                    }
                                >
                                    Pay {money(total)} online
                                </Button>
                            </div>
                            <p className="border-t border-line px-5 py-3 text-xs text-fg-subtle">
                                You will be redirected to PayMongo&apos;s secure
                                checkout page. Accepted: GCash, Maya,
                                credit/debit card, QRPh. Your official receipt
                                is emailed once the payment is confirmed.
                            </p>
                        </>
                    )}
                </Card>
            </form>

            {history.length > 0 && (
                <Card className="mt-6">
                    <CardHeader title="Settled dues" />
                    <Table>
                        <thead>
                            <tr>
                                <Th>Description</Th>
                                <Th>Due date</Th>
                                <Th>Status</Th>
                                <Th className="text-right">Amount</Th>
                            </tr>
                        </thead>
                        <tbody>
                            {history.map((billing) => (
                                <Tr key={billing.id}>
                                    <Td>
                                        {billing.description}
                                        {billing.period_label && (
                                            <span className="text-fg-subtle">
                                                {' '}
                                                · {billing.period_label}
                                            </span>
                                        )}
                                        <BillingBreakdown
                                            items={billing.items}
                                        />
                                    </Td>
                                    <Td>{date(billing.due_date)}</Td>
                                    <Td>
                                        <StatusBadge status={billing.status} />
                                    </Td>
                                    <Td className="text-right tabular-nums">
                                        {money(billing.amount)}
                                    </Td>
                                </Tr>
                            ))}
                        </tbody>
                    </Table>
                </Card>
            )}
        </>
    );
}
