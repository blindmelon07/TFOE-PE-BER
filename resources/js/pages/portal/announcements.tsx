import { Head } from '@inertiajs/react';
import { AnnouncementItem } from '@/components/announcement-item';
import { Card, EmptyState, PageHeader } from '@/components/ui/card';
import type { Announcement } from '@/types';

type Props = {
    announcements: Announcement[];
};

export default function PortalAnnouncements({ announcements }: Props) {
    return (
        <>
            <Head title="Announcements" />
            <PageHeader
                title="Announcements"
                description="News from your club, district, and region."
            />
            <Card>
                {announcements.length === 0 ? (
                    <EmptyState
                        title="No announcements right now"
                        description="Check back later."
                    />
                ) : (
                    <div className="divide-y divide-line">
                        {announcements.map((announcement) => (
                            <AnnouncementItem
                                key={announcement.id}
                                announcement={announcement}
                            />
                        ))}
                    </div>
                )}
            </Card>
        </>
    );
}
