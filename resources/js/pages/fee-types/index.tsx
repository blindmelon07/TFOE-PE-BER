import { Form, Head, router } from '@inertiajs/react';
import { useState } from 'react';
import { PlusIcon } from '@/components/icons';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, EmptyState, PageHeader } from '@/components/ui/card';
import {
    Checkbox,
    Field,
    Input,
    InputError,
    Select,
    Textarea,
} from '@/components/ui/form';
import { Modal } from '@/components/ui/modal';
import { Table, Td, Th, Tr } from '@/components/ui/table';
import { money, number, toPesoInput } from '@/lib/format';
import { destroy, store, update } from '@/routes/fee-types';
import type { FeeItem, FeeType, Option, ShareAllocation } from '@/types';

export default function FeeTypesIndex({
    feeTypes,
    frequencies,
    allocations,
}: {
    feeTypes: FeeType[];
    frequencies: Option[];
    allocations: Option[];
}) {
    const [editing, setEditing] = useState<FeeType | null | 'new'>(null);
    const current = editing === 'new' ? null : editing;
    const frequencyLabel = (value: string) =>
        frequencies.find((f) => f.value === value)?.label ?? value;

    return (
        <>
            <Head title="Fee Types" />
            <PageHeader
                title="Fee types"
                description="Dues and fees that can be billed to members. Recurring fees are billed automatically each period."
                actions={
                    <Button onClick={() => setEditing('new')}>
                        <PlusIcon className="size-4" /> New fee type
                    </Button>
                }
            />
            <Card>
                {feeTypes.length === 0 ? (
                    <EmptyState title="No fee types yet" />
                ) : (
                    <Table>
                        <thead>
                            <tr>
                                <Th>Name</Th>
                                <Th>Code</Th>
                                <Th>Frequency</Th>
                                <Th className="text-right">Amount</Th>
                                <Th className="text-right">Shares</Th>
                                <Th className="text-right">Billings</Th>
                                <Th>Status</Th>
                                <Th />
                            </tr>
                        </thead>
                        <tbody>
                            {feeTypes.map((feeType) => (
                                <Tr key={feeType.id}>
                                    <Td>
                                        <p className="font-medium">
                                            {feeType.name}
                                        </p>
                                        {feeType.description && (
                                            <p className="text-xs text-fg-subtle">
                                                {feeType.description}
                                            </p>
                                        )}
                                    </Td>
                                    <Td className="font-mono text-xs">
                                        {feeType.code}
                                    </Td>
                                    <Td>{frequencyLabel(feeType.frequency)}</Td>
                                    <Td className="text-right font-medium tabular-nums">
                                        {money(feeType.amount)}
                                    </Td>
                                    <Td className="text-right text-xs text-fg-muted tabular-nums">
                                        <ShareSummary feeType={feeType} />
                                    </Td>
                                    <Td className="text-right tabular-nums">
                                        {number(feeType.billings_count)}
                                    </Td>
                                    <Td>
                                        {feeType.is_active ? (
                                            <Badge tone="green">Active</Badge>
                                        ) : (
                                            <Badge>Inactive</Badge>
                                        )}
                                    </Td>
                                    <Td className="text-right whitespace-nowrap">
                                        <Button
                                            size="sm"
                                            variant="ghost"
                                            onClick={() => setEditing(feeType)}
                                        >
                                            Edit
                                        </Button>
                                        {feeType.billings_count === 0 && (
                                            <Button
                                                size="sm"
                                                variant="ghost"
                                                className="text-red-600"
                                                onClick={() =>
                                                    confirm(
                                                        `Delete ${feeType.name}?`,
                                                    ) &&
                                                    router.delete(
                                                        destroy.url(feeType.id),
                                                    )
                                                }
                                            >
                                                Delete
                                            </Button>
                                        )}
                                    </Td>
                                </Tr>
                            ))}
                        </tbody>
                    </Table>
                )}
            </Card>

            <Modal
                open={editing !== null}
                onClose={() => setEditing(null)}
                title={current ? 'Edit fee type' : 'New fee type'}
                size="lg"
            >
                <Form
                    {...(current ? update.form(current.id) : store.form())}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setEditing(null)}
                    className="grid gap-4 sm:grid-cols-2"
                >
                    {({ errors, processing }) => (
                        <>
                            <Field
                                label="Name"
                                htmlFor="name"
                                error={errors.name}
                                required
                            >
                                <Input
                                    id="name"
                                    name="name"
                                    defaultValue={current?.name}
                                    required
                                />
                            </Field>
                            <Field
                                label="Code"
                                htmlFor="code"
                                error={errors.code}
                                required
                            >
                                <Input
                                    id="code"
                                    name="code"
                                    defaultValue={current?.code}
                                    required
                                />
                            </Field>
                            <AmountAndItems
                                key={current?.id ?? 'new'}
                                feeType={current}
                                allocations={allocations}
                                errors={errors}
                            />
                            <Field
                                label="Frequency"
                                htmlFor="frequency"
                                error={errors.frequency}
                                required
                            >
                                <Select
                                    id="frequency"
                                    name="frequency"
                                    options={frequencies}
                                    defaultValue={
                                        current?.frequency ?? 'monthly'
                                    }
                                />
                            </Field>
                            <Field
                                label="Description"
                                htmlFor="description"
                                error={errors.description}
                                className="sm:col-span-2"
                            >
                                <Textarea
                                    id="description"
                                    name="description"
                                    rows={2}
                                    defaultValue={current?.description ?? ''}
                                />
                            </Field>
                            <label className="flex items-center gap-2 text-sm">
                                <Checkbox
                                    name="is_active"
                                    value="1"
                                    defaultChecked={current?.is_active ?? true}
                                />
                                Active
                            </label>
                            <div className="flex justify-end gap-2 sm:col-span-2">
                                <Button
                                    variant="ghost"
                                    onClick={() => setEditing(null)}
                                >
                                    Cancel
                                </Button>
                                <Button type="submit" loading={processing}>
                                    Save
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </Modal>
        </>
    );
}

const SHARE_ROWS: {
    key: 'national_share' | 'region_share' | 'district_share';
    label: string;
}[] = [
    { key: 'national_share', label: 'National' },
    { key: 'region_share', label: 'Region' },
    { key: 'district_share', label: 'District' },
];

/** Who gets what out of the fee; the club keeps the rest. */
function ShareSummary({ feeType }: { feeType: FeeType }) {
    const club =
        feeType.amount -
        feeType.national_share -
        feeType.region_share -
        feeType.district_share;
    const rows = [
        ...SHARE_ROWS.map((row) => ({
            label: row.label,
            amount: feeType[row.key],
        })),
        { label: 'Club', amount: club },
    ].filter((row) => row.amount > 0);

    if (rows.length === 1 && rows[0].label === 'Club') {
        return <span className="whitespace-nowrap">Club keeps all</span>;
    }

    return (
        <>
            {rows.map((row) => (
                <p key={row.label} className="whitespace-nowrap">
                    {row.label} {money(row.amount)}
                </p>
            ))}
        </>
    );
}

type ItemRow = {
    key: number;
    name: string;
    amount: string;
    allocation: ShareAllocation | '';
};

let nextKey = 0;

const toRow = (item: FeeItem): ItemRow => ({
    key: nextKey++,
    name: item.name,
    amount: toPesoInput(item.amount),
    allocation: item.allocation,
});

/**
 * The fee amount, or its line items. With line items the amount is their total and each item says
 * who it is owed to (National, Region, District, or Club).
 */
function AmountAndItems({
    feeType,
    allocations,
    errors,
}: {
    feeType: FeeType | null;
    allocations: Option[];
    errors: Record<string, string>;
}) {
    const [rows, setRows] = useState<ItemRow[]>(() =>
        (feeType?.items ?? []).map(toRow),
    );
    const [amount, setAmount] = useState(
        feeType ? toPesoInput(feeType.amount) : '',
    );

    const centavos = (value: string) =>
        Math.round((Number.parseFloat(value) || 0) * 100);
    const total = rows.reduce((sum, row) => sum + centavos(row.amount), 0);
    const totalsBy = (allocation: ShareAllocation) =>
        rows
            .filter((row) => row.allocation === allocation)
            .reduce((sum, row) => sum + centavos(row.amount), 0);

    const update = (key: number, changes: Partial<ItemRow>) =>
        setRows((current) =>
            current.map((row) =>
                row.key === key ? { ...row, ...changes } : row,
            ),
        );
    const add = () =>
        setRows((current) => [
            ...current,
            { key: nextKey++, name: '', amount: '', allocation: '' },
        ]);
    const remove = (key: number) =>
        setRows((current) => current.filter((row) => row.key !== key));

    const itemErrors = Object.entries(errors)
        .filter(([field]) => field.startsWith('items.'))
        .map(([, message]) => message);

    return (
        <div className="flex flex-col gap-3 sm:col-span-2">
            {rows.length === 0 ? (
                <Field
                    label="Amount (₱)"
                    htmlFor="amount"
                    error={errors.amount}
                    required
                >
                    <Input
                        id="amount"
                        name="amount"
                        type="number"
                        step="0.01"
                        min="1"
                        value={amount}
                        onChange={(event) => setAmount(event.target.value)}
                        required
                    />
                </Field>
            ) : (
                <input
                    type="hidden"
                    name="amount"
                    value={(total / 100).toFixed(2)}
                />
            )}

            <div className="rounded-lg border border-line">
                <div className="flex items-center justify-between gap-3 border-b border-line px-3 py-2">
                    <p className="text-sm font-medium">Line items</p>
                    <Button size="sm" variant="ghost" onClick={add}>
                        <PlusIcon className="size-4" /> Add item
                    </Button>
                </div>
                {rows.length === 0 ? (
                    <p className="px-3 py-3 text-xs text-fg-subtle">
                        No line items: the whole amount stays with the club. Add
                        items (e.g. National Dues, District Governor) to itemize
                        the fee and send each part to the right level.
                    </p>
                ) : (
                    <div className="divide-y divide-line">
                        {rows.map((row, index) => (
                            <div
                                key={row.key}
                                className="grid grid-cols-12 items-center gap-2 px-3 py-2"
                            >
                                <Input
                                    aria-label="Item name"
                                    name={`items[${index}][name]`}
                                    value={row.name}
                                    onChange={(event) =>
                                        update(row.key, {
                                            name: event.target.value,
                                        })
                                    }
                                    placeholder="e.g. National Dues"
                                    className="col-span-12 sm:col-span-5"
                                />
                                <Select
                                    aria-label="Goes to"
                                    name={`items[${index}][allocation]`}
                                    placeholder="Goes to…"
                                    options={allocations}
                                    value={row.allocation}
                                    onChange={(event) =>
                                        update(row.key, {
                                            allocation: event.target
                                                .value as ShareAllocation,
                                        })
                                    }
                                    className="col-span-6 sm:col-span-3"
                                />
                                <Input
                                    aria-label="Amount"
                                    name={`items[${index}][amount]`}
                                    type="number"
                                    step="0.01"
                                    min="0.01"
                                    value={row.amount}
                                    onChange={(event) =>
                                        update(row.key, {
                                            amount: event.target.value,
                                        })
                                    }
                                    placeholder="0.00"
                                    className="col-span-4 text-right sm:col-span-3"
                                />
                                <button
                                    type="button"
                                    onClick={() => remove(row.key)}
                                    aria-label="Remove item"
                                    className="col-span-2 justify-self-end rounded-md px-2 py-1 text-fg-subtle hover:bg-surface-muted hover:text-red-600 sm:col-span-1"
                                >
                                    ✕
                                </button>
                            </div>
                        ))}
                        <div className="flex flex-wrap items-center justify-between gap-2 bg-surface-muted/50 px-3 py-2 text-xs text-fg-muted">
                            <span className="flex flex-wrap gap-x-3">
                                {(
                                    [
                                        'national',
                                        'region',
                                        'district',
                                        'club',
                                    ] as const
                                ).map((allocation) =>
                                    totalsBy(allocation) > 0 ? (
                                        <span key={allocation}>
                                            {
                                                allocations.find(
                                                    (option) =>
                                                        option.value ===
                                                        allocation,
                                                )?.label
                                            }{' '}
                                            {money(totalsBy(allocation))}
                                        </span>
                                    ) : null,
                                )}
                            </span>
                            <span className="text-sm font-semibold text-fg">
                                Total {money(total)}
                            </span>
                        </div>
                    </div>
                )}
                {itemErrors.length > 0 && (
                    <div className="border-t border-line px-3 py-2">
                        <InputError message={itemErrors[0]} />
                    </div>
                )}
            </div>
            <p className="text-xs text-fg-subtle">
                Changes apply to billings issued from now on. Billings already
                issued keep their breakdown.
            </p>
        </div>
    );
}
