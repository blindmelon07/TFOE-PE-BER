import { Head } from '@inertiajs/react';
import { OrgLogo } from '@/components/org-logo';
import { date, datetime } from '@/lib/format';
import { cn } from '@/lib/utils';

type VerifiedDocument = {
    document_no: string;
    type: string;
    issued_at: string;
    valid_until: string | null;
    revoked: boolean;
    revoke_reason: string | null;
    expired: boolean;
    member: {
        member_no: string;
        full_name: string;
        chapter: string;
        status: string;
    };
};

export default function VerifyDocument({
    orgName,
    document,
}: {
    orgName: string;
    document: VerifiedDocument | null;
}) {
    const state = !document
        ? 'unknown'
        : document.revoked
          ? 'revoked'
          : document.expired
            ? 'expired'
            : 'valid';

    const banner = {
        valid: {
            title: 'Authentic document',
            text: 'This document was issued by the organization and is valid.',
            className: 'bg-emerald-600',
        },
        expired: {
            title: 'Document expired',
            text: 'This document is authentic but its validity period has ended.',
            className: 'bg-amber-600',
        },
        revoked: {
            title: 'Document revoked',
            text:
                document?.revoke_reason ?? 'This document is no longer valid.',
            className: 'bg-red-600',
        },
        unknown: {
            title: 'Document not found',
            text: 'No document matches this verification code. It may be forged or mistyped.',
            className: 'bg-red-600',
        },
    }[state];

    return (
        <>
            <Head title="Verify document" />
            <div className="flex min-h-screen items-center justify-center px-4 py-12">
                <div className="w-full max-w-md overflow-hidden rounded-2xl border border-line bg-surface shadow-lg">
                    <div
                        className={cn('px-6 py-6 text-white', banner.className)}
                    >
                        <OrgLogo className="mb-3 size-16 rounded-full bg-white/90 p-0.5" />
                        <p className="text-xs font-medium tracking-wider uppercase opacity-80">
                            {orgName} · Document verification
                        </p>
                        <h1 className="mt-1 text-2xl font-semibold">
                            {banner.title}
                        </h1>
                        <p className="mt-1 text-sm opacity-90">{banner.text}</p>
                    </div>
                    {document && (
                        <dl className="divide-y divide-line px-6 text-sm">
                            {[
                                ['Document', document.type],
                                ['Document No.', document.document_no],
                                ['Issued to', document.member.full_name],
                                ['Member No.', document.member.member_no],
                                ['Chapter', document.member.chapter],
                                ['Membership status', document.member.status],
                                ['Issued on', datetime(document.issued_at)],
                                [
                                    'Valid until',
                                    document.valid_until
                                        ? date(document.valid_until)
                                        : 'No expiry',
                                ],
                            ].map(([label, value]) => (
                                <div
                                    key={label}
                                    className="flex justify-between gap-4 py-3"
                                >
                                    <dt className="text-fg-muted">{label}</dt>
                                    <dd className="text-right font-medium">
                                        {value}
                                    </dd>
                                </div>
                            ))}
                        </dl>
                    )}
                </div>
            </div>
        </>
    );
}
