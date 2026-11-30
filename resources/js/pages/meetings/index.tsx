import { Form, Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import { FilterBar } from '@/components/filter-bar';
import { PlusIcon } from '@/components/icons';
import { levelLabels } from '@/components/host-fields';
import { MeetingFields } from '@/components/meeting-fields';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, EmptyState, PageHeader } from '@/components/ui/card';
import { Modal } from '@/components/ui/modal';
import { Pagination, Table, Td, Th, Tr } from '@/components/ui/table';
import { date } from '@/lib/format';
import { show, store } from '@/routes/meetings';
import type { Meeting, Option, Paginated } from '@/types';

type Props = {
    meetings: Paginated<Meeting>;
    filters: Record<string, string>;
    types: Option[];
    levels: Option[];
    chapters: { id: number; name: string }[];
    districts: { id: number; name: string }[];
    host: { level: string; label: string } | null;
    choosesHost: boolean;
    canCreate: boolean;
};

export default function MeetingsIndex({
    meetings,
    filters,
    types,
    levels,
    chapters,
    districts,
    host,
    choosesHost,
    canCreate,
}: Props) {
    const [createOpen, setCreateOpen] = useState(false);

    return (
        <>
            <Head title="Meetings" />
            <PageHeader
                title="Meetings & events"
                description="Club meetings with roll call, and district or region events with their attendees."
                actions={
                    canCreate && (
                        <Button onClick={() => setCreateOpen(true)}>
                            <PlusIcon className="size-4" /> New meeting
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
                            label: 'Hosted by',
                            type: 'select',
                            options: levels,
                        },
                        ...(districts.length > 1
                            ? [
                                  {
                                      name: 'district_id',
                                      label: 'District',
                                      type: 'select' as const,
                                      options: districts.map((district) => ({
                                          value: district.id,
                                          label: district.name,
                                      })),
                                  },
                              ]
                            : []),
                        ...(chapters.length > 1
                            ? [
                                  {
                                      name: 'chapter_id',
                                      label: 'Club',
                                      type: 'select' as const,
                                      options: chapters.map((club) => ({
                                          value: club.id,
                                          label: club.name,
                                      })),
                                  },
                              ]
                            : []),
                        {
                            name: 'type',
                            label: 'Type',
                            type: 'select',
                            options: types,
                        },
                        { name: 'from', label: 'From', type: 'date' },
                        { name: 'to', label: 'To', type: 'date' },
                    ]}
                />
                {meetings.data.length === 0 ? (
                    <EmptyState
                        title="No meetings yet"
                        description={
                            canCreate
                                ? 'Create a meeting to start taking attendance.'
                                : 'Meetings your clubs, district, or region record will appear here.'
                        }
                    />
                ) : (
                    <Table>
                        <thead>
                            <tr>
                                <Th>Date</Th>
                                <Th>Meeting</Th>
                                <Th>Hosted by</Th>
                                <Th className="text-right">Present</Th>
                            </tr>
                        </thead>
                        <tbody>
                            {meetings.data.map((meeting) => (
                                <Tr key={meeting.id}>
                                    <Td className="whitespace-nowrap">
                                        <p>{date(meeting.held_on)}</p>
                                        {meeting.starts_at && (
                                            <p className="text-xs text-fg-subtle">
                                                {meeting.starts_at.slice(0, 5)}
                                            </p>
                                        )}
                                    </Td>
                                    <Td>
                                        <Link
                                            href={show.url(meeting.id)}
                                            className="font-medium text-fg hover:text-brand-700 dark:hover:text-brand-300"
                                        >
                                            {meeting.title}
                                        </Link>
                                        <p className="text-xs text-fg-subtle">
                                            {types.find(
                                                (type) =>
                                                    type.value === meeting.type,
                                            )?.label ?? meeting.type}
                                            {meeting.location &&
                                                ` · ${meeting.location}`}
                                        </p>
                                    </Td>
                                    <Td>
                                        <div className="flex flex-wrap items-center gap-2">
                                            <Badge
                                                tone={
                                                    meeting.level === 'club'
                                                        ? 'gray'
                                                        : 'brand'
                                                }
                                            >
                                                {levelLabels[meeting.level]}
                                            </Badge>
                                            <span>{meeting.host}</span>
                                        </div>
                                    </Td>
                                    <Td className="text-right tabular-nums">
                                        {meeting.marked_count === 0 ? (
                                            <span className="text-xs text-fg-subtle">
                                                Not taken
                                            </span>
                                        ) : meeting.level === 'club' ? (
                                            `${meeting.present_count} / ${meeting.marked_count}`
                                        ) : (
                                            meeting.present_count
                                        )}
                                    </Td>
                                </Tr>
                            ))}
                        </tbody>
                    </Table>
                )}
                <Pagination page={meetings} />
            </Card>

            <Modal
                open={createOpen}
                onClose={() => setCreateOpen(false)}
                title="New meeting"
                description={
                    host
                        ? `Hosted by ${host.label}`
                        : 'Choose who hosts the meeting.'
                }
            >
                <Form
                    {...store.form()}
                    onSuccess={() => setCreateOpen(false)}
                    className="flex flex-col gap-5"
                >
                    {({ errors, processing }) => (
                        <>
                            <MeetingFields
                                errors={errors}
                                types={types}
                                hostChoice={
                                    choosesHost
                                        ? { levels, chapters, districts }
                                        : undefined
                                }
                            />
                            <div className="flex justify-end gap-2">
                                <Button
                                    variant="ghost"
                                    onClick={() => setCreateOpen(false)}
                                >
                                    Cancel
                                </Button>
                                <Button type="submit" loading={processing}>
                                    Create meeting
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </Modal>
        </>
    );
}
