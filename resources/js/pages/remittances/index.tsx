import { Head, Link } from '@inertiajs/react';
import { FilterBar } from '@/components/filter-bar';
import { StatusBadge } from '@/components/ui/badge';
import { LinkButton } from '@/components/ui/button';
import {
    Card,
    CardHeader,
    EmptyState,
    PageHeader,
    Skeleton,
} from '@/components/ui/card';
import { Pagination, Table, Td, Th, Tr } from '@/components/ui/table';
import { date, money, number } from '@/lib/format';
import { cn } from '@/lib/utils';
import { create, index, show } from '@/routes/remittances';
import type {
    Option,
    Paginated,
    PendingRemittance,
    RemittanceSummary,
} from '@/types';

type Props = {
    remittances: Paginated<RemittanceSummary>;
    filters: Record<string, string>;
    statuses: Option[];
    types: Option[];
    hasBoxes: boolean;
    awaitingConfirmation: number;
    canRemit: boolean;
    pending?: PendingRemittance[];
};

const boxes = [
    { value: 'all', label: 'All' },
    { value: 'incoming', label: 'Incoming' },
    { value: 'outgoing', label: 'Outgoing' },
];

export default function RemittancesIndex({
    remittances,
    filters,
    statuses,
    types,
    hasBoxes,
    awaitingConfirmation,
    canRemit,
    pending,
}: Props) {
    const box = filters.box ?? 'all';

    return (
        <>
            <Head title="Remittances" />
            <PageHeader
                title="Remittances"
                description="Shares of collections handed between clubs, districts, and the region. The receiver confirms each one."
            />

            {awaitingConfirmation > 0 && (
                <Link
                    href={index.url({
                        query: { box: 'incoming', status: 'submitted' },
                    })}
                    className="mb-6 flex items-center justify-between gap-4 rounded-xl border border-amber-300 bg-amber-50 px-5 py-4 text-sm text-amber-900 hover:bg-amber-100 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200"
                >
                    <span>
                        <strong>{number(awaitingConfirmation)}</strong>{' '}
                        {awaitingConfirmation === 1
                            ? 'remittance is'
                            : 'remittances are'}{' '}
                        waiting for you to confirm receipt.
                    </span>
                    <span className="font-medium whitespace-nowrap">
                        Review →
                    </span>
                </Link>
            )}

            {canRemit && (
                <Card className="mb-6">
                    <CardHeader
                        title="To remit"
                        description="Collected shares you have not handed over yet."
                    />
                    {pending === undefined ? (
                        <div className="space-y-3 p-5">
                            <Skeleton className="h-5 w-2/3" />
                            <Skeleton className="h-5 w-1/2" />
                        </div>
                    ) : pending.length === 0 ? (
                        <EmptyState
                            title="Nothing to remit"
                            description="Every collected share has been remitted or is awaiting confirmation."
                        />
                    ) : (
                        <Table>
                            <thead>
                                <tr>
                                    <Th>To</Th>
                                    <Th>For</Th>
                                    <Th className="text-right">Payments</Th>
                                    <Th className="text-right">Amount</Th>
                                    <Th />
                                </tr>
                            </thead>
                            <tbody>
                                {pending.map((row) => (
                                    <Tr
                                        key={`${row.type}-${row.counterparty_id ?? 'none'}`}
                                    >
                                        <Td className="font-medium">
                                            {row.counterparty}
                                        </Td>
                                        <Td>
                                            <p>{row.type_label}</p>
                                            <p className="text-xs text-fg-subtle">
                                                {row.description}
                                            </p>
                                        </Td>
                                        <Td className="text-right tabular-nums">
                                            {number(row.count)}
                                        </Td>
                                        <Td className="text-right font-medium tabular-nums">
                                            {money(row.amount)}
                                        </Td>
                                        <Td className="text-right">
                                            <LinkButton
                                                size="sm"
                                                href={create.url({
                                                    query: {
                                                        type: row.type,
                                                        counterparty_id:
                                                            row.counterparty_id ??
                                                            undefined,
                                                    },
                                                })}
                                            >
                                                Prepare remittance
                                            </LinkButton>
                                        </Td>
                                    </Tr>
                                ))}
                            </tbody>
                        </Table>
                    )}
                </Card>
            )}

            <Card>
                {hasBoxes && (
                    <nav className="flex gap-1 border-b border-line px-4 pt-3">
                        {boxes.map((item) => (
                            <Link
                                key={item.value}
                                href={index.url({ query: { box: item.value } })}
                                preserveScroll
                                className={cn(
                                    '-mb-px border-b-2 px-3 pb-2.5 text-sm font-medium',
                                    box === item.value
                                        ? 'border-brand-700 text-fg'
                                        : 'border-transparent text-fg-muted hover:text-fg',
                                )}
                            >
                                {item.label}
                            </Link>
                        ))}
                    </nav>
                )}
                <FilterBar
                    values={filters}
                    url={index.url({ query: { box } })}
                    fields={[
                        {
                            name: 'status',
                            label: 'Status',
                            type: 'select',
                            options: statuses,
                        },
                        {
                            name: 'type',
                            label: 'Leg',
                            type: 'select',
                            options: types,
                        },
                    ]}
                />
                {remittances.data.length === 0 ? (
                    <EmptyState
                        title="No remittances found"
                        description="Remittances appear here once they are submitted."
                    />
                ) : (
                    <Table>
                        <thead>
                            <tr>
                                <Th>Reference</Th>
                                <Th>From → To</Th>
                                <Th>Remitted on</Th>
                                <Th className="text-right">Payments</Th>
                                <Th className="text-right">Amount</Th>
                                <Th>Status</Th>
                            </tr>
                        </thead>
                        <tbody>
                            {remittances.data.map((remittance) => (
                                <Tr key={remittance.id}>
                                    <Td>
                                        <Link
                                            href={show.url(remittance.id)}
                                            className="font-mono text-xs font-medium text-brand-700 hover:underline"
                                        >
                                            {remittance.reference_no}
                                        </Link>
                                        <p className="text-xs text-fg-subtle">
                                            {remittance.type_label}
                                        </p>
                                    </Td>
                                    <Td>
                                        {remittance.sender} →{' '}
                                        {remittance.receiver}
                                    </Td>
                                    <Td>{date(remittance.remitted_on)}</Td>
                                    <Td className="text-right tabular-nums">
                                        {number(remittance.payment_count)}
                                    </Td>
                                    <Td className="text-right font-medium tabular-nums">
                                        {money(remittance.amount)}
                                    </Td>
                                    <Td>
                                        <StatusBadge
                                            status={remittance.status}
                                        />
                                    </Td>
                                </Tr>
                            ))}
                        </tbody>
                    </Table>
                )}
                <Pagination page={remittances} />
            </Card>
        </>
    );
}
