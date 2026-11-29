import { Head } from '@inertiajs/react';
import { DownloadIcon, FileIcon } from '@/components/icons';
import { StatusBadge } from '@/components/ui/badge';
import { Card, EmptyState, PageHeader } from '@/components/ui/card';
import { date, titleCase } from '@/lib/format';
import { download } from '@/routes/documents';
import type { GeneratedDocument } from '@/types';

export default function PortalDocuments({
    documents,
}: {
    documents: GeneratedDocument[];
}) {
    return (
        <>
            <Head title="My documents" />
            <PageHeader
                title="My documents"
                description="Certificates, receipts, and ID cards issued to you. Need a new certificate? Ask your chapter secretary."
            />
            {documents.length === 0 ? (
                <Card>
                    <EmptyState title="No documents yet" />
                </Card>
            ) : (
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {documents.map((document) => (
                        <Card key={document.id} className="flex flex-col p-5">
                            <div className="flex items-start justify-between gap-3">
                                <div className="flex size-10 items-center justify-center rounded-lg bg-brand-50 text-brand-700 dark:bg-brand-950 dark:text-brand-300">
                                    <FileIcon className="size-5" />
                                </div>
                                <StatusBadge
                                    status={
                                        document.revoked_at
                                            ? 'revoked'
                                            : 'valid'
                                    }
                                />
                            </div>
                            <p className="mt-4 font-semibold">
                                {titleCase(document.type)}
                            </p>
                            <p className="font-mono text-xs text-fg-subtle">
                                {document.document_no}
                            </p>
                            <p className="mt-2 text-sm text-fg-muted">
                                Issued {date(document.issued_at)}
                                {document.valid_until &&
                                    ` · valid until ${date(document.valid_until)}`}
                            </p>
                            {!document.revoked_at && (
                                <a
                                    href={download.url(document.id)}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="mt-4 inline-flex items-center gap-2 text-sm font-medium text-brand-700 hover:underline dark:text-brand-300"
                                >
                                    <DownloadIcon className="size-4" /> Download
                                    PDF
                                </a>
                            )}
                        </Card>
                    ))}
                </div>
            )}
        </>
    );
}
