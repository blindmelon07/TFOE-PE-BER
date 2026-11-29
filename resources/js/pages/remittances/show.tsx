import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import { DownloadIcon } from '@/components/icons';
import { ReasonDialog } from '@/components/reason-dialog';
import { StatusBadge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardBody,
    CardHeader,
    DescriptionList,
    PageHeader,
} from '@/components/ui/card';
import { Table, Td, Th, Tr } from '@/components/ui/table';
import { date, datetime, money, number } from '@/lib/format';
import { cancel, confirm, proof, reject } from '@/routes/remittances';
import type { Remittance, RemittancePayment } from '@/types';

type Props = {
    remittance: Remittance;
    payments: RemittancePayment[];
    can: { confirm: boolean; reject: boolean; cancel: boolean };
};

export default function RemittanceShow({ remittance, payments, can }: Props) {
    const [dialog, setDialog] = useState<'reject' | 'cancel' | null>(null);
    const [confirming, setConfirming] = useState(false);

    const confirmReceipt = () => {
        if (
            !window.confirm(
                `Confirm that ${remittance.receiver} received ${money(remittance.amount)} from ${remittance.sender}?`,
            )
        ) {
            return;
        }

        router.post(
            confirm.url(remittance.id),
            {},
            {
                preserveScroll: true,
                onStart: () => setConfirming(true),
                onFinish: () => setConfirming(false),
            },
        );
    };

    return (
        <>
            <Head title={`Remittance ${remittance.reference_no}`} />
            <PageHeader
                title={
                    <span className="flex flex-wrap items-center gap-3">
                        Remittance {remittance.reference_no}{' '}
                        <StatusBadge status={remittance.status} />
                    </span>
                }
                description={`${remittance.sender} → ${remittance.receiver} · ${remittance.description}`}
                actions={
                    <>
                        {remittance.has_proof && (
                            <a
                                href={proof.url(remittance.id)}
                                className="inline-flex h-10 items-center gap-2 rounded-lg border border-line bg-surface px-4 text-sm font-medium hover:bg-surface-muted"
                            >
                                <DownloadIcon className="size-4" /> Proof
                            </a>
                        )}
                        {can.cancel && (
                            <Button
                                variant="ghost"
                                onClick={() => setDialog('cancel')}
                            >
                                Cancel remittance
                            </Button>
                        )}
                        {can.reject && (
                            <Button
                                variant="outline"
                                onClick={() => setDialog('reject')}
                            >
                                Reject
                            </Button>
                        )}
                        {can.confirm && (
                            <Button
                                onClick={confirmReceipt}
                                loading={confirming}
                            >
                                Confirm received
                            </Button>
                        )}
                    </>
                }
            />

            <div className="grid gap-6 lg:grid-cols-3">
                <Card className="lg:col-span-1">
                    <CardHeader title="Details" />
                    <CardBody>
                        <DescriptionList
                            className="sm:grid-cols-1"
                            items={[
                                {
                                    label: 'Amount',
                                    value: (
                                        <span className="text-lg font-semibold">
                                            {money(remittance.amount)}
                                        </span>
                                    ),
                                },
                                {
                                    label: 'Leg',
                                    value: remittance.type_label,
                                },
                                {
                                    label: 'Payments',
                                    value: number(remittance.payment_count),
                                },
                                {
                                    label: 'Payments made',
                                    value: remittance.period_from
                                        ? `${date(remittance.period_from)} – ${date(remittance.period_to)}`
                                        : `Up to ${date(remittance.period_to)}`,
                                },
                                {
                                    label: 'Handed over',
                                    value: date(remittance.remitted_on),
                                },
                                {
                                    label: 'Transfer reference',
                                    value: remittance.transfer_reference,
                                },
                                {
                                    label: 'Remarks',
                                    value: remittance.remarks,
                                },
                                {
                                    label: 'Submitted',
                                    value: `${datetime(remittance.submitted_at)} by ${remittance.submitted_by ?? '—'}`,
                                },
                                ...(remittance.decided_at
                                    ? [
                                          {
                                              label: remittance.status_label,
                                              value: `${datetime(remittance.decided_at)} by ${remittance.decided_by ?? '—'}`,
                                          },
                                      ]
                                    : []),
                                ...(remittance.decision_note
                                    ? [
                                          {
                                              label: 'Reason',
                                              value: remittance.decision_note,
                                          },
                                      ]
                                    : []),
                            ]}
                        />
                    </CardBody>
                </Card>

                <Card className="lg:col-span-2">
                    <CardHeader
                        title="Payments covered"
                        description="Each payment's share included in this remittance."
                    />
                    <Table>
                        <thead>
                            <tr>
                                <Th>Paid</Th>
                                <Th>OR / Reference</Th>
                                <Th>Member</Th>
                                <Th>Club</Th>
                                <Th className="text-right">Payment</Th>
                                <Th className="text-right">Share</Th>
                            </tr>
                        </thead>
                        <tbody>
                            {payments.map((payment) => (
                                <Tr key={payment.id}>
                                    <Td className="whitespace-nowrap">
                                        {datetime(payment.paid_at)}
                                    </Td>
                                    <Td className="font-mono text-xs">
                                        {payment.or_number ??
                                            payment.reference_no}
                                    </Td>
                                    <Td>
                                        <p>{payment.member}</p>
                                        <p className="text-xs text-fg-subtle">
                                            {payment.member_no}
                                        </p>
                                    </Td>
                                    <Td>{payment.club}</Td>
                                    <Td className="text-right tabular-nums">
                                        {money(payment.amount)}
                                    </Td>
                                    <Td className="text-right font-medium tabular-nums">
                                        {money(payment.share)}
                                    </Td>
                                </Tr>
                            ))}
                        </tbody>
                    </Table>
                </Card>
            </div>

            <ReasonDialog
                open={dialog === 'reject'}
                onClose={() => setDialog(null)}
                title="Reject remittance"
                description="Use this when the money was not received or the amount is wrong. The payments become available to remit again."
                action={reject.form(remittance.id)}
                confirmLabel="Reject"
            />
            <ReasonDialog
                open={dialog === 'cancel'}
                onClose={() => setDialog(null)}
                title="Cancel remittance"
                description="Withdraw this remittance before it is confirmed. The payments become available to remit again."
                action={cancel.form(remittance.id)}
                confirmLabel="Cancel remittance"
            />
        </>
    );
}
