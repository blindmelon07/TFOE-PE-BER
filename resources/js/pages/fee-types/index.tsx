import { Form, Head, router } from '@inertiajs/react';
import { useState } from 'react';
import { PlusIcon } from '@/components/icons';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, EmptyState, PageHeader } from '@/components/ui/card';
import { Checkbox, Field, Input, Select, Textarea } from '@/components/ui/form';
import { Modal } from '@/components/ui/modal';
import { Table, Td, Th, Tr } from '@/components/ui/table';
import { money, number, toPesoInput } from '@/lib/format';
import { destroy, store, update } from '@/routes/fee-types';
import type { FeeType, Option } from '@/types';

export default function FeeTypesIndex({
    feeTypes,
    frequencies,
}: {
    feeTypes: FeeType[];
    frequencies: Option[];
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
                                        {feeType.district_share +
                                            feeType.region_share >
                                        0 ? (
                                            <>
                                                <p>
                                                    District{' '}
                                                    {money(
                                                        feeType.district_share,
                                                    )}
                                                </p>
                                                <p>
                                                    Region{' '}
                                                    {money(
                                                        feeType.region_share,
                                                    )}
                                                </p>
                                            </>
                                        ) : (
                                            'Club keeps all'
                                        )}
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
                                    defaultValue={
                                        current
                                            ? toPesoInput(current.amount)
                                            : ''
                                    }
                                    required
                                />
                            </Field>
                            <Field
                                label="District share (₱)"
                                htmlFor="district_share"
                                error={errors.district_share}
                            >
                                <Input
                                    id="district_share"
                                    name="district_share"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    defaultValue={
                                        current
                                            ? toPesoInput(
                                                  current.district_share,
                                              )
                                            : '0'
                                    }
                                />
                            </Field>
                            <Field
                                label="Regional share (₱)"
                                htmlFor="region_share"
                                error={errors.region_share}
                            >
                                <Input
                                    id="region_share"
                                    name="region_share"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    defaultValue={
                                        current
                                            ? toPesoInput(current.region_share)
                                            : '0'
                                    }
                                />
                            </Field>
                            <p className="-mt-2 text-xs text-fg-subtle sm:col-span-2">
                                Fixed amounts remitted to the district and the
                                region from each fully paid billing. The club
                                keeps the rest. Changes apply to billings issued
                                from now on.
                            </p>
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
