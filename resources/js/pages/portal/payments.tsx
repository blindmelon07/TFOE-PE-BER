import { Head, Link } from '@inertiajs/react';
import { DownloadIcon } from '@/components/icons';
import { StatusBadge } from '@/components/ui/badge';
import { Card, EmptyState, PageHeader } from '@/components/ui/card';
import { Pagination, Table, Td, Th, Tr } from '@/components/ui/table';
import { datetime, money, titleCase } from '@/lib/format';
import { download } from '@/routes/documents';
import { status } from '@/routes/portal/payments';
import type { Paginated, Payment } from '@/types';

export default function PortalPayments({
    payments,
}: {
    payments: Paginated<Payment>;
}) {
    return (
        <>
            <Head title="Payment history" />
            <PageHeader
                title="Payment history"
                description="All your payments and official receipts."
            />
            <Card>
                {payments.data.length === 0 ? (
                    <EmptyState title="No payments yet" />
                ) : (
                    <Table>
                        <thead>
                            <tr>
                                <Th>Reference</Th>
                                <Th>OR No.</Th>
                                <Th>Method</Th>
                                <Th>Date</Th>
                                <Th className="text-right">Amount</Th>
                                <Th>Status</Th>
                                <Th />
                            </tr>
                        </thead>
                        <tbody>
                            {payments.data.map((payment) => (
                                <Tr key={payment.id}>
                                    <Td>
                                        <Link
                                            href={status.url(payment.id)}
                                            className="font-mono text-xs text-brand-700 hover:underline dark:text-brand-300"
                                        >
                                            {payment.reference_no}
                                        </Link>
                                    </Td>
                                    <Td className="font-mono text-xs">
                                        {payment.or_number ?? '—'}
                                    </Td>
                                    <Td>
                                        {payment.method
                                            ? titleCase(payment.method)
                                            : titleCase(payment.channel)}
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
                                    <Td className="text-right">
                                        {payment.receipt &&
                                            !payment.receipt.revoked_at && (
                                                <a
                                                    href={download.url(
                                                        payment.receipt.id,
                                                    )}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                    className="inline-flex items-center gap-1 text-sm font-medium text-brand-700 hover:underline dark:text-brand-300"
                                                >
                                                    <DownloadIcon className="size-4" />{' '}
                                                    Receipt
                                                </a>
                                            )}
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
