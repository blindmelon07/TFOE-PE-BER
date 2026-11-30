import { useState } from 'react';
import { Field, Select } from '@/components/ui/form';
import type { Option } from '@/types';

export type HostLevel = 'club' | 'district' | 'region';

export const levelLabels: Record<HostLevel, string> = {
    club: 'Club',
    district: 'District',
    region: 'Region',
};

export type HostChoice = {
    levels: Option[];
    chapters: { id: number; name: string }[];
    districts: { id: number; name: string }[];
};

type Props = {
    errors: Record<string, string | undefined>;
    choice: HostChoice;
};

/**
 * "Hosted by" fields for admins creating a meeting or announcement. Everyone else hosts at their own level, so these
 * are not shown to them. Renders two cells of a two-column grid.
 */
export function HostFields({ errors, choice }: Props) {
    const [level, setLevel] = useState<string>('club');

    return (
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
                    options={choice.levels}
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
                        options={choice.chapters.map((club) => ({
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
                        options={choice.districts.map((district) => ({
                            value: district.id,
                            label: district.name,
                        }))}
                    />
                </Field>
            )}
            {level === 'region' && <div />}
        </>
    );
}
