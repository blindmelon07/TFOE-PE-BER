import { Head } from '@inertiajs/react';
import { Card, EmptyState, PageHeader } from '@/components/ui/card';
import { Table, Td, Th, Tr } from '@/components/ui/table';
import { formatValue } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { ReportColumn, SummaryItem } from '@/types';

type Props = {
    columns: ReportColumn[];
    rows: Record<string, unknown>[];
    summary: SummaryItem[];
};

export default function PortalStatement({ columns, rows, summary }: Props) {
    return (
        <>
            <Head title="Statement of account" />
            <PageHeader
                title="Statement of account"
                description="All charges and payments on your account, with a running balance."
            />

            <div className="mb-6 grid gap-3 sm:grid-cols-3">
                {summary.map((item) => (
                    <Card key={item.label} className="p-4">
                        <p className="text-xs font-medium tracking-wide text-fg-subtle uppercase">
                            {item.label}
                        </p>
                        <p className="mt-1 text-lg font-semibold tabular-nums">
                            {formatValue(item.value, item.format)}
                        </p>
                    </Card>
                ))}
            </div>

            <Card>
                {rows.length === 0 ? (
                    <EmptyState title="No transactions yet" />
                ) : (
                    <Table>
                        <thead>
                            <tr>
                                {columns.map((column) => (
                                    <Th
                                        key={column.key}
                                        className={cn(
                                            column.align === 'right' &&
                                                'text-right',
                                        )}
                                    >
                                        {column.label}
                                    </Th>
                                ))}
                            </tr>
                        </thead>
                        <tbody>
                            {rows.map((row, index) => (
                                <Tr key={index}>
                                    {columns.map((column) => (
                                        <Td
                                            key={column.key}
                                            className={cn(
                                                column.align === 'right' &&
                                                    'text-right tabular-nums',
                                            )}
                                        >
                                            {column.format === 'money' &&
                                            Number(row[column.key]) === 0 &&
                                            column.key !== 'balance'
                                                ? ''
                                                : formatValue(
                                                      row[column.key],
                                                      column.format,
                                                  )}
                                        </Td>
                                    ))}
                                </Tr>
                            ))}
                        </tbody>
                    </Table>
                )}
            </Card>
        </>
    );
}
