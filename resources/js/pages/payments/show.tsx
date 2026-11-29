import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { DownloadIcon } from '@/components/icons';
import { ReasonDialog } from '@/components/reason-dialog';
import { Badge, StatusBadge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardBody,
    CardHeader,
    DescriptionList,
    PageHeader,
} from '@/components/ui/card';
import { Table, Td, Th, Tr } from '@/components/ui/table';
import { useCan } from '@/hooks/use-can';
import { datetime, money, titleCase } from '@/lib/format';
import { download } from '@/routes/documents';
import { show as showMember } from '@/routes/members';
import { sync, voidMethod } from '@/routes/payments';
import type { Payment } from '@/types';

export default function PaymentShow({ payment }: { payment: Payment }) {
    const can = useCan();
    const [voiding, setVoiding] = useState(false);

    return (
        <>
            <Head title={`Payment ${payment.reference_no}`} />
            <PageHeader
                title={
                    <span className="flex flex-wrap items-center gap-3">
                        Payment {payment.reference_no}{' '}
                        <StatusBadge status={payment.status} />
                    </span>
                }
                description={
                    payment.or_number
                        ? `Official Receipt ${payment.or_number}`
                        : 'No official receipt yet'
                }
                actions={
                    <>
                        {payment.receipt && (
                            <a
                                href={download.url(payment.receipt.id)}
                                target="_blank"
                                rel="noreferrer"
                                className="inline-flex h-10 items-center gap-2 rounded-lg border border-line bg-surface px-4 text-sm font-medium hover:bg-surface-muted"
                            >
                                <DownloadIcon className="size-4" /> Receipt PDF
                            </a>
                        )}
                        {payment.channel === 'online' &&
                            payment.status === 'pending' && (
                                <Button
                                    variant="outline"
                                    onClick={() =>
                                        router.post(
                                            sync.url(payment.id),
                                            {},
                                            { preserveScroll: true },
                                        )
                                    }
                                >
                                    Check status with PayMongo
                                </Button>
                            )}
                        {can('payments.void') && payment.status === 'paid' && (
                            <Button
                                variant="danger"
                                onClick={() => setVoiding(true)}
                            >
                                Void payment
                            </Button>
                        )}
                    </>
                }
            />

            <div className="grid gap-6 lg:grid-cols-3">
                <Card className="lg:col-span-2">
                    <CardHeader title="Applied to billings" />
                    <Table>
                        <thead>
                            <tr>
                                <Th>Billing</Th>
                                <Th>Description</Th>
                                <Th>Status</Th>
                                <Th className="text-right">Applied</Th>
                            </tr>
                        </thead>
                        <tbody>
                            {payment.items?.map((item) => (
                                <Tr key={item.id}>
                                    <Td className="font-mono text-xs">
                                        {item.billing.reference_no}
                                    </Td>
                                    <Td>
                                        {item.billing.description}
                                        {item.billing.period_label && (
                                            <span className="text-fg-subtle">
                                                {' '}
                                                · {item.billing.period_label}
                                            </span>
                                        )}
                                    </Td>
                                    <Td>
                                        {item.billing.status && (
                                            <StatusBadge
                                                status={item.billing.status}
                                            />
                                        )}
                                    </Td>
                                    <Td className="text-right tabular-nums">
                                        {money(item.amount)}
                                    </Td>
                                </Tr>
                            ))}
                            <tr>
                                <Td
                                    colSpan={3}
                                    className="text-right font-semibold"
                                >
                                    Total
                                </Td>
                                <Td className="text-right text-base font-semibold tabular-nums">
                                    {money(payment.amount)}
                                </Td>
                            </tr>
                        </tbody>
                    </Table>
                </Card>

                <Card>
                    <CardHeader title="Details" />
                    <CardBody>
                        <DescriptionList
                            className="sm:grid-cols-1"
                            items={[
                                {
                                    label: 'Member',
                                    value: payment.member && (
                                        <Link
                                            href={showMember.url(
                                                payment.member.id,
                                            )}
                                            className="text-brand-700 hover:underline dark:text-brand-300"
                                        >
                                            {payment.member.full_name} (
                                            {payment.member.member_no})
                                        </Link>
                                    ),
                                },
                                {
                                    label: 'Channel / method',
                                    value: (
                                        <span className="flex items-center gap-2">
                                            <Badge
                                                tone={
                                                    payment.channel === 'online'
                                                        ? 'blue'
                                                        : 'gray'
                                                }
                                            >
                                                {titleCase(payment.channel)}
                                            </Badge>
                                            {payment.method
                                                ? titleCase(payment.method)
                                                : '—'}
                                        </span>
                                    ),
                                },
                                {
                                    label: 'Created',
                                    value: datetime(payment.created_at),
                                },
                                {
                                    label: 'Paid',
                                    value: datetime(payment.paid_at),
                                },
                                {
                                    label: 'Recorded by',
                                    value:
                                        payment.recorder?.name ??
                                        (payment.channel === 'online'
                                            ? 'PayMongo (automatic)'
                                            : '—'),
                                },
                                ...(payment.paymongo_checkout_id
                                    ? [
                                          {
                                              label: 'PayMongo checkout',
                                              value: (
                                                  <span className="font-mono text-xs">
                                                      {
                                                          payment.paymongo_checkout_id
                                                      }
                                                  </span>
                                              ),
                                          },
                                          {
                                              label: 'PayMongo payment',
                                              value: (
                                                  <span className="font-mono text-xs">
                                                      {payment.paymongo_payment_id ??
                                                          '—'}
                                                  </span>
                                              ),
                                          },
                                      ]
                                    : []),
                                {
                                    label: 'Remarks',
                                    value: payment.remarks ?? '—',
                                },
                                ...(payment.status === 'voided'
                                    ? [
                                          {
                                              label: 'Voided',
                                              value: `${datetime(payment.voided_at)} by ${payment.voider?.name ?? '—'}: ${payment.void_reason}`,
                                          },
                                      ]
                                    : []),
                            ]}
                        />
                    </CardBody>
                </Card>
            </div>

            <ReasonDialog
                open={voiding}
                onClose={() => setVoiding(false)}
                title={`Void payment ${payment.reference_no}?`}
                description="The amount is removed from the billings it paid and the official receipt is revoked. This is recorded in the audit trail."
                action={voidMethod.form(payment.id)}
                confirmLabel="Void payment"
            />
        </>
    );
}
