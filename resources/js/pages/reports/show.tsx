import { Head, Link } from '@inertiajs/react';
import { FilterBar } from '@/components/filter-bar';
import { DownloadIcon } from '@/components/icons';
import { Card, EmptyState, PageHeader } from '@/components/ui/card';
import { Pagination, Table, Td, Th, Tr } from '@/components/ui/table';
import { formatValue } from '@/lib/format';
import { cn } from '@/lib/utils';
import { exportMethod, index } from '@/routes/reports';
import type {
    Paginated,
    ReportColumn,
    ReportFilterField,
    SummaryItem,
} from '@/types';

type Props = {
    reportKey: string;
    title: string;
    description: string;
    columns: ReportColumn[];
    filterFields: ReportFilterField[];
    filters: Record<string, string>;
    ready: boolean;
    summary: SummaryItem[];
    rows: Paginated<Record<string, unknown>>;
    formats: ('pdf' | 'xlsx' | 'csv')[];
};

export default function ReportShow({
    reportKey,
    title,
    description,
    columns,
    filterFields,
    filters,
    ready,
    formats,
    summary,
    rows,
}: Props) {
    const exportUrl = (format: 'pdf' | 'xlsx' | 'csv') =>
        exportMethod.url({ report: reportKey, format }, { query: filters });

    return (
        <>
            <Head title={title} />
            <PageHeader
                title={title}
                description={
                    <>
                        <Link
                            href={index.url()}
                            className="text-brand-700 hover:underline dark:text-brand-300"
                        >
                            Reports
                        </Link>{' '}
                        / {description}
                    </>
                }
                actions={
                    ready && (
                        <div className="flex overflow-hidden rounded-lg border border-line bg-surface shadow-xs">
                            {formats.map((format) => (
                                <a
                                    key={format}
                                    href={exportUrl(format)}
                                    className="flex items-center gap-1.5 border-l border-line px-3 py-2 text-sm font-medium first:border-l-0 hover:bg-surface-muted"
                                >
                                    <DownloadIcon className="size-4" />
                                    {format.toUpperCase()}
                                </a>
                            ))}
                        </div>
                    )
                }
            />

            {summary.length > 0 && (
                <div className="mb-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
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
            )}

            <Card>
                <FilterBar fields={filterFields} values={filters} />
                {!ready ? (
                    <EmptyState
                        title="Choose the required filters"
                        description="Fill in the fields marked with * and click Apply."
                    />
                ) : rows.data.length === 0 ? (
                    <EmptyState title="No records match these filters" />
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
                            {rows.data.map((row, rowIndex) => (
                                <Tr key={rowIndex}>
                                    {columns.map((column) => (
                                        <Td
                                            key={column.key}
                                            className={cn(
                                                column.align === 'right' &&
                                                    'text-right tabular-nums',
                                                column.format === 'money' &&
                                                    'tabular-nums',
                                            )}
                                        >
                                            {formatValue(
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
                {ready && <Pagination page={rows} />}
            </Card>
        </>
    );
}
