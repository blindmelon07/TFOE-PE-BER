import { Head, Link } from '@inertiajs/react';
import { AnnouncementItem } from '@/components/announcement-item';
import { Avatar } from '@/components/avatar';
import { Badge, StatusBadge } from '@/components/ui/badge';
import { LinkButton } from '@/components/ui/button';
import { Card, CardBody, CardHeader, EmptyState } from '@/components/ui/card';
import { date, datetime, money } from '@/lib/format';
import { cn } from '@/lib/utils';
import { index as announcementsIndex } from '@/routes/portal/announcements';
import { index as billingsIndex } from '@/routes/portal/billings';
import { index as paymentsIndex } from '@/routes/portal/payments';
import type { Announcement, Billing, Member, Payment } from '@/types';

type Props = {
    member: Member;
    balance: number;
    goodStanding: boolean;
    announcements: Announcement[];
    delinquentBalance: number;
    graceDays: number;
    dueBillings: Billing[];
    recentPayments: Payment[];
};

export default function PortalDashboard({
    member,
    balance,
    goodStanding,
    announcements,
    delinquentBalance,
    graceDays,
    dueBillings,
    recentPayments,
}: Props) {
    return (
        <>
            <Head title="Member portal" />

            <div className="mb-8 flex flex-wrap items-center gap-4">
                <Avatar member={member} size="lg" />
                <div>
                    <p className="text-sm text-fg-muted">Welcome back,</p>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        {member.first_name}
                    </h1>
                    <p className="mt-1 flex flex-wrap items-center gap-2 text-sm text-fg-muted">
                        <span className="font-mono">{member.member_no}</span> ·{' '}
                        {member.chapter?.name}
                        <StatusBadge status={member.status} />
                        {goodStanding && (
                            <Badge tone="green">In good standing</Badge>
                        )}
                    </p>
                </div>
            </div>

            {announcements.length > 0 && (
                <Card className="mb-6">
                    <CardHeader
                        title="Announcements"
                        actions={
                            <Link
                                href={announcementsIndex.url()}
                                className="text-sm font-medium text-brand-700 hover:underline dark:text-brand-300"
                            >
                                All announcements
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

            <div className="grid gap-6 lg:grid-cols-3">
                <Card
                    className={cn(
                        'lg:col-span-1',
                        balance > 0 && 'border-amber-300 dark:border-amber-800',
                    )}
                >
                    <CardBody>
                        <p className="text-sm font-medium text-fg-muted">
                            Outstanding balance
                        </p>
                        <p
                            className={cn(
                                'mt-2 text-3xl font-semibold tabular-nums',
                                balance > 0
                                    ? 'text-amber-700 dark:text-amber-300'
                                    : 'text-emerald-700 dark:text-emerald-300',
                            )}
                        >
                            {money(balance)}
                        </p>
                        <p className="mt-1 text-sm text-fg-subtle">
                            {balance > 0
                                ? 'Pay online with GCash, Maya, card, or QRPh.'
                                : 'You are all paid up. Thank you!'}
                        </p>
                        {delinquentBalance > 0 && (
                            <p className="mt-3 rounded-md bg-red-50 px-3 py-2 text-sm text-red-700 dark:bg-red-950/50 dark:text-red-300">
                                {money(delinquentBalance)} is overdue more than{' '}
                                {graceDays} days. Settle it to stay in good
                                standing.
                            </p>
                        )}
                        {balance > 0 && (
                            <LinkButton
                                href={billingsIndex.url()}
                                className="mt-5 w-full"
                            >
                                Pay now
                            </LinkButton>
                        )}
                    </CardBody>
                </Card>

                <Card className="lg:col-span-2">
                    <CardHeader
                        title="Upcoming & overdue"
                        actions={
                            <Link
                                href={billingsIndex.url()}
                                className="text-sm font-medium text-brand-700 hover:underline dark:text-brand-300"
                            >
                                All dues
                            </Link>
                        }
                    />
                    {dueBillings.length === 0 ? (
                        <EmptyState title="Nothing due" />
                    ) : (
                        <ul className="divide-y divide-line">
                            {dueBillings.map((billing) => (
                                <li
                                    key={billing.id}
                                    className="flex items-center justify-between gap-3 px-5 py-3"
                                >
                                    <div>
                                        <p className="text-sm font-medium">
                                            {billing.description}
                                            {billing.period_label && (
                                                <span className="text-fg-subtle">
                                                    {' '}
                                                    · {billing.period_label}
                                                </span>
                                            )}
                                        </p>
                                        <p className="text-xs text-fg-subtle">
                                            Due {date(billing.due_date)}
                                        </p>
                                    </div>
                                    <span className="text-sm font-semibold tabular-nums">
                                        {money(billing.balance)}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    )}
                </Card>

                <Card className="lg:col-span-3">
                    <CardHeader
                        title="Recent payments"
                        actions={
                            <Link
                                href={paymentsIndex.url()}
                                className="text-sm font-medium text-brand-700 hover:underline dark:text-brand-300"
                            >
                                Payment history
                            </Link>
                        }
                    />
                    {recentPayments.length === 0 ? (
                        <EmptyState title="No payments yet" />
                    ) : (
                        <ul className="divide-y divide-line">
                            {recentPayments.map((payment) => (
                                <li
                                    key={payment.id}
                                    className="flex items-center justify-between gap-3 px-5 py-3 text-sm"
                                >
                                    <span>
                                        <span className="font-medium">
                                            OR {payment.or_number}
                                        </span>
                                        <span className="text-fg-subtle">
                                            {' '}
                                            · {datetime(payment.paid_at)}
                                        </span>
                                    </span>
                                    <span className="font-semibold tabular-nums">
                                        {money(payment.amount)}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    )}
                </Card>
            </div>
        </>
    );
}
