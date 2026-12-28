import type { ReactNode } from 'react';
import { titleCase } from '@/lib/format';
import { cn } from '@/lib/utils';

type Tone = 'gray' | 'green' | 'amber' | 'red' | 'blue' | 'brand' | 'violet';

const tones: Record<Tone, string> = {
    gray: 'bg-surface-muted text-fg-muted ring-line',
    green: 'bg-emerald-50 text-emerald-700 ring-emerald-600/20 dark:bg-emerald-950/50 dark:text-emerald-300',
    amber: 'bg-amber-50 text-amber-800 ring-amber-600/20 dark:bg-amber-950/50 dark:text-amber-300',
    red: 'bg-red-50 text-red-700 ring-red-600/20 dark:bg-red-950/50 dark:text-red-300',
    blue: 'bg-sky-50 text-sky-700 ring-sky-600/20 dark:bg-sky-950/50 dark:text-sky-300',
    brand: 'bg-brand-50 text-brand-800 ring-brand-600/20 dark:bg-brand-950/50 dark:text-brand-200',
    violet: 'bg-violet-50 text-violet-700 ring-violet-600/20 dark:bg-violet-950/50 dark:text-violet-300',
};

export function Badge({
    tone = 'gray',
    children,
    className,
}: {
    tone?: Tone;
    children: ReactNode;
    className?: string;
}) {
    return (
        <span
            className={cn(
                'inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium whitespace-nowrap ring-1 ring-inset',
                tones[tone],
                className,
            )}
        >
            {children}
        </span>
    );
}

const statusTones: Record<string, Tone> = {
    // members
    active: 'green',
    applicant: 'blue',
    inactive: 'gray',
    suspended: 'amber',
    alumni: 'violet',
    expelled: 'red',
    deceased: 'gray',
    // billings
    unpaid: 'amber',
    partially_paid: 'blue',
    paid: 'green',
    waived: 'violet',
    cancelled: 'gray',
    // payments
    pending: 'amber',
    failed: 'red',
    expired: 'gray',
    voided: 'red',
    refunded: 'violet',
    // documents
    valid: 'green',
    revoked: 'red',
    // remittances
    submitted: 'amber',
    confirmed: 'green',
    rejected: 'red',
    // registrations
    approved: 'green',
    // transfers
    completed: 'green',
    declined: 'red',
    // attendance
    present: 'green',
    absent: 'red',
    excused: 'blue',
};

export function StatusBadge({ status }: { status: string }) {
    return <Badge tone={statusTones[status] ?? 'gray'}>{titleCase(status)}</Badge>;
}
