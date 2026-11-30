import { Form, Head, Link, usePage } from '@inertiajs/react';
import { DownloadIcon } from '@/components/icons';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardBody,
    CardHeader,
    PageHeader,
    StatCard,
} from '@/components/ui/card';
import { Field, Input } from '@/components/ui/form';
import { Table, Td, Th, Tr } from '@/components/ui/table';
import { index } from '@/routes/members';
import { store, template } from '@/routes/members/import';
import type { ImportRowIssue } from '@/types';

type Props = {
    clubs: { id: number; name: string; code: string }[];
    usesClubCode: boolean;
    maxRows: number;
};

const columns: { name: string; note: string }[] = [
    { name: 'Member No', note: 'Leave blank to assign one automatically' },
    { name: 'First Name', note: 'Required' },
    { name: 'Middle Name', note: '' },
    { name: 'Last Name', note: 'Required' },
    { name: 'Suffix', note: 'Jr., III' },
    { name: 'Alias', note: 'Fraternal name' },
    { name: 'Batch', note: 'e.g. Batch 2024' },
    { name: 'Birthdate', note: 'YYYY-MM-DD or an Excel date' },
    { name: 'Gender', note: 'Male, Female, or Other' },
    { name: 'Civil Status', note: 'Single, Married, Widowed, Separated' },
    { name: 'Address', note: '' },
    { name: 'Mobile', note: '09XXXXXXXXX' },
    { name: 'Email', note: '' },
    { name: 'Date Inducted', note: 'YYYY-MM-DD or an Excel date' },
    { name: 'Status', note: 'Blank means Active' },
    { name: 'Club Code', note: '' },
];

export default function MemberImport({ clubs, usesClubCode, maxRows }: Props) {
    const result = usePage().flash.importResult;

    return (
        <>
            <Head title="Import members" />
            <PageHeader
                title="Import members"
                description={
                    usesClubCode
                        ? 'Add many members at once from a spreadsheet. Each row is placed in the club named by its club code.'
                        : `Add many members at once from a spreadsheet. Everyone is added to ${clubs[0]?.name ?? 'your club'}.`
                }
                actions={
                    <Link
                        href={index.url()}
                        className="text-sm text-fg-muted hover:text-fg"
                    >
                        Back to members
                    </Link>
                }
            />

            {result && (
                <div className="mb-6 flex flex-col gap-6">
                    <div className="grid gap-4 sm:grid-cols-3">
                        <StatCard
                            label="Created"
                            value={result.created}
                            tone="success"
                        />
                        <StatCard
                            label="Skipped (already exist)"
                            value={result.skipped.length}
                            tone="warning"
                        />
                        <StatCard
                            label="Failed"
                            value={result.failed.length}
                            tone={
                                result.failed.length > 0 ? 'warning' : 'default'
                            }
                        />
                    </div>
                    {result.failed.length > 0 && (
                        <IssueTable
                            title="Failed rows"
                            description="Fix these rows and import them again. Rows already created will be skipped."
                            issues={result.failed}
                        />
                    )}
                    {result.skipped.length > 0 && (
                        <IssueTable
                            title="Skipped rows"
                            description="These match a member already on record, so they were left out."
                            issues={result.skipped}
                        />
                    )}
                </div>
            )}

            <div className="grid gap-6 lg:grid-cols-3">
                <Card className="lg:col-span-1">
                    <CardHeader title="Upload" />
                    <CardBody>
                        <ol className="mb-5 flex list-decimal flex-col gap-1.5 pl-5 text-sm text-fg-muted">
                            <li>Download the template.</li>
                            <li>Fill in one member per row.</li>
                            <li>Upload the file here.</li>
                        </ol>
                        <a
                            href={template.url()}
                            className="mb-6 inline-flex items-center gap-2 text-sm font-medium text-brand-700 hover:underline dark:text-brand-300"
                        >
                            <DownloadIcon className="size-4" /> Download
                            template (.xlsx)
                        </a>
                        <Form
                            {...store.form()}
                            resetOnSuccess
                            className="flex flex-col gap-4"
                        >
                            {({ errors, processing }) => (
                                <>
                                    <Field
                                        label="Spreadsheet"
                                        htmlFor="file"
                                        error={errors.file}
                                        hint={`Excel or CSV, up to ${maxRows.toLocaleString()} rows`}
                                        required
                                    >
                                        <Input
                                            id="file"
                                            name="file"
                                            type="file"
                                            accept=".xlsx,.xls,.csv"
                                            required
                                            className="py-1.5 file:mr-3 file:rounded-md file:border-0 file:bg-surface-muted file:px-2 file:py-1 file:text-xs"
                                        />
                                    </Field>
                                    <Button type="submit" loading={processing}>
                                        Import members
                                    </Button>
                                </>
                            )}
                        </Form>
                    </CardBody>
                </Card>

                <Card className="lg:col-span-2">
                    <CardHeader
                        title="Template columns"
                        description="Rows with the same member no., or the same name and birthdate, as an existing member are skipped."
                    />
                    <Table>
                        <thead>
                            <tr>
                                <Th>Column</Th>
                                <Th>Notes</Th>
                            </tr>
                        </thead>
                        <tbody>
                            {columns.map((column) => (
                                <Tr key={column.name}>
                                    <Td className="font-medium whitespace-nowrap">
                                        {column.name}
                                    </Td>
                                    <Td className="text-fg-muted">
                                        {column.name === 'Club Code'
                                            ? usesClubCode
                                                ? `Required. One of: ${clubs.map((club) => club.code).join(', ')}`
                                                : 'Ignored. Members go to your club.'
                                            : column.note || '—'}
                                    </Td>
                                </Tr>
                            ))}
                        </tbody>
                    </Table>
                </Card>
            </div>
        </>
    );
}

function IssueTable({
    title,
    description,
    issues,
}: {
    title: string;
    description: string;
    issues: ImportRowIssue[];
}) {
    return (
        <Card>
            <CardHeader title={title} description={description} />
            <Table>
                <thead>
                    <tr>
                        <Th>Row</Th>
                        <Th>Name</Th>
                        <Th>Reason</Th>
                    </tr>
                </thead>
                <tbody>
                    {issues.map((issue) => (
                        <Tr key={issue.row}>
                            <Td className="font-mono text-xs">{issue.row}</Td>
                            <Td>{issue.name || '—'}</Td>
                            <Td className="text-fg-muted">{issue.reason}</Td>
                        </Tr>
                    ))}
                </tbody>
            </Table>
        </Card>
    );
}
