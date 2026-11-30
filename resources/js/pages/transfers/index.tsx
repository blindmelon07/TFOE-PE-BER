import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { Avatar } from '@/components/avatar';
import { FilterBar } from '@/components/filter-bar';
import { ReasonDialog } from '@/components/reason-dialog';
import { StatusBadge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, EmptyState, PageHeader } from '@/components/ui/card';
import { Pagination, Table, Td, Th, Tr } from '@/components/ui/table';
import { date } from '@/lib/format';
import { show as showMember } from '@/routes/members';
import { accept, cancel, decline } from '@/routes/transfers';
import type { MemberTransfer, Option, Paginated } from '@/types';

type TransferRow = MemberTransfer & {
    can_accept: boolean;
    can_cancel: boolean;
};

type Props = {
    transfers: Paginated<TransferRow>;
    filters: Record<string, string>;
    statuses: Option[];
    isClubOfficer: boolean;
};

type Dialog = { kind: 'decline' | 'cancel'; transfer: TransferRow } | null;

export default function TransfersIndex({
    transfers,
    filters,
    statuses,
    isClubOfficer,
}: Props) {
    const { errors } = usePage().props as { errors: Record<string, string> };
    const [dialog, setDialog] = useState<Dialog>(null);
    const [accepting, setAccepting] = useState<number | null>(null);
    const firstError = Object.values(errors)[0];

    return (
        <>
            <Head title="Transfers" />
            <PageHeader
                title="Member transfers"
                description="Members moving between clubs. The sending club requests a transfer and the receiving club accepts it."
            />

            {firstError && (
                <p
                    role="alert"
                    className="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700 dark:bg-red-950/50 dark:text-red-300"
                >
                    {firstError}
                </p>
            )}

            <Card>
                <FilterBar
                    values={filters}
                    fields={[
                        ...(isClubOfficer
                            ? [
                                  {
                                      name: 'direction',
                                      label: 'Direction',
                                      type: 'select' as const,
                                      options: [
                                          {
                                              value: 'incoming',
                                              label: 'Coming to my club',
                                          },
                                          {
                                              value: 'outgoing',
                                              label: 'Leaving my club',
                                          },
                                      ],
                                  },
                              ]
                            : []),
                        {
                            name: 'status',
                            label: 'Status',
                            type: 'select',
                            options: statuses,
                        },
                    ]}
                />
                {transfers.data.length === 0 ? (
                    <EmptyState
                        title="No transfers"
                        description="Request a transfer from a member's page."
                    />
                ) : (
                    <Table>
                        <thead>
                            <tr>
                                <Th>Member</Th>
                                <Th>From</Th>
                                <Th>To</Th>
                                <Th>Requested</Th>
                                <Th>Status</Th>
                                <Th />
                            </tr>
                        </thead>
                        <tbody>
                            {transfers.data.map((transfer) => (
                                <Tr key={transfer.id}>
                                    <Td>
                                        <Link
                                            href={showMember.url(
                                                transfer.member_id,
                                            )}
                                            className="flex items-center gap-3"
                                        >
                                            {transfer.member && (
                                                <Avatar
                                                    member={transfer.member}
                                                />
                                            )}
                                            <div className="min-w-0">
                                                <p className="truncate font-medium text-fg hover:text-brand-700 dark:hover:text-brand-300">
                                                    {transfer.member
                                                        ?.full_name ?? '—'}
                                                </p>
                                                <p className="truncate font-mono text-xs text-fg-subtle">
                                                    {transfer.member?.member_no}
                                                </p>
                                            </div>
                                        </Link>
                                    </Td>
                                    <Td>{transfer.from_chapter?.name}</Td>
                                    <Td>{transfer.to_chapter?.name}</Td>
                                    <Td className="whitespace-nowrap">
                                        <p>{date(transfer.created_at)}</p>
                                        <p className="text-xs text-fg-subtle">
                                            {transfer.requester?.name ??
                                                'System'}
                                        </p>
                                    </Td>
                                    <Td>
                                        <StatusBadge status={transfer.status} />
                                        {(transfer.decision_note ||
                                            transfer.reason) && (
                                            <p className="mt-1 max-w-xs text-xs text-fg-subtle">
                                                {transfer.decision_note ??
                                                    transfer.reason}
                                            </p>
                                        )}
                                    </Td>
                                    <Td className="text-right whitespace-nowrap">
                                        <div className="flex justify-end gap-2">
                                            {transfer.can_accept && (
                                                <>
                                                    <Button
                                                        size="sm"
                                                        loading={
                                                            accepting ===
                                                            transfer.id
                                                        }
                                                        onClick={() => {
                                                            setAccepting(
                                                                transfer.id,
                                                            );
                                                            router.post(
                                                                accept.url(
                                                                    transfer.id,
                                                                ),
                                                                {},
                                                                {
                                                                    preserveScroll: true,
                                                                    onFinish:
                                                                        () =>
                                                                            setAccepting(
                                                                                null,
                                                                            ),
                                                                },
                                                            );
                                                        }}
                                                    >
                                                        Accept
                                                    </Button>
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        onClick={() =>
                                                            setDialog({
                                                                kind: 'decline',
                                                                transfer,
                                                            })
                                                        }
                                                    >
                                                        Decline
                                                    </Button>
                                                </>
                                            )}
                                            {transfer.can_cancel && (
                                                <Button
                                                    size="sm"
                                                    variant="ghost"
                                                    onClick={() =>
                                                        setDialog({
                                                            kind: 'cancel',
                                                            transfer,
                                                        })
                                                    }
                                                >
                                                    Cancel
                                                </Button>
                                            )}
                                        </div>
                                    </Td>
                                </Tr>
                            ))}
                        </tbody>
                    </Table>
                )}
                <Pagination page={transfers} />
            </Card>

            {dialog && (
                <ReasonDialog
                    open
                    onClose={() => setDialog(null)}
                    title={
                        dialog.kind === 'decline'
                            ? 'Decline transfer'
                            : 'Cancel transfer'
                    }
                    description={`${dialog.transfer.member?.full_name ?? 'Member'}: ${dialog.transfer.from_chapter?.name} → ${dialog.transfer.to_chapter?.name}`}
                    action={
                        dialog.kind === 'decline'
                            ? decline.form(dialog.transfer.id)
                            : cancel.form(dialog.transfer.id)
                    }
                    confirmLabel={
                        dialog.kind === 'decline'
                            ? 'Decline transfer'
                            : 'Cancel transfer'
                    }
                />
            )}
        </>
    );
}
