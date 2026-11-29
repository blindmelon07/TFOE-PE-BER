import { Head, Link } from '@inertiajs/react';
import { FilterBar } from '@/components/filter-bar';
import { PlusIcon } from '@/components/icons';
import { Badge, StatusBadge } from '@/components/ui/badge';
import { LinkButton } from '@/components/ui/button';
import { Card, EmptyState, PageHeader } from '@/components/ui/card';
import { Pagination, Table, Td, Th, Tr } from '@/components/ui/table';
import { useCan } from '@/hooks/use-can';
import { datetime, money, titleCase } from '@/lib/format';
import { create, show } from '@/routes/payments';
import type { Option, Paginated, Payment } from '@/types';

type Props = {
    payments: Paginated<Payment>;
    filters: Record<string, string>;
    statuses: Option[];
    methods: Option[];
    channels: Option[];
};

export default function PaymentsIndex({
    payments,
    filters,
    statuses,
    methods,
    channels,
}: Props) {
    const can = useCan();

    return (
        <>
            <Head title="Payments" />
            <PageHeader
                title="Payments"
                description="Online (PayMongo) and over-the-counter payments."
                actions={
                    can('payments.record') && (
                        <LinkButton href={create.url()}>
                            <PlusIcon className="size-4" /> Record payment
                        </LinkButton>
                    )
                }
            />
            <Card>
                <FilterBar
                    values={filters}
                    fields={[
                        { name: 'search', label: 'Search', type: 'text' },
                        {
                            name: 'status',
                            label: 'Status',
                            type: 'select',
                            options: statuses,
                        },
                        {
                            name: 'method',
                            label: 'Method',
                            type: 'select',
                            options: methods,
                        },
                        {
                            name: 'channel',
                            label: 'Channel',
                            type: 'select',
                            options: channels,
                        },
                        { name: 'from', label: 'From', type: 'date' },
                        { name: 'to', label: 'To', type: 'date' },
                    ]}
                />
                {payments.data.length === 0 ? (
                    <EmptyState title="No payments found" />
                ) : (
                    <Table>
                        <thead>
                            <tr>
                                <Th>Reference</Th>
                                <Th>OR No.</Th>
                                <Th>Member</Th>
                                <Th>Channel</Th>
                                <Th>Method</Th>
                                <Th>Date</Th>
                                <Th className="text-right">Amount</Th>
                                <Th>Status</Th>
                            </tr>
                        </thead>
                        <tbody>
                            {payments.data.map((payment) => (
                                <Tr key={payment.id}>
                                    <Td>
                                        <Link
                                            href={show.url(payment.id)}
                                            className="font-mono text-xs text-brand-700 hover:underline dark:text-brand-300"
                                        >
                                            {payment.reference_no}
                                        </Link>
                                    </Td>
                                    <Td className="font-mono text-xs">
                                        {payment.or_number ?? '—'}
                                    </Td>
                                    <Td>
                                        <span className="font-medium">
                                            {payment.member?.full_name}
                                        </span>
                                        <span className="block text-xs text-fg-subtle">
                                            {payment.member?.member_no}
                                        </span>
                                    </Td>
                                    <Td>
                                        <Badge
                                            tone={
                                                payment.channel === 'online'
                                                    ? 'blue'
                                                    : 'gray'
                                            }
                                        >
                                            {titleCase(payment.channel)}
                                        </Badge>
                                    </Td>
                                    <Td>
                                        {payment.method
                                            ? titleCase(payment.method)
                                            : '—'}
                                    </Td>
                                    <Td>
                                        {datetime(
                                            payment.paid_at ??
                                                payment.created_at,
                                        )}
                                    </Td>
                                    <Td className="text-right font-medium tabular-nums">
                                        {money(payment.amount)}
                                    </Td>
                                    <Td>
                                        <StatusBadge status={payment.status} />
                                    </Td>
                                </Tr>
                            ))}
                        </tbody>
                    </Table>
                )}
                <Pagination page={payments} />
            </Card>
        </>
    );
}
