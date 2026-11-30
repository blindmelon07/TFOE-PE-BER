import { Form, Head, Link, router, usePage } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import { levelLabels } from '@/components/host-fields';
import { MeetingFields } from '@/components/meeting-fields';
import { MemberPicker } from '@/components/member-picker';
import { Badge, StatusBadge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardBody, CardHeader, EmptyState } from '@/components/ui/card';
import { Input } from '@/components/ui/form';
import { Modal } from '@/components/ui/modal';
import { Table, Td, Th, Tr } from '@/components/ui/table';
import { date } from '@/lib/format';
import { cn } from '@/lib/utils';
import { destroy, index, update } from '@/routes/meetings';
import { update as saveAttendance } from '@/routes/meetings/attendance';
import { show as showMember } from '@/routes/members';
import type { AttendanceStatus, Meeting, Option, RollEntry } from '@/types';

type Props = {
    meeting: Meeting;
    roll: RollEntry[];
    canManage: boolean;
    types: Option[];
    attendanceStatuses: Option[];
};

const markStyles: Record<AttendanceStatus, string> = {
    present:
        'bg-emerald-600 text-white border-emerald-600 dark:bg-emerald-500 dark:border-emerald-500',
    absent: 'bg-red-600 text-white border-red-600 dark:bg-red-500 dark:border-red-500',
    excused:
        'bg-sky-600 text-white border-sky-600 dark:bg-sky-500 dark:border-sky-500',
};

export default function MeetingShow({
    meeting,
    roll,
    canManage,
    types,
    attendanceStatuses,
}: Props) {
    const { errors } = usePage().props as { errors: Record<string, string> };
    const isClub = meeting.level === 'club';
    const [entries, setEntries] = useState<RollEntry[]>(roll);
    const [saving, setSaving] = useState(false);
    const [dirty, setDirty] = useState(false);
    const [editOpen, setEditOpen] = useState(false);

    const counts = useMemo(() => {
        const tally = { present: 0, absent: 0, excused: 0, unmarked: 0 };

        for (const entry of entries) {
            tally[entry.status ?? 'unmarked']++;
        }

        return tally;
    }, [entries]);

    const change = (memberId: number, values: Partial<RollEntry>) => {
        setEntries((previous) =>
            previous.map((entry) =>
                entry.member.id === memberId ? { ...entry, ...values } : entry,
            ),
        );
        setDirty(true);
    };

    const save = () => {
        setSaving(true);
        router.put(
            saveAttendance.url(meeting.id),
            {
                marks: entries
                    .filter((entry) => entry.status !== null)
                    .map((entry) => ({
                        member_id: entry.member.id,
                        status: entry.status,
                        note: entry.note,
                    })),
            },
            {
                preserveScroll: true,
                onSuccess: () => setDirty(false),
                onFinish: () => setSaving(false),
            },
        );
    };

    return (
        <>
            <Head title={meeting.title} />

            <div className="mb-4">
                <Link
                    href={index.url()}
                    className="text-sm text-fg-muted hover:text-fg"
                >
                    ← All meetings
                </Link>
            </div>

            <Card className="mb-6">
                <CardBody className="flex flex-wrap items-start justify-between gap-4">
                    <div className="min-w-0">
                        <div className="flex flex-wrap items-center gap-2">
                            <h1 className="text-2xl font-semibold tracking-tight">
                                {meeting.title}
                            </h1>
                            <Badge tone={isClub ? 'gray' : 'brand'}>
                                {levelLabels[meeting.level]}
                            </Badge>
                        </div>
                        <p className="mt-1 text-sm text-fg-muted">
                            {date(meeting.held_on)}
                            {meeting.starts_at &&
                                ` · ${meeting.starts_at.slice(0, 5)}`}
                            {' · '}
                            {types.find((type) => type.value === meeting.type)
                                ?.label ?? meeting.type}
                            {' · '}
                            {meeting.host}
                            {meeting.location && ` · ${meeting.location}`}
                        </p>
                        {meeting.notes && (
                            <p className="mt-3 max-w-2xl text-sm whitespace-pre-line text-fg">
                                {meeting.notes}
                            </p>
                        )}
                    </div>
                    {canManage && (
                        <div className="flex gap-2">
                            <Button
                                variant="outline"
                                size="sm"
                                onClick={() => setEditOpen(true)}
                            >
                                Edit details
                            </Button>
                            <Button
                                variant="ghost"
                                size="sm"
                                className="text-red-600 hover:text-red-700"
                                onClick={() => {
                                    if (
                                        confirm(
                                            `Delete ${meeting.title} and its attendance?`,
                                        )
                                    ) {
                                        router.delete(destroy.url(meeting.id));
                                    }
                                }}
                            >
                                Delete
                            </Button>
                        </div>
                    )}
                </CardBody>
                <div className="flex flex-wrap gap-x-6 gap-y-1 border-t border-line px-5 py-3 text-sm">
                    <span>
                        <strong className="tabular-nums">
                            {counts.present}
                        </strong>{' '}
                        present
                    </span>
                    {isClub && (
                        <>
                            <span>
                                <strong className="tabular-nums">
                                    {counts.absent}
                                </strong>{' '}
                                absent
                            </span>
                            <span>
                                <strong className="tabular-nums">
                                    {counts.excused}
                                </strong>{' '}
                                excused
                            </span>
                            {counts.unmarked > 0 && (
                                <span className="text-fg-subtle">
                                    {counts.unmarked} not marked
                                </span>
                            )}
                        </>
                    )}
                </div>
            </Card>

            <Card>
                <CardHeader
                    title={isClub ? 'Roll call' : 'Attendees'}
                    description={
                        isClub
                            ? 'Active members of the club. Excused absences do not count against a member’s attendance rate.'
                            : `Members from ${meeting.level === 'district' ? 'clubs in this district' : 'any club'} who attended.`
                    }
                    actions={
                        canManage &&
                        isClub &&
                        entries.length > 0 && (
                            <Button
                                variant="outline"
                                size="sm"
                                onClick={() => {
                                    setEntries((previous) =>
                                        previous.map((entry) => ({
                                            ...entry,
                                            status: entry.status ?? 'present',
                                        })),
                                    );
                                    setDirty(true);
                                }}
                            >
                                Mark the rest present
                            </Button>
                        )
                    }
                />

                {canManage && !isClub && (
                    <div className="border-b border-line px-5 py-4">
                        <p className="mb-2 text-sm font-medium">Add attendee</p>
                        <div className="max-w-md">
                            <MemberPicker
                                value={null}
                                onChange={(selected) => {
                                    if (
                                        !selected ||
                                        entries.some(
                                            (entry) =>
                                                entry.member.id === selected.id,
                                        )
                                    ) {
                                        return;
                                    }

                                    const [firstName = '', ...rest] =
                                        selected.full_name.split(' ');
                                    setEntries((previous) => [
                                        ...previous,
                                        {
                                            member: {
                                                id: selected.id,
                                                member_no: selected.member_no,
                                                full_name: selected.full_name,
                                                first_name: firstName,
                                                last_name: rest.join(' '),
                                            },
                                            chapter: selected.chapter,
                                            status: 'present',
                                            note: null,
                                        },
                                    ]);
                                    setDirty(true);
                                }}
                            />
                        </div>
                    </div>
                )}

                {errors.marks && (
                    <p
                        role="alert"
                        className="mx-5 mt-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700 dark:bg-red-950/50 dark:text-red-300"
                    >
                        {errors.marks}
                    </p>
                )}

                {entries.length === 0 ? (
                    <EmptyState
                        title={
                            isClub
                                ? 'No active members in this club'
                                : 'No attendees yet'
                        }
                    />
                ) : (
                    <Table>
                        <thead>
                            <tr>
                                <Th>Member</Th>
                                {!isClub && <Th>Club</Th>}
                                <Th>{canManage ? 'Mark' : 'Status'}</Th>
                                <Th>Note</Th>
                                {canManage && !isClub && <Th />}
                            </tr>
                        </thead>
                        <tbody>
                            {entries.map((entry) => (
                                <Tr key={entry.member.id}>
                                    <Td>
                                        <Link
                                            href={showMember.url(
                                                entry.member.id,
                                            )}
                                            className="font-medium text-fg hover:text-brand-700 dark:hover:text-brand-300"
                                        >
                                            {entry.member.full_name}
                                        </Link>
                                        <p className="font-mono text-xs text-fg-subtle">
                                            {entry.member.member_no}
                                        </p>
                                    </Td>
                                    {!isClub && <Td>{entry.chapter}</Td>}
                                    <Td>
                                        {canManage ? (
                                            <div
                                                role="radiogroup"
                                                aria-label={`Attendance for ${entry.member.full_name}`}
                                                className="inline-flex gap-1"
                                            >
                                                {attendanceStatuses
                                                    .filter(
                                                        (option) =>
                                                            isClub ||
                                                            option.value !==
                                                                'absent',
                                                    )
                                                    .map((option) => {
                                                        const value =
                                                            option.value as AttendanceStatus;
                                                        const active =
                                                            entry.status ===
                                                            value;

                                                        return (
                                                            <button
                                                                key={value}
                                                                type="button"
                                                                role="radio"
                                                                aria-checked={
                                                                    active
                                                                }
                                                                onClick={() =>
                                                                    change(
                                                                        entry
                                                                            .member
                                                                            .id,
                                                                        {
                                                                            status: active
                                                                                ? null
                                                                                : value,
                                                                        },
                                                                    )
                                                                }
                                                                className={cn(
                                                                    'rounded-md border px-2.5 py-1 text-xs font-medium transition-colors',
                                                                    active
                                                                        ? markStyles[
                                                                              value
                                                                          ]
                                                                        : 'border-line bg-surface text-fg-muted hover:bg-surface-muted',
                                                                )}
                                                            >
                                                                {option.label}
                                                            </button>
                                                        );
                                                    })}
                                            </div>
                                        ) : entry.status ? (
                                            <StatusBadge
                                                status={entry.status}
                                            />
                                        ) : (
                                            <span className="text-xs text-fg-subtle">
                                                Not marked
                                            </span>
                                        )}
                                    </Td>
                                    <Td className="min-w-48">
                                        {canManage ? (
                                            <Input
                                                aria-label={`Note for ${entry.member.full_name}`}
                                                value={entry.note ?? ''}
                                                maxLength={255}
                                                placeholder={
                                                    entry.status === 'excused'
                                                        ? 'Reason for excuse'
                                                        : ''
                                                }
                                                onChange={(event) =>
                                                    change(entry.member.id, {
                                                        note:
                                                            event.target
                                                                .value || null,
                                                    })
                                                }
                                                className="h-8 text-xs"
                                            />
                                        ) : (
                                            <span className="text-fg-muted">
                                                {entry.note ?? '—'}
                                            </span>
                                        )}
                                    </Td>
                                    {canManage && !isClub && (
                                        <Td className="text-right">
                                            <button
                                                type="button"
                                                className="text-xs text-red-600 hover:underline"
                                                onClick={() => {
                                                    setEntries((previous) =>
                                                        previous.filter(
                                                            (item) =>
                                                                item.member
                                                                    .id !==
                                                                entry.member.id,
                                                        ),
                                                    );
                                                    setDirty(true);
                                                }}
                                            >
                                                Remove
                                            </button>
                                        </Td>
                                    )}
                                </Tr>
                            ))}
                        </tbody>
                    </Table>
                )}

                {canManage && (
                    <div className="flex items-center justify-end gap-3 border-t border-line px-5 py-3">
                        {dirty && (
                            <span className="text-xs text-amber-700 dark:text-amber-300">
                                Unsaved changes
                            </span>
                        )}
                        <Button onClick={save} loading={saving}>
                            Save attendance
                        </Button>
                    </div>
                )}
            </Card>

            <Modal
                open={editOpen}
                onClose={() => setEditOpen(false)}
                title="Edit meeting"
            >
                <Form
                    {...update.form(meeting.id)}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setEditOpen(false)}
                    className="flex flex-col gap-5"
                >
                    {({ errors: formErrors, processing }) => (
                        <>
                            <MeetingFields
                                errors={formErrors}
                                types={types}
                                meeting={meeting}
                            />
                            <div className="flex justify-end gap-2">
                                <Button
                                    variant="ghost"
                                    onClick={() => setEditOpen(false)}
                                >
                                    Cancel
                                </Button>
                                <Button type="submit" loading={processing}>
                                    Save changes
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </Modal>
        </>
    );
}
