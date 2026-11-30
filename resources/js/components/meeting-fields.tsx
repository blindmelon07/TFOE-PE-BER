import { useState } from 'react';
import { Field, Input, Select, Textarea } from '@/components/ui/form';
import type { Meeting, Option } from '@/types';

export const levelLabels: Record<Meeting['level'], string> = {
    club: 'Club',
    district: 'District',
    region: 'Region',
};

type HostChoice = {
    levels: Option[];
    chapters: { id: number; name: string }[];
    districts: { id: number; name: string }[];
};

type Props = {
    errors: Record<string, string | undefined>;
    types: Option[];
    meeting?: Meeting;
    /** Shown only to admins creating a meeting; everyone else hosts at their own level. */
    hostChoice?: HostChoice;
};

/** Shared fields for creating and editing a meeting. */
export function MeetingFields({ errors, types, meeting, hostChoice }: Props) {
    const [level, setLevel] = useState('club');

    return (
        <div className="grid gap-4 sm:grid-cols-2">
            {hostChoice && (
                <>
                    <Field
                        label="Hosted by"
                        htmlFor="level"
                        error={errors.level}
                        required
                    >
                        <Select
                            id="level"
                            name="level"
                            options={hostChoice.levels}
                            value={level}
                            onChange={(event) => setLevel(event.target.value)}
                        />
                    </Field>
                    {level === 'club' && (
                        <Field
                            label="Club"
                            htmlFor="chapter_id"
                            error={errors.chapter_id}
                            required
                        >
                            <Select
                                id="chapter_id"
                                name="chapter_id"
                                placeholder="Select club"
                                required
                                options={hostChoice.chapters.map((club) => ({
                                    value: club.id,
                                    label: club.name,
                                }))}
                            />
                        </Field>
                    )}
                    {level === 'district' && (
                        <Field
                            label="District"
                            htmlFor="district_id"
                            error={errors.district_id}
                            required
                        >
                            <Select
                                id="district_id"
                                name="district_id"
                                placeholder="Select district"
                                required
                                options={hostChoice.districts.map(
                                    (district) => ({
                                        value: district.id,
                                        label: district.name,
                                    }),
                                )}
                            />
                        </Field>
                    )}
                    {level === 'region' && <div />}
                </>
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
                    defaultValue={meeting?.title ?? ''}
                    placeholder="e.g. November regular meeting"
                />
            </Field>
            <Field label="Type" htmlFor="type" error={errors.type} required>
                <Select
                    id="type"
                    name="type"
                    options={types}
                    defaultValue={meeting?.type ?? 'regular'}
                />
            </Field>
            <Field
                label="Date"
                htmlFor="held_on"
                error={errors.held_on}
                required
            >
                <Input
                    id="held_on"
                    name="held_on"
                    type="date"
                    required
                    defaultValue={
                        meeting?.held_on.slice(0, 10) ??
                        new Date().toLocaleDateString('en-CA')
                    }
                />
            </Field>
            <Field
                label="Start time"
                htmlFor="starts_at"
                error={errors.starts_at}
            >
                <Input
                    id="starts_at"
                    name="starts_at"
                    type="time"
                    defaultValue={meeting?.starts_at?.slice(0, 5) ?? ''}
                />
            </Field>
            <Field label="Location" htmlFor="location" error={errors.location}>
                <Input
                    id="location"
                    name="location"
                    maxLength={150}
                    defaultValue={meeting?.location ?? ''}
                />
            </Field>
            <Field
                label="Notes"
                htmlFor="notes"
                error={errors.notes}
                className="sm:col-span-2"
            >
                <Textarea
                    id="notes"
                    name="notes"
                    rows={3}
                    defaultValue={meeting?.notes ?? ''}
                    placeholder="Agenda, minutes, or remarks"
                />
            </Field>
        </div>
    );
}
