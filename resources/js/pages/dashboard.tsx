import { Head, Link } from '@inertiajs/react';
import { AnnouncementItem } from '@/components/announcement-item';
import { CollectionsChart } from '@/components/collections-chart';
import { PlusIcon } from '@/components/icons';
import { LinkButton } from '@/components/ui/button';
import {
    Card,
    CardBody,
    CardHeader,
    EmptyState,
    PageHeader,
    Skeleton,
    StatCard,
} from '@/components/ui/card';
import { useCan } from '@/hooks/use-can';
import { datetime, money, number, titleCase } from '@/lib/format';
import { index as announcementsIndex } from '@/routes/announcements';
import { index as auditLogs } from '@/routes/audit-logs';
import { create as createMember } from '@/routes/members';
import {
    create as recordPayment,
    index as payments,
    show as showPayment,
} from '@/routes/payments';
import type { Announcement, AuditEntry, Payment } from '@/types';

type Props = {
    stats: {
        active_members: number;
        total_members: number;
        collections_this_month: number | null;
        outstanding_total: number | null;
        overdue_members: number;
        pending_online: number | null;
    };
    monthlyCollections?: { month: string; label: string; total: number }[];
    recentPayments: Payment[];
    recentActivity: AuditEntry[];
    announcements: Announcement[];
};

export default function Dashboard({
    stats,
    monthlyCollections,
    recentPayments,
    recentActivity,
    announcements,
}: Props) {
    const can = useCan();

    return (
        <>
            <Head title="Dashboard" />
            <PageHeader
                title="Dashboard"
                description="A snapshot of membership and collections."
                actions={
                    <>
                        {can('members.manage') && (
                            <LinkButton
                                href={createMember.url()}
                                variant="outline"
                            >
                                <PlusIcon className="size-4" /> New member
                            </LinkButton>
                        )}
                        {can('payments.record') && (
                            <LinkButton href={recordPayment.url()}>
                                <PlusIcon className="size-4" /> Record payment
                            </LinkButton>
                        )}
                    </>
                }
            />

            {announcements.length > 0 && (
                <Card className="mb-6">
                    <CardHeader
                        title="Announcements"
                        description="Live notices from your clubs, district, and region"
                        actions={
                            <Link
                                href={announcementsIndex.url()}
                                className="text-sm font-medium text-brand-700 hover:underline dark:text-brand-300"
                            >
                                Manage
                            </Link>
                        }
                    />
                    <div className="divide-y divide-line">
                        {announcements.map((announcement) => (
                            <AnnouncementItem
                                key={announcement.id}
                                announcement={announcement}
                                compact
                            />
                        ))}
                    </div>
                </Card>
            )}

            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard
                    label="Active members"
                    value={number(stats.active_members)}
                    hint={`${number(stats.total_members)} total on record`}
                    tone="success"
                />
                {stats.collections_this_month !== null && (
                    <StatCard
                        label="Collected this month"
                        value={money(stats.collections_this_month)}
                        tone="brand"
                    />
                )}
                {stats.outstanding_total !== null && (
                    <StatCard
                        label="Outstanding dues"
                        value={money(stats.outstanding_total)}
                        hint={`${number(stats.overdue_members)} member(s) with overdue billings`}
                        tone="warning"
                    />
                )}
                {stats.pending_online !== null && (
                    <StatCard
                        label="Pending online payments"
                        value={number(stats.pending_online)}
                        hint="Awaiting PayMongo confirmation"
                    />
                )}
            </div>

            {can('payments.view') && (
                <div className="mt-6 grid gap-6 xl:grid-cols-5">
                    <Card className="xl:col-span-3">
                        <CardHeader
                            title="Collections"
                            description="Settled payments, last 12 months"
                        />
                        <CardBody>
                            {monthlyCollections === undefined ? (
                                <div className="flex h-56 items-end gap-2">
                                    {Array.from({ length: 12 }).map(
                                        (_, index) => (
                                            <Skeleton
                                                key={index}
                                                className="flex-1"
                                            />
                                        ),
                                    )}
                                </div>
                            ) : (
                                <CollectionsChart data={monthlyCollections} />
                            )}
                        </CardBody>
                    </Card>

                    <Card className="xl:col-span-2">
                        <CardHeader
                            title="Recent payments"
                            actions={
                                <Link
                                    href={payments.url()}
                                    className="text-sm font-medium text-brand-700 hover:underline dark:text-brand-300"
                                >
                                    View all
                                </Link>
                            }
                        />
                        {recentPayments.length === 0 ? (
                            <EmptyState title="No payments yet" />
                        ) : (
                            <ul className="divide-y divide-line">
                                {recentPayments.map((payment) => (
                                    <li key={payment.id}>
                                        <Link
                                            href={showPayment.url(payment.id)}
                                            className="flex items-center justify-between gap-3 px-5 py-3 hover:bg-surface-muted/50"
                                        >
                                            <div className="min-w-0">
                                                <p className="truncate text-sm font-medium">
                                                    {payment.member?.full_name}
                                                </p>
                                                <p className="text-xs text-fg-subtle">
                                                    {payment.or_number} ·{' '}
                                                    {datetime(payment.paid_at)}
                                                </p>
                                            </div>
                                            <span className="text-sm font-semibold tabular-nums">
                                                {money(payment.amount)}
                                            </span>
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Card>
                </div>
            )}

            {recentActivity.length > 0 && (
                <Card className="mt-6">
                    <CardHeader
                        title="Recent activity"
                        description="Latest entries in the audit trail"
                        actions={
                            <Link
                                href={auditLogs.url()}
                                className="text-sm font-medium text-brand-700 hover:underline dark:text-brand-300"
                            >
                                Open audit trail
                            </Link>
                        }
                    />
                    <ul className="divide-y divide-line">
                        {recentActivity.map((entry) => (
                            <li
                                key={entry.id}
                                className="flex flex-wrap items-center justify-between gap-2 px-5 py-3 text-sm"
                            >
                                <div className="min-w-0">
                                    <span className="font-medium">
                                        {titleCase(entry.event)}
                                    </span>
                                    <span className="text-fg-muted">
                                        {' '}
                                        — {entry.description}
                                    </span>
                                </div>
                                <span className="text-xs text-fg-subtle">
                                    {entry.user?.name ?? 'System'} ·{' '}
                                    {datetime(entry.created_at)}
                                </span>
                            </li>
                        ))}
                    </ul>
                </Card>
            )}
        </>
    );
}
