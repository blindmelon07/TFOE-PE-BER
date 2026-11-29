import { Head, useForm } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import type { FormEvent } from 'react';
import { MemberPicker } from '@/components/member-picker';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardBody,
    CardHeader,
    EmptyState,
    PageHeader,
} from '@/components/ui/card';
import {
    Field,
    Input,
    InputError,
    Select,
    Textarea,
} from '@/components/ui/form';
import { Table, Td, Th, Tr } from '@/components/ui/table';
import { date, money, nowLocal, toPesoInput } from '@/lib/format';
import { outstanding, store } from '@/routes/payments';
import type { Option } from '@/types';

type OutstandingBilling = {
    id: number;
    reference_no: string;
    description: string;
    period_label: string | null;
    due_date: string | null;
    amount: number;
    balance: number;
};

type Props = {
    methods: Option[];
    initialMemberId: number | null;
};

export default function RecordPayment({ methods, initialMemberId }: Props) {
    const [billings, setBillings] = useState<OutstandingBilling[]>([]);
    const [loading, setLoading] = useState(false);

    const form = useForm<{
        member_id: number | null;
        method: string;
        paid_at: string;
        remarks: string;
        allocations: Record<number, string>;
    }>({
        member_id: initialMemberId,
        method: 'cash',
        paid_at: nowLocal(),
        remarks: '',
        allocations: {},
    });

    useEffect(() => {
        if (!form.data.member_id) {
            setBillings([]);

            return;
        }

        setLoading(true);
        void fetch(outstanding.url(form.data.member_id), {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        })
            .then(
                (response) =>
                    response.json() as Promise<{ data: OutstandingBilling[] }>,
            )
            .then(({ data }) => {
                setBillings(data);
                form.setData(
                    'allocations',
                    Object.fromEntries(
                        data.map((billing) => [
                            billing.id,
                            toPesoInput(billing.balance),
                        ]),
                    ),
                );
            })
            .finally(() => setLoading(false));
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [form.data.member_id]);

    const total = Object.values(form.data.allocations).reduce(
        (sum, value) => sum + Math.round((parseFloat(value) || 0) * 100),
        0,
    );
    const errors = form.errors as Record<string, string | undefined>;

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(store.url());
    };

    return (
        <>
            <Head title="Record payment" />
            <PageHeader
                title="Record payment"
                description="For cash, bank deposit, or over-the-counter e-wallet payments. An official receipt is issued automatically."
            />

            <form onSubmit={submit} className="grid gap-6 lg:grid-cols-3">
                <div className="flex flex-col gap-6 lg:col-span-2">
                    <Card>
                        <CardHeader title="Member" />
                        <CardBody>
                            <Field error={errors.member_id}>
                                <MemberPicker
                                    value={form.data.member_id}
                                    onChange={(member) =>
                                        form.setData(
                                            'member_id',
                                            member?.id ?? null,
                                        )
                                    }
                                    invalid={Boolean(errors.member_id)}
                                />
                            </Field>
                        </CardBody>
                    </Card>

                    <Card>
                        <CardHeader
                            title="Apply to billings"
                            description="Adjust amounts for partial payments. Leave 0 to skip a billing."
                        />
                        {!form.data.member_id ? (
                            <EmptyState title="Select a member first" />
                        ) : loading ? (
                            <p className="p-5 text-sm text-fg-subtle">
                                Loading billings…
                            </p>
                        ) : billings.length === 0 ? (
                            <EmptyState
                                title="No outstanding billings"
                                description="This member is fully paid."
                            />
                        ) : (
                            <Table>
                                <thead>
                                    <tr>
                                        <Th>Billing</Th>
                                        <Th>Due</Th>
                                        <Th className="text-right">Balance</Th>
                                        <Th className="w-40 text-right">
                                            Amount to apply (₱)
                                        </Th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {billings.map((billing) => (
                                        <Tr key={billing.id}>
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
                                            </Td>
                                            <Td>{date(billing.due_date)}</Td>
                                            <Td className="text-right tabular-nums">
                                                {money(billing.balance)}
                                            </Td>
                                            <Td>
                                                <Input
                                                    type="number"
                                                    step="0.01"
                                                    min="0"
                                                    max={toPesoInput(
                                                        billing.balance,
                                                    )}
                                                    className="text-right"
                                                    aria-invalid={
                                                        Boolean(
                                                            errors[
                                                                `allocations.${billing.id}`
                                                            ],
                                                        ) || undefined
                                                    }
                                                    value={
                                                        form.data.allocations[
                                                            billing.id
                                                        ] ?? ''
                                                    }
                                                    onChange={(event) =>
                                                        form.setData(
                                                            'allocations',
                                                            {
                                                                ...form.data
                                                                    .allocations,
                                                                [billing.id]:
                                                                    event.target
                                                                        .value,
                                                            },
                                                        )
                                                    }
                                                />
                                                <InputError
                                                    message={
                                                        errors[
                                                            `allocations.${billing.id}`
                                                        ]
                                                    }
                                                />
                                            </Td>
                                        </Tr>
                                    ))}
                                </tbody>
                            </Table>
                        )}
                        {errors.allocations && (
                            <div className="px-5 py-3">
                                <InputError message={errors.allocations} />
                            </div>
                        )}
                    </Card>
                </div>

                <Card className="h-fit lg:sticky lg:top-6">
                    <CardHeader title="Payment" />
                    <CardBody className="flex flex-col gap-4">
                        <Field
                            label="Method"
                            htmlFor="method"
                            error={errors.method}
                            required
                        >
                            <Select
                                id="method"
                                options={methods}
                                value={form.data.method}
                                onChange={(event) =>
                                    form.setData('method', event.target.value)
                                }
                            />
                        </Field>
                        <Field
                            label="Date & time received"
                            htmlFor="paid_at"
                            error={errors.paid_at}
                            required
                        >
                            <Input
                                id="paid_at"
                                type="datetime-local"
                                value={form.data.paid_at}
                                max={nowLocal()}
                                onChange={(event) =>
                                    form.setData('paid_at', event.target.value)
                                }
                            />
                        </Field>
                        <Field
                            label="Remarks"
                            htmlFor="remarks"
                            error={errors.remarks}
                            hint="Bank reference, deposit slip no., etc."
                        >
                            <Textarea
                                id="remarks"
                                rows={2}
                                value={form.data.remarks}
                                onChange={(event) =>
                                    form.setData('remarks', event.target.value)
                                }
                            />
                        </Field>
                        <div className="flex items-center justify-between border-t border-line pt-4">
                            <span className="text-sm text-fg-muted">
                                Total received
                            </span>
                            <span className="text-xl font-semibold tabular-nums">
                                {money(total)}
                            </span>
                        </div>
                        <Button
                            type="submit"
                            loading={form.processing}
                            disabled={total <= 0}
                        >
                            Record payment & issue OR
                        </Button>
                    </CardBody>
                </Card>
            </form>
        </>
    );
}
