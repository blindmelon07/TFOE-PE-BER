import { Form, Head, router } from '@inertiajs/react';
import { useState } from 'react';
import { announcementHost } from '@/components/announcement-item';
import { FilterBar } from '@/components/filter-bar';
import { HostFields, levelLabels } from '@/components/host-fields';
import type { HostChoice } from '@/components/host-fields';
import { PlusIcon } from '@/components/icons';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, EmptyState, PageHeader } from '@/components/ui/card';
import { Checkbox, Field, Input, Textarea } from '@/components/ui/form';
import { Modal } from '@/components/ui/modal';
import { Pagination } from '@/components/ui/table';
import { datetime } from '@/lib/format';
import { destroy, store, update } from '@/routes/announcements';
import type { Announcement, Option, Paginated } from '@/types';

type AnnouncementRow = Announcement & {
    host: string;
    state: 'scheduled' | 'live' | 'expired';
    reads_count: number;
    audience_with_portal: number;
    can_manage: boolean;
};

type Props = {
    announcements: Paginated<AnnouncementRow>;
    filters: Record<string, string>;
    levels: Option[];
    chapters: { id: number; name: string }[];
    districts: { id: number; name: string }[];
    host: { level: string; label: string } | null;
    choosesHost: boolean;
    canCreate: boolean;
};

const stateBadges = {
    live: { tone: 'green', label: 'Live' },
    scheduled: { tone: 'amber', label: 'Scheduled' },
    expired: { tone: 'gray', label: 'Expired' },
} as const;

/** ISO timestamp to the value a datetime-local input expects, in the viewer's time zone. */
function toLocalInput(value: string | null | undefined): string {
    if (!value) {
        return '';
    }

    const moment = new Date(value);
    const offset = moment.getTimezoneOffset() * 60_000;

    return new Date(moment.getTime() - offset).toISOString().slice(0, 16);
}

export default function AnnouncementsIndex({
    announcements,
    filters,
    levels,
    chapters,
    districts,
    host,
    choosesHost,
    canCreate,
}: Props) {
    const [editing, setEditing] = useState<AnnouncementRow | 'new' | null>(
        null,
    );
    const current = editing === 'new' ? undefined : (editing ?? undefined);

    return (
        <>
            <Head title="Announcements" />
            <PageHeader
                title="Announcements"
                description="Notices to members, shown on the member portal and officer dashboard, and optionally emailed."
                actions={
                    canCreate && (
                        <Button onClick={() => setEditing('new')}>
                            <PlusIcon className="size-4" /> New announcement
                        </Button>
                    )
                }
            />
            <Card>
                <FilterBar
                    values={filters}
                    fields={[
                        {
                            name: 'level',
                            label: 'From',
                            type: 'select',
                            options: levels,
                        },
                        {
                            name: 'state',
                            label: 'Status',
                            type: 'select',
                            options: [
                                { value: 'live', label: 'Live' },
                                { value: 'scheduled', label: 'Scheduled' },
                                { value: 'expired', label: 'Expired' },
                            ],
                        },
                    ]}
                />
                {announcements.data.length === 0 ? (
                    <EmptyState
                        title="No announcements"
                        description={
                            canCreate
                                ? 'Post one to reach your members on the portal and by email.'
                                : undefined
                        }
                    />
                ) : (
                    <ul className="divide-y divide-line">
                        {announcements.data.map((announcement) => (
                            <li
                                key={announcement.id}
                                className="flex flex-wrap items-start justify-between gap-4 px-5 py-4"
                            >
                                <div className="min-w-0 flex-1">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <Badge
                                            tone={
                                                stateBadges[announcement.state]
                                                    .tone
                                            }
                                        >
                                            {
                                                stateBadges[announcement.state]
                                                    .label
                                            }
                                        </Badge>
                                        {announcement.is_pinned && (
                                            <Badge tone="brand">Pinned</Badge>
                                        )}
                                        <h3 className="font-semibold text-fg">
                                            {announcement.title}
                                        </h3>
                                    </div>
                                    <p className="mt-0.5 text-xs text-fg-subtle">
                                        {levelLabels[announcement.level]} ·{' '}
                                        {announcementHost(announcement)} ·{' '}
                                        {announcement.state === 'scheduled'
                                            ? 'Publishes '
                                            : 'Published '}
                                        {datetime(announcement.publish_at)}
                                        {announcement.expires_at &&
                                            ` · ${announcement.state === 'expired' ? 'Expired' : 'Expires'} ${datetime(announcement.expires_at)}`}
                                        {announcement.creator &&
                                            ` · by ${announcement.creator.name}`}
                                    </p>
                                    <p className="mt-2 line-clamp-2 text-sm whitespace-pre-line text-fg-muted">
                                        {announcement.body}
                                    </p>
                                    <p className="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-fg-muted">
                                        <span>
                                            Seen by{' '}
                                            <strong className="text-fg tabular-nums">
                                                {announcement.reads_count}
                                            </strong>{' '}
                                            of{' '}
                                            {announcement.audience_with_portal}{' '}
                                            members with portal access
                                        </span>
                                        {announcement.send_email && (
                                            <span>
                                                {announcement.emailed_at
                                                    ? `Emailed to ${announcement.email_count ?? 0} member(s)`
                                                    : 'Email goes out when published'}
                                            </span>
                                        )}
                                    </p>
                                </div>
                                {announcement.can_manage && (
                                    <div className="flex gap-2">
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            onClick={() =>
                                                setEditing(announcement)
                                            }
                                        >
                                            Edit
                                        </Button>
                                        <Button
                                            variant="ghost"
                                            size="sm"
                                            className="text-red-600 hover:text-red-700"
                                            onClick={() => {
                                                if (
                                                    confirm(
                                                        `Delete "${announcement.title}"?`,
                                                    )
                                                ) {
                                                    router.delete(
                                                        destroy.url(
                                                            announcement.id,
                                                        ),
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    );
                                                }
                                            }}
                                        >
                                            Delete
                                        </Button>
                                    </div>
                                )}
                            </li>
                        ))}
                    </ul>
                )}
                <Pagination page={announcements} />
            </Card>

            <Modal
                open={editing !== null}
                onClose={() => setEditing(null)}
                title={current ? 'Edit announcement' : 'New announcement'}
                description={
                    current
                        ? `From ${current.host}`
                        : host
                          ? `From ${host.label}, to its members`
                          : 'Choose who the announcement is from.'
                }
            >
                {editing !== null && (
                    <AnnouncementForm
                        key={current?.id ?? 'new'}
                        announcement={current}
                        hostChoice={
                            !current && choosesHost
                                ? { levels, chapters, districts }
                                : undefined
                        }
                        onDone={() => setEditing(null)}
                    />
                )}
            </Modal>
        </>
    );
}

function AnnouncementForm({
    announcement,
    hostChoice,
    onDone,
}: {
    announcement?: AnnouncementRow;
    hostChoice?: HostChoice;
    onDone: () => void;
}) {
    const alreadyEmailed = Boolean(announcement?.emailed_at);

    return (
        <Form
            {...(announcement ? update.form(announcement.id) : store.form())}
            options={{ preserveScroll: true }}
            onSuccess={onDone}
            className="flex flex-col gap-5"
        >
            {({ errors, processing }) => (
                <>
                    <div className="grid gap-4 sm:grid-cols-2">
                        {hostChoice && (
                            <HostFields errors={errors} choice={hostChoice} />
                        )}
                        <Field
                            label="Title"
                            htmlFor="title"
                            error={errors.title}
                            required
                            className="sm:col-span-2"
                        >
                            <Input
                                id="title"
                                name="title"
                                required
                                maxLength={150}
                                defaultValue={announcement?.title ?? ''}
                            />
                        </Field>
                        <Field
                            label="Message"
                            htmlFor="body"
                            error={errors.body}
                            required
                            className="sm:col-span-2"
                        >
                            <Textarea
                                id="body"
                                name="body"
                                required
                                rows={6}
                                maxLength={10000}
                                defaultValue={announcement?.body ?? ''}
                            />
                        </Field>
                        <Field
                            label="Publish at"
                            htmlFor="publish_at"
                            error={errors.publish_at}
                            hint="Leave blank to publish now"
                        >
                            <Input
                                id="publish_at"
                                name="publish_at"
                                type="datetime-local"
                                defaultValue={toLocalInput(
                                    announcement?.publish_at,
                                )}
                            />
                        </Field>
                        <Field
                            label="Expires at"
                            htmlFor="expires_at"
                            error={errors.expires_at}
                            hint="Optional. Hidden after this time"
                        >
                            <Input
                                id="expires_at"
                                name="expires_at"
                                type="datetime-local"
                                defaultValue={toLocalInput(
                                    announcement?.expires_at,
                                )}
                            />
                        </Field>
                    </div>
                    <div className="flex flex-col gap-3">
                        <label className="flex items-start gap-2 text-sm">
                            <input type="hidden" name="is_pinned" value="0" />
                            <Checkbox
                                name="is_pinned"
                                value="1"
                                defaultChecked={announcement?.is_pinned}
                                className="mt-0.5"
                            />
                            <span>
                                <span className="font-medium">Pin to top</span>
                                <span className="block text-xs text-fg-subtle">
                                    Stays above newer announcements.
                                </span>
                            </span>
                        </label>
                        <label className="flex items-start gap-2 text-sm">
                            <input
                                type="hidden"
                                name="send_email"
                                value={alreadyEmailed ? '1' : '0'}
                            />
                            <Checkbox
                                name="send_email"
                                value="1"
                                defaultChecked={announcement?.send_email}
                                disabled={alreadyEmailed}
                                className="mt-0.5"
                            />
                            <span>
                                <span className="font-medium">
                                    Also email members
                                </span>
                                <span className="block text-xs text-fg-subtle">
                                    {alreadyEmailed
                                        ? 'Already emailed. Edits are not sent again.'
                                        : 'Sent once to active members with an email address, when the announcement is published.'}
                                </span>
                            </span>
                        </label>
                    </div>
                    <div className="flex justify-end gap-2">
                        <Button variant="ghost" onClick={onDone}>
                            Cancel
                        </Button>
                        <Button type="submit" loading={processing}>
                            {announcement
                                ? 'Save changes'
                                : 'Post announcement'}
                        </Button>
                    </div>
                </>
            )}
        </Form>
    );
}
