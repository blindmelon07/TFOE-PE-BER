import { Badge } from '@/components/ui/badge';
import { datetime } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { Announcement } from '@/types';

export function announcementHost(announcement: Announcement): string {
    if (announcement.level === 'club') {
        return announcement.chapter?.name ?? 'Club';
    }

    if (announcement.level === 'district') {
        return announcement.district?.name ?? 'District';
    }

    return 'Region';
}

type Props = {
    announcement: Announcement;
    /** Cut long messages to a few lines (dashboards). */
    compact?: boolean;
};

/** One announcement as members and officers read it. The message is plain text with line breaks kept. */
export function AnnouncementItem({ announcement, compact = false }: Props) {
    return (
        <article className="px-5 py-4">
            <div className="flex flex-wrap items-center gap-2">
                {announcement.is_pinned && <Badge tone="brand">Pinned</Badge>}
                <h3 className="font-semibold text-fg">{announcement.title}</h3>
            </div>
            <p className="mt-0.5 text-xs text-fg-subtle">
                {announcementHost(announcement)} ·{' '}
                {datetime(announcement.publish_at)}
            </p>
            <p
                className={cn(
                    'mt-2 text-sm whitespace-pre-line text-fg-muted',
                    compact && 'line-clamp-3',
                )}
            >
                {announcement.body}
            </p>
        </article>
    );
}
