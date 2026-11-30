import { Form, Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import { FilterBar } from '@/components/filter-bar';
import { ReasonDialog } from '@/components/reason-dialog';
import { StatusBadge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, EmptyState, PageHeader } from '@/components/ui/card';
import { Field, Input, Select } from '@/components/ui/form';
import { Modal } from '@/components/ui/modal';
import { Pagination, Table, Td, Th, Tr } from '@/components/ui/table';
import { useCan } from '@/hooks/use-can';
import { date, datetime, money } from '@/lib/format';
import { cancel, generate, waive } from '@/routes/billings';
import { overdue as remindOverdue } from '@/routes/billings/reminders';
import { show as showMember } from '@/routes/members';
import type { Billing, Chapter, FeeType, Option, Paginated } from '@/types';

type Props = {
    billings: Paginated<Billing>;
    filters: Record<string, string>;
    statuses: Option[];
    feeTypes: FeeType[];
    chapters: Chapter[];
    suggestedPeriods: Record<number, { period: string; due_date: string }>;
};

export default function BillingsIndex({
    billings,
    filters,
    statuses,
    feeTypes,
    chapters,
    suggestedPeriods,
}: Props) {
    const can = useCan();
    const [generateOpen, setGenerateOpen] = useState(false);
    const [remindOpen, setRemindOpen] = useState(false);
    const [feeTypeId, setFeeTypeId] = useState<string>('');
    const [closing, setClosing] = useState<{
        billing: Billing;
        mode: 'waive' | 'cancel';
    } | null>(null);
    const suggestion = feeTypeId
        ? suggestedPeriods[Number(feeTypeId)]
        : undefined;

    return (
        <>
            <Head title="Billings" />
            <PageHeader
                title="Billings"
                description="Dues and fees charged to members."
                actions={
                    can('billings.manage') && (
                        <>
                            <Button
                                variant="outline"
                                onClick={() => setRemindOpen(true)}
                            >
                                Send overdue reminders
                            </Button>
                            <Button onClick={() => setGenerateOpen(true)}>
                                Generate billings
                            </Button>
                        </>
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
                            name: 'fee_type_id',
                            label: 'Fee type',
                            type: 'select',
                            options: feeTypes.map((f) => ({
                                value: f.id,
                                label: f.name,
                            })),
                        },
                        { name: 'period_label', label: 'Period', type: 'text' },
                        {
                            name: 'overdue',
                            label: 'Overdue only',
                            type: 'boolean',
                        },
                    ]}
                />
                {billings.data.length === 0 ? (
                    <EmptyState title="No billings found" />
                ) : (
                    <Table>
                        <thead>
                            <tr>
                                <Th>Reference</Th>
                                <Th>Member</Th>
                                <Th>Description</Th>
                                <Th>Due</Th>
                                <Th className="text-right">Amount</Th>
                                <Th className="text-right">Balance</Th>
                                <Th>Status</Th>
                                <Th>Last reminded</Th>
                                <Th />
                            </tr>
                        </thead>
                        <tbody>
                            {billings.data.map((billing) => {
                                const closable =
                                    billing.amount_paid === 0 &&
                                    (billing.status === 'unpaid' ||
                                        billing.status === 'partially_paid');

                                return (
                                    <Tr key={billing.id}>
                                        <Td className="font-mono text-xs">
                                            {billing.reference_no}
                                        </Td>
                                        <Td>
                                            {billing.member && (
                                                <Link
                                                    href={showMember.url(
                                                        billing.member.id,
                                                    )}
                                                    className="hover:text-brand-700 dark:hover:text-brand-300"
                                                >
                                                    <span className="font-medium">
                                                        {
                                                            billing.member
                                                                .full_name
                                                        }
                                                    </span>
                                                    <span className="block text-xs text-fg-subtle">
                                                        {
                                                            billing.member
                                                                .member_no
                                                        }
                                                    </span>
                                                </Link>
                                            )}
                                        </Td>
                                        <Td>
                                            {billing.description}
                                            {billing.period_label && (
                                                <span className="text-fg-subtle">
                                                    {' '}
                                                    · {billing.period_label}
                                                </span>
                                            )}
                                        </Td>
                                        <Td>{date(billing.due_date)}</Td>
                                        <Td className="text-right tabular-nums">
                                            {money(billing.amount)}
                                        </Td>
                                        <Td className="text-right font-medium tabular-nums">
                                            {money(billing.balance)}
                                        </Td>
                                        <Td>
                                            <StatusBadge
                                                status={billing.status}
                                            />
                                        </Td>
                                        <Td
                                            className="text-fg-muted"
                                            title={
                                                billing.last_reminded_at
                                                    ? datetime(
                                                          billing.last_reminded_at,
                                                      )
                                                    : undefined
                                            }
                                        >
                                            {billing.last_reminded_at
                                                ? date(billing.last_reminded_at)
                                                : '—'}
                                        </Td>
                                        <Td className="text-right whitespace-nowrap">
                                            {can('billings.manage') &&
                                                closable && (
                                                    <>
                                                        <Button
                                                            size="sm"
                                                            variant="ghost"
                                                            onClick={() =>
                                                                setClosing({
                                                                    billing,
                                                                    mode: 'waive',
                                                                })
                                                            }
                                                        >
                                                            Waive
                                                        </Button>
                                                        <Button
                                                            size="sm"
                                                            variant="ghost"
                                                            className="text-red-600"
                                                            onClick={() =>
                                                                setClosing({
                                                                    billing,
                                                                    mode: 'cancel',
                                                                })
                                                            }
                                                        >
                                                            Cancel
                                                        </Button>
                                                    </>
                                                )}
                                        </Td>
                                    </Tr>
                                );
                            })}
                        </tbody>
                    </Table>
                )}
                <Pagination page={billings} />
            </Card>

            <Modal
                open={generateOpen}
                onClose={() => setGenerateOpen(false)}
                title="Generate billings"
                description="Bills every active member for the selected fee and period. Members already billed for that period are skipped."
            >
                <Form
                    {...generate.form()}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setGenerateOpen(false)}
                    className="grid gap-4 sm:grid-cols-2"
                >
                    {({ errors, processing }) => (
                        <>
                            <Field
                                label="Fee type"
                                htmlFor="fee_type_id"
                                error={errors.fee_type_id}
                                required
                                className="sm:col-span-2"
                            >
                                <Select
                                    id="fee_type_id"
                                    name="fee_type_id"
                                    required
                                    placeholder="Select a fee"
                                    value={feeTypeId}
                                    onChange={(event) =>
                                        setFeeTypeId(event.target.value)
                                    }
                                    options={feeTypes
                                        .filter((f) => f.is_active)
                                        .map((f) => ({
                                            value: f.id,
                                            label: `${f.name} — ${money(f.amount)}`,
                                        }))}
                                />
                            </Field>
                            <Field
                                label="Period"
                                htmlFor="period_label"
                                error={errors.period_label}
                                required
                                hint="e.g. 2026-11, 2026-Q4, 2026"
                            >
                                <Input
                                    id="period_label"
                                    name="period_label"
                                    required
                                    key={`p-${feeTypeId}`}
                                    defaultValue={suggestion?.period ?? ''}
                                />
                            </Field>
                            <Field
                                label="Due date"
                                htmlFor="due_date"
                                error={errors.due_date}
                            >
                                <Input
                                    id="due_date"
                                    name="due_date"
                                    type="date"
                                    key={`d-${feeTypeId}`}
                                    defaultValue={suggestion?.due_date ?? ''}
                                />
                            </Field>
                            <Field
                                label="Club"
                                htmlFor="chapter_id"
                                error={errors.chapter_id}
                                className="sm:col-span-2"
                            >
                                <Select
                                    id="chapter_id"
                                    name="chapter_id"
                                    placeholder="All my clubs"
                                    options={chapters.map((c) => ({
                                        value: c.id,
                                        label: c.name,
                                    }))}
                                />
                            </Field>
                            <div className="flex justify-end gap-2 sm:col-span-2">
                                <Button
                                    variant="ghost"
                                    onClick={() => setGenerateOpen(false)}
                                >
                                    Cancel
                                </Button>
                                <Button type="submit" loading={processing}>
                                    Generate
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </Modal>

            <Modal
                open={remindOpen}
                onClose={() => setRemindOpen(false)}
                title="Send overdue reminders"
                description="Emails every active member with overdue dues a list of what they owe. Members already reminded today are skipped."
            >
                <Form
                    {...remindOverdue.form()}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setRemindOpen(false)}
                    className="grid gap-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <Field
                                label="Club"
                                htmlFor="remind_chapter_id"
                                error={errors.chapter_id}
                            >
                                <Select
                                    id="remind_chapter_id"
                                    name="chapter_id"
                                    placeholder="All my clubs"
                                    options={chapters.map((c) => ({
                                        value: c.id,
                                        label: c.name,
                                    }))}
                                />
                            </Field>
                            <div className="flex justify-end gap-2">
                                <Button
                                    variant="ghost"
                                    onClick={() => setRemindOpen(false)}
                                >
                                    Cancel
                                </Button>
                                <Button type="submit" loading={processing}>
                                    Send reminders
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </Modal>

            {closing && (
                <ReasonDialog
                    open
                    onClose={() => setClosing(null)}
                    title={
                        closing.mode === 'waive'
                            ? `Waive ${closing.billing.reference_no}?`
                            : `Cancel ${closing.billing.reference_no}?`
                    }
                    description={
                        closing.mode === 'waive'
                            ? 'The member will no longer owe this amount. It stays on their statement as waived.'
                            : 'Use this for billings created in error.'
                    }
                    action={
                        closing.mode === 'waive'
                            ? waive.form(closing.billing.id)
                            : cancel.form(closing.billing.id)
                    }
                    confirmLabel={
                        closing.mode === 'waive'
                            ? 'Waive billing'
                            : 'Cancel billing'
                    }
                    destructive={closing.mode === 'cancel'}
                />
            )}
        </>
    );
}
