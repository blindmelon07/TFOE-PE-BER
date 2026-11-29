import { Head } from '@inertiajs/react';
import { useState } from 'react';
import { FilterBar } from '@/components/filter-bar';
import { DownloadIcon } from '@/components/icons';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    DescriptionList,
    EmptyState,
    PageHeader,
} from '@/components/ui/card';
import { Modal } from '@/components/ui/modal';
import { Pagination, Table, Td, Th, Tr } from '@/components/ui/table';
import { datetime, displayValue as display, titleCase } from '@/lib/format';
import { exportMethod } from '@/routes/reports';
import type { Paginated, ReportFilterField } from '@/types';

type Log = {
    id: number;
    created_at: string;
    user: string | null;
    event: string;
    subject_type: string | null;
    subject_id: number | null;
    description: string | null;
    old_values: Record<string, unknown> | null;
    new_values: Record<string, unknown> | null;
    ip_address: string | null;
    user_agent: string | null;
    url: string | null;
};

type Props = {
    logs: Paginated<Log>;
    filters: Record<string, string>;
    filterFields: ReportFilterField[];
};

const eventTones: Record<
    string,
    'green' | 'blue' | 'red' | 'amber' | 'gray' | 'violet'
> = {
    created: 'green',
    updated: 'blue',
    deleted: 'red',
    login: 'gray',
    logout: 'gray',
    login_failed: 'amber',
    login_lockout: 'red',
    payment_paid: 'green',
    payment_voided: 'red',
};

export default function AuditLogsIndex({ logs, filters, filterFields }: Props) {
    const [selected, setSelected] = useState<Log | null>(null);
    const keys = selected
        ? Array.from(
              new Set([
                  ...Object.keys(selected.old_values ?? {}),
                  ...Object.keys(selected.new_values ?? {}),
              ]),
          )
        : [];

    return (
        <>
            <Head title="Audit Trail" />
            <PageHeader
                title="Audit trail"
                description="An immutable record of every change, sign-in, payment, and document."
                actions={
                    <a
                        href={exportMethod.url(
                            { report: 'audit-log', format: 'xlsx' },
                            { query: filters },
                        )}
                        className="inline-flex h-10 items-center gap-2 rounded-lg border border-line bg-surface px-4 text-sm font-medium hover:bg-surface-muted"
                    >
                        <DownloadIcon className="size-4" /> Export
                    </a>
                }
            />
            <Card>
                <FilterBar fields={filterFields} values={filters} />
                {logs.data.length === 0 ? (
                    <EmptyState title="No audit entries match" />
                ) : (
                    <Table>
                        <thead>
                            <tr>
                                <Th>When</Th>
                                <Th>User</Th>
                                <Th>Event</Th>
                                <Th>Record</Th>
                                <Th>Description</Th>
                                <Th>IP</Th>
                            </tr>
                        </thead>
                        <tbody>
                            {logs.data.map((log) => (
                                <Tr
                                    key={log.id}
                                    className="cursor-pointer"
                                    onClick={() => setSelected(log)}
                                >
                                    <Td className="whitespace-nowrap">
                                        {datetime(log.created_at)}
                                    </Td>
                                    <Td>
                                        {log.user ?? (
                                            <span className="text-fg-subtle">
                                                System
                                            </span>
                                        )}
                                    </Td>
                                    <Td>
                                        <Badge
                                            tone={
                                                eventTones[log.event] ??
                                                'violet'
                                            }
                                        >
                                            {titleCase(log.event)}
                                        </Badge>
                                    </Td>
                                    <Td className="text-xs whitespace-nowrap">
                                        {log.subject_type
                                            ? `${log.subject_type} #${log.subject_id}`
                                            : '—'}
                                    </Td>
                                    <Td className="max-w-md truncate">
                                        {log.description}
                                    </Td>
                                    <Td className="font-mono text-xs">
                                        {log.ip_address ?? '—'}
                                    </Td>
                                </Tr>
                            ))}
                        </tbody>
                    </Table>
                )}
                <Pagination page={logs} />
            </Card>

            <Modal
                open={selected !== null}
                onClose={() => setSelected(null)}
                title="Audit entry"
                description={selected?.description ?? undefined}
                size="lg"
            >
                {selected && (
                    <div className="flex flex-col gap-5">
                        <DescriptionList
                            items={[
                                {
                                    label: 'When',
                                    value: datetime(selected.created_at),
                                },
                                {
                                    label: 'User',
                                    value: selected.user ?? 'System',
                                },
                                {
                                    label: 'Event',
                                    value: titleCase(selected.event),
                                },
                                {
                                    label: 'Record',
                                    value: selected.subject_type
                                        ? `${selected.subject_type} #${selected.subject_id}`
                                        : '—',
                                },
                                {
                                    label: 'IP address',
                                    value: selected.ip_address ?? '—',
                                },
                                {
                                    label: 'URL',
                                    value: (
                                        <span className="text-xs break-all">
                                            {selected.url ?? '—'}
                                        </span>
                                    ),
                                },
                            ]}
                        />
                        {keys.length > 0 && (
                            <div className="overflow-hidden rounded-lg border border-line">
                                <table className="w-full text-left text-xs">
                                    <thead className="bg-surface-muted">
                                        <tr>
                                            <th className="px-3 py-2 font-semibold">
                                                Field
                                            </th>
                                            <th className="px-3 py-2 font-semibold">
                                                Before
                                            </th>
                                            <th className="px-3 py-2 font-semibold">
                                                After
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-line">
                                        {keys.map((key) => (
                                            <tr key={key}>
                                                <td className="px-3 py-2 font-medium">
                                                    {key}
                                                </td>
                                                <td className="px-3 py-2 break-all text-red-700 dark:text-red-300">
                                                    {display(
                                                        selected.old_values?.[
                                                            key
                                                        ],
                                                    )}
                                                </td>
                                                <td className="px-3 py-2 break-all text-emerald-700 dark:text-emerald-300">
                                                    {display(
                                                        selected.new_values?.[
                                                            key
                                                        ],
                                                    )}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                        {selected.user_agent && (
                            <p className="text-xs break-all text-fg-subtle">
                                {selected.user_agent}
                            </p>
                        )}
                    </div>
                )}
            </Modal>
        </>
    );
}
