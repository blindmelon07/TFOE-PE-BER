import { Link } from '@inertiajs/react';
import type { ComponentProps } from 'react';
import { cn } from '@/lib/utils';
import type { Paginated } from '@/types';

export function Table({ className, ...props }: ComponentProps<'table'>) {
    return (
        <div className="overflow-x-auto">
            <table
                className={cn('w-full text-left text-sm', className)}
                {...props}
            />
        </div>
    );
}

export function Th({ className, ...props }: ComponentProps<'th'>) {
    return (
        <th
            className={cn(
                'border-b border-line bg-surface-muted/60 px-4 py-2.5 text-xs font-semibold tracking-wide whitespace-nowrap text-fg-muted uppercase',
                className,
            )}
            {...props}
        />
    );
}

export function Td({ className, ...props }: ComponentProps<'td'>) {
    return (
        <td
            className={cn(
                'border-b border-line px-4 py-3 align-middle text-fg',
                className,
            )}
            {...props}
        />
    );
}

export function Tr({ className, ...props }: ComponentProps<'tr'>) {
    return (
        <tr
            className={cn('transition-colors hover:bg-surface-muted/40', className)}
            {...props}
        />
    );
}

export function Pagination<T>({ page }: { page: Paginated<T> }) {
    if (page.last_page <= 1) {
        return page.total > 0 ? (
            <p className="px-4 py-3 text-xs text-fg-subtle">
                {page.total} record{page.total === 1 ? '' : 's'}
            </p>
        ) : null;
    }

    return (
        <div className="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
            <p className="text-xs text-fg-subtle">
                Showing {page.from}–{page.to} of {page.total}
            </p>
            <nav className="flex flex-wrap items-center gap-1" aria-label="Pagination">
                {page.links.map((link, index) => {
                    const label = link.label
                        .replace('&laquo;', '‹')
                        .replace('&raquo;', '›')
                        .replace(/Previous|Next/g, '')
                        .trim();

                    return link.url ? (
                        <Link
                            key={index}
                            href={link.url}
                            preserveScroll
                            preserveState
                            className={cn(
                                'min-w-8 rounded-md px-2.5 py-1 text-center text-xs font-medium',
                                link.active
                                    ? 'bg-brand-700 text-white'
                                    : 'text-fg-muted hover:bg-surface-muted',
                            )}
                        >
                            {label}
                        </Link>
                    ) : (
                        <span
                            key={index}
                            className="min-w-8 px-2.5 py-1 text-center text-xs text-fg-subtle"
                        >
                            {label}
                        </span>
                    );
                })}
            </nav>
        </div>
    );
}
