import { Head, Link } from '@inertiajs/react';
import { ChartIcon } from '@/components/icons';
import { Badge } from '@/components/ui/badge';
import { Card, PageHeader } from '@/components/ui/card';
import { show } from '@/routes/reports';

type ReportInfo = {
    key: string;
    title: string;
    description: string;
    financial: boolean;
};

export default function ReportsIndex({ reports }: { reports: ReportInfo[] }) {
    return (
        <>
            <Head title="Reports" />
            <PageHeader
                title="Reports"
                description="Preview on screen, then export to PDF, Excel, or CSV."
            />
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                {reports.map((report) => (
                    <Link
                        key={report.key}
                        href={show.url(report.key)}
                        className="group"
                    >
                        <Card className="h-full p-5 transition-shadow group-hover:shadow-md">
                            <div className="flex items-start justify-between gap-3">
                                <div className="flex size-10 items-center justify-center rounded-lg bg-brand-50 text-brand-700 dark:bg-brand-950 dark:text-brand-300">
                                    <ChartIcon className="size-5" />
                                </div>
                                {report.financial && (
                                    <Badge tone="amber">Financial</Badge>
                                )}
                            </div>
                            <h2 className="mt-4 font-semibold text-fg group-hover:text-brand-700 dark:group-hover:text-brand-300">
                                {report.title}
                            </h2>
                            <p className="mt-1 text-sm text-fg-muted">
                                {report.description}
                            </p>
                        </Card>
                    </Link>
                ))}
            </div>
        </>
    );
}
