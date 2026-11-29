import { usePage } from '@inertiajs/react';
import { cn } from '@/lib/utils';

/** The organization's logo (uploaded in Settings, or the bundled default). */
export function OrgLogo({ className }: { className?: string }) {
    const { org } = usePage().props;

    return (
        <img
            src={org.logo_url}
            alt={`${org.name} logo`}
            className={cn('size-10 shrink-0 object-contain', className)}
        />
    );
}
