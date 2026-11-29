import type { ComponentProps, ReactNode } from 'react';
import { cn } from '@/lib/utils';

export function Card({ className, ...props }: ComponentProps<'div'>) {
    return (
        <div
            className={cn(
                'rounded-xl border border-line bg-surface shadow-xs',
                className,
            )}
            {...props}
        />
    );
}

type CardHeaderProps = {
    title: ReactNode;
    description?: ReactNode;
    actions?: ReactNode;
    className?: string;
};

export function CardHeader({
    title,
    description,
    actions,
    className,
}: CardHeaderProps) {
    return (
        <div
            className={cn(
                'flex flex-wrap items-start justify-between gap-3 border-b border-line px-5 py-4',
                className,
            )}
        >
            <div className="min-w-0">
                <h2 className="text-base font-semibold text-fg">{title}</h2>
                {description && (
                    <p className="mt-0.5 text-sm text-fg-muted">{description}</p>
                )}
            </div>
            {actions && <div className="flex items-center gap-2">{actions}</div>}
        </div>
    );
}

export function CardBody({ className, ...props }: ComponentProps<'div'>) {
    return <div className={cn('p-5', className)} {...props} />;
}

type StatCardProps = {
    label: string;
    value: ReactNode;
    hint?: ReactNode;
    tone?: 'default' | 'brand' | 'warning' | 'success';
};

const tones = {
    default: 'bg-surface-muted text-fg-muted',
    brand: 'bg-brand-100 text-brand-800 dark:bg-brand-900/40 dark:text-brand-200',
    warning: 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-200',
    success: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-200',
};

export function StatCard({ label, value, hint, tone = 'default' }: StatCardProps) {
    return (
        <Card className="p-5">
            <div className="flex items-center gap-2">
                <span className={cn('size-2 rounded-full', tones[tone])} />
                <p className="text-sm font-medium text-fg-muted">{label}</p>
            </div>
            <p className="mt-2 text-2xl font-semibold tracking-tight text-fg tabular-nums">
                {value}
            </p>
            {hint && <p className="mt-1 text-xs text-fg-subtle">{hint}</p>}
        </Card>
    );
}

export function PageHeader({
    title,
    description,
    actions,
}: {
    title: ReactNode;
    description?: ReactNode;
    actions?: ReactNode;
}) {
    return (
        <div className="mb-6 flex flex-wrap items-end justify-between gap-4">
            <div className="min-w-0">
                <h1 className="text-2xl font-semibold tracking-tight text-fg">
                    {title}
                </h1>
                {description && (
                    <p className="mt-1 text-sm text-fg-muted">{description}</p>
                )}
            </div>
            {actions && (
                <div className="flex flex-wrap items-center gap-2">{actions}</div>
            )}
        </div>
    );
}

export function EmptyState({
    title,
    description,
    action,
}: {
    title: string;
    description?: string;
    action?: ReactNode;
}) {
    return (
        <div className="flex flex-col items-center justify-center gap-2 px-6 py-14 text-center">
            <div className="mb-1 flex size-10 items-center justify-center rounded-full bg-surface-muted text-fg-subtle">
                <svg viewBox="0 0 24 24" className="size-5" fill="none" stroke="currentColor" strokeWidth={1.8} aria-hidden>
                    <path d="M4 7h16M4 12h16M4 17h10" strokeLinecap="round" />
                </svg>
            </div>
            <p className="text-sm font-medium text-fg">{title}</p>
            {description && <p className="max-w-sm text-sm text-fg-muted">{description}</p>}
            {action && <div className="mt-2">{action}</div>}
        </div>
    );
}

export function Skeleton({ className }: { className?: string }) {
    return <div className={cn('animate-pulse rounded-md bg-surface-muted', className)} />;
}

export function DescriptionList({
    items,
    className,
}: {
    items: { label: string; value: ReactNode }[];
    className?: string;
}) {
    return (
        <dl className={cn('grid gap-x-6 gap-y-4 sm:grid-cols-2', className)}>
            {items.map((item) => (
                <div key={item.label} className="min-w-0">
                    <dt className="text-xs font-medium tracking-wide text-fg-subtle uppercase">
                        {item.label}
                    </dt>
                    <dd className="mt-1 text-sm break-words text-fg">
                        {item.value ?? '—'}
                    </dd>
                </div>
            ))}
        </dl>
    );
}
