import { Form, Head } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardBody,
    CardHeader,
    EmptyState,
    PageHeader,
    StatCard,
} from '@/components/ui/card';
import { Field, Input, InputError } from '@/components/ui/form';
import { Table, Td, Th, Tr } from '@/components/ui/table';
import { datetime, money, number, today } from '@/lib/format';
import { create, store } from '@/routes/remittances';
import type { RemittancePayment } from '@/types';

type Props = {
    type: { value: string; label: string; description: string };
    counterpartyId: number | null;
    sender: string;
    receiver: string;
    receiverIsExternal: boolean;
    period: { from: string | null; to: string };
    payments: RemittancePayment[];
    total: number;
};

export default function RemittanceCreate({
    type,
    counterpartyId,
    sender,
    receiver,
    receiverIsExternal,
    period,
    payments,
    total,
}: Props) {
    return (
        <>
            <Head title={`Remit to ${receiver}`} />
            <PageHeader
                title={`Remit to ${receiver}`}
                description={`${sender} → ${receiver} · ${type.description}.`}
            />

            <div className="mb-6 grid gap-4 sm:grid-cols-2">
                <StatCard
                    label="Amount to remit"
                    value={money(total)}
                    tone="brand"
                />
                <StatCard
                    label="Payments covered"
                    value={number(payments.length)}
                />
            </div>

            <Card className="mb-6">
                <CardHeader
                    title="Payments"
                    description="Paid payments in the period whose share has not been remitted yet."
                />
                <Form
                    action={create.url()}
                    method="get"
                    options={{ preserveScroll: true }}
                    className="flex flex-wrap items-end gap-3 border-b border-line p-4"
                >
                    <input type="hidden" name="type" value={type.value} />
                    {counterpartyId !== null && (
                        <input
                            type="hidden"
                            name="counterparty_id"
                            value={counterpartyId}
                        />
                    )}
                    <Field label="Paid from" htmlFor="period_from">
                        <Input
                            id="period_from"
                            name="period_from"
                            type="date"
                            defaultValue={period.from ?? ''}
                        />
                    </Field>
                    <Field label="Paid up to" htmlFor="period_to">
                        <Input
                            id="period_to"
                            name="period_to"
                            type="date"
                            defaultValue={period.to}
                            max={today()}
                        />
                    </Field>
                    <Button type="submit" variant="outline">
                        Update list
                    </Button>
                </Form>
                {payments.length === 0 ? (
                    <EmptyState
                        title="Nothing to remit for this period"
                        description="All shares are remitted, or the earlier leg has not been confirmed yet."
                    />
                ) : (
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
                )}
            </Card>

            {payments.length > 0 && (
                <Card>
                    <CardHeader
                        title="Hand-over details"
                        description={
                            receiverIsExternal
                                ? `Record the deposit to ${receiver} with the deposit slip. National does not use this system, so the remittance is final once recorded.`
                                : `Submit once the money has been given or transferred to ${receiver}. They will confirm receipt.`
                        }
                    />
                    <CardBody>
                        <Form
                            {...store.form()}
                            className="grid gap-4 sm:grid-cols-2"
                        >
                            {({ errors, processing }) => (
                                <>
                                    <input
                                        type="hidden"
                                        name="type"
                                        value={type.value}
                                    />
                                    {counterpartyId !== null && (
                                        <input
                                            type="hidden"
                                            name="counterparty_id"
                                            value={counterpartyId}
                                        />
                                    )}
                                    {period.from && (
                                        <input
                                            type="hidden"
                                            name="period_from"
                                            value={period.from}
                                        />
                                    )}
                                    <input
                                        type="hidden"
                                        name="period_to"
                                        value={period.to}
                                    />
                                    {payments.map((payment) => (
                                        <input
                                            key={payment.id}
                                            type="hidden"
                                            name="payment_ids[]"
                                            value={payment.id}
                                        />
                                    ))}
                                    <Field
                                        label="Date handed over / transferred"
                                        htmlFor="remitted_on"
                                        error={errors.remitted_on}
                                        required
                                    >
                                        <Input
                                            id="remitted_on"
                                            name="remitted_on"
                                            type="date"
                                            defaultValue={today()}
                                            max={today()}
                                            required
                                        />
                                    </Field>
                                    <Field
                                        label="Transfer reference"
                                        htmlFor="transfer_reference"
                                        error={errors.transfer_reference}
                                        hint="Bank, GCash, or deposit slip reference, if any."
                                    >
                                        <Input
                                            id="transfer_reference"
                                            name="transfer_reference"
                                            maxLength={100}
                                        />
                                    </Field>
                                    <Field
                                        label="Remarks"
                                        htmlFor="remarks"
                                        error={errors.remarks}
                                        className="sm:col-span-2"
                                    >
                                        <Input
                                            id="remarks"
                                            name="remarks"
                                            maxLength={255}
                                        />
                                    </Field>
                                    <Field
                                        label="Proof of transfer"
                                        htmlFor="proof"
                                        error={errors.proof}
                                        hint="Photo or PDF of the deposit slip or transfer receipt (max 5 MB)."
                                        className="sm:col-span-2"
                                        required={receiverIsExternal}
                                    >
                                        <Input
                                            id="proof"
                                            name="proof"
                                            type="file"
                                            accept="image/jpeg,image/png,image/webp,application/pdf"
                                            required={receiverIsExternal}
                                        />
                                    </Field>
                                    <div className="sm:col-span-2">
                                        <InputError
                                            message={
                                                errors.payment_ids ??
                                                errors.type ??
                                                errors.counterparty_id
                                            }
                                        />
                                    </div>
                                    <div className="flex justify-end sm:col-span-2">
                                        <Button
                                            type="submit"
                                            loading={processing}
                                        >
                                            {receiverIsExternal
                                                ? `Record deposit of ${money(total)}`
                                                : `Submit remittance of ${money(total)}`}
                                        </Button>
                                    </div>
                                </>
                            )}
                        </Form>
                    </CardBody>
                </Card>
            )}
        </>
    );
}
