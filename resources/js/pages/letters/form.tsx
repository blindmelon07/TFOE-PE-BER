import { Form, Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardBody, CardHeader, PageHeader } from '@/components/ui/card';
import { Checkbox, Field, Input, Select, Textarea } from '@/components/ui/form';
import { create, index, show, store, update } from '@/routes/letters';

type LetterType = { value: string; label: string; body: string };

type Applicant = {
    id: number;
    name: string;
    club: string | null;
    steps: string[];
    ready_for: string[];
};

type Letter = {
    id: number;
    type: string;
    letter_date: string;
    event_date: string | null;
    event_time: string | null;
    venue: string | null;
    salutation: string;
    body: string;
    applicant_ids: number[];
};

type Props = {
    letter: Letter | null;
    types: LetterType[];
    choosesHost: boolean;
    districts: { id: number; name: string }[];
    chapters: { id: number; name: string }[];
    host: {
        level: string | null;
        chapter_id: number | null;
        district_id: number | null;
        label: string | null;
    };
    applicants: Applicant[];
    defaults: { letter_date: string; salutation: string };
};

const stepShort: Record<string, string> = {
    introduction: '1st I',
    interview: '2nd I',
    initiation: '3rd I',
    investigation: '4th I',
    orientation: 'Orients',
    induction: '5th I',
};

export default function LetterForm({
    letter,
    types,
    choosesHost,
    districts,
    chapters,
    host,
    applicants,
    defaults,
}: Props) {
    const [type, setType] = useState(letter?.type ?? types[0].value);
    const [body, setBody] = useState(letter?.body ?? types[0].body);
    const [selected, setSelected] = useState<number[]>(
        letter?.applicant_ids ?? [],
    );
    const [readyOnly, setReadyOnly] = useState(letter === null);
    const editingHost = choosesHost && letter === null;

    const templateFor = (value: string) =>
        types.find((option) => option.value === value)?.body ?? '';

    const changeType = (value: string) => {
        // Swap the wording only while it is still the untouched template.
        if (body === templateFor(type)) {
            setBody(templateFor(value));
        }

        setType(value);
    };

    const changeHost = (query: Record<string, string>) => {
        setSelected([]);
        router.get(create.url(), query, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            only: ['host', 'applicants'],
        });
    };

    const toggle = (id: number) =>
        setSelected((current) =>
            current.includes(id)
                ? current.filter((value) => value !== id)
                : [...current, id],
        );

    const visible = applicants.filter(
        (applicant) =>
            !readyOnly ||
            applicant.ready_for.includes(type) ||
            selected.includes(applicant.id),
    );

    const action = letter ? update.form(letter.id) : store.form();

    return (
        <>
            <Head title={letter ? 'Edit letter of intent' : 'New letter of intent'} />
            <PageHeader
                title={letter ? 'Edit letter of intent' : 'New letter of intent'}
                description="Printed on the district letterhead for the District Governor to sign, then endorsed, noted, and approved up to the National President."
            />

            <Form {...action} className="flex flex-col gap-6">
                {({ errors, processing }) => (
                    <>
                        <Card>
                            <CardHeader title="Letter" />
                            <CardBody className="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                                {editingHost ? (
                                    <>
                                        <Field
                                            label="Prepared for"
                                            htmlFor="level"
                                            error={errors.level}
                                            required
                                        >
                                            <Select
                                                id="level"
                                                name="level"
                                                placeholder="Choose"
                                                value={host.level ?? ''}
                                                options={[
                                                    { value: 'district', label: 'A district' },
                                                    { value: 'club', label: 'A club' },
                                                ]}
                                                onChange={(event) =>
                                                    changeHost({ level: event.target.value })
                                                }
                                            />
                                        </Field>
                                        {host.level === 'district' && (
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
                                                    value={host.district_id ?? ''}
                                                    options={districts.map((district) => ({
                                                        value: district.id,
                                                        label: district.name,
                                                    }))}
                                                    onChange={(event) =>
                                                        changeHost({
                                                            level: 'district',
                                                            district_id: event.target.value,
                                                        })
                                                    }
                                                />
                                            </Field>
                                        )}
                                        {host.level === 'club' && (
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
                                                    value={host.chapter_id ?? ''}
                                                    options={chapters.map((chapter) => ({
                                                        value: chapter.id,
                                                        label: chapter.name,
                                                    }))}
                                                    onChange={(event) =>
                                                        changeHost({
                                                            level: 'club',
                                                            chapter_id: event.target.value,
                                                        })
                                                    }
                                                />
                                            </Field>
                                        )}
                                    </>
                                ) : (
                                    host.label && (
                                        <Field label="Prepared for">
                                            <p className="py-2 text-sm font-medium">
                                                {host.label}
                                            </p>
                                        </Field>
                                    )
                                )}
                                <Field
                                    label="Letter"
                                    htmlFor="type"
                                    error={errors.type}
                                    required
                                    className="sm:col-span-2"
                                >
                                    <Select
                                        id="type"
                                        name="type"
                                        value={type}
                                        options={types.map(({ value, label }) => ({
                                            value,
                                            label,
                                        }))}
                                        onChange={(event) => changeType(event.target.value)}
                                    />
                                </Field>
                                <Field
                                    label="Letter date"
                                    htmlFor="letter_date"
                                    error={errors.letter_date}
                                    required
                                >
                                    <Input
                                        id="letter_date"
                                        name="letter_date"
                                        type="date"
                                        required
                                        defaultValue={letter?.letter_date ?? defaults.letter_date}
                                    />
                                </Field>
                                <Field
                                    label="Activity date"
                                    htmlFor="event_date"
                                    error={errors.event_date}
                                >
                                    <Input
                                        id="event_date"
                                        name="event_date"
                                        type="date"
                                        defaultValue={letter?.event_date ?? ''}
                                    />
                                </Field>
                                <Field
                                    label="Activity time"
                                    htmlFor="event_time"
                                    error={errors.event_time}
                                >
                                    <Input
                                        id="event_time"
                                        name="event_time"
                                        type="time"
                                        defaultValue={letter?.event_time ?? ''}
                                    />
                                </Field>
                                <Field
                                    label="Venue"
                                    htmlFor="venue"
                                    error={errors.venue}
                                    className="sm:col-span-2"
                                >
                                    <Input
                                        id="venue"
                                        name="venue"
                                        maxLength={255}
                                        placeholder="e.g. Function hall, Brgy. Basud, Sorsogon City"
                                        defaultValue={letter?.venue ?? ''}
                                    />
                                </Field>
                            </CardBody>
                        </Card>

                        <Card>
                            <CardHeader
                                title="Applicants"
                                description="Listed in the letter. When the activity is done, record it on the letter and every applicant listed completes this step."
                                actions={
                                    <label className="flex items-center gap-2 text-sm">
                                        <Checkbox
                                            checked={readyOnly}
                                            onChange={(event) => setReadyOnly(event.target.checked)}
                                        />
                                        Only applicants ready for this step
                                    </label>
                                }
                            />
                            <CardBody>
                                {selected.map((id) => (
                                    <input key={id} type="hidden" name="applicant_ids[]" value={id} />
                                ))}
                                {errors.applicant_ids && (
                                    <p className="mb-3 text-sm text-red-600">{errors.applicant_ids}</p>
                                )}
                                {host.chapter_id === null && host.district_id === null ? (
                                    <p className="text-sm text-fg-muted">
                                        Choose the district or club first.
                                    </p>
                                ) : visible.length === 0 ? (
                                    <p className="text-sm text-fg-muted">
                                        {applicants.length === 0
                                            ? 'No applicants on record. Add members with the status “Applicant” first.'
                                            : 'No applicants are ready for this step. Record their earlier steps on their member pages, or untick the filter above.'}
                                    </p>
                                ) : (
                                    <ul className="divide-y divide-line">
                                        {visible.map((applicant) => (
                                            <li key={applicant.id}>
                                                <label className="flex cursor-pointer flex-wrap items-center gap-3 py-2.5">
                                                    <Checkbox
                                                        checked={selected.includes(applicant.id)}
                                                        onChange={() => toggle(applicant.id)}
                                                    />
                                                    <span className="min-w-0 flex-1">
                                                        <span className="font-medium">{applicant.name}</span>
                                                        {applicant.club && (
                                                            <span className="text-sm text-fg-muted">
                                                                {' '}· {applicant.club}
                                                            </span>
                                                        )}
                                                    </span>
                                                    <span className="flex flex-wrap gap-1">
                                                        {applicant.steps.length === 0 ? (
                                                            <Badge>No steps yet</Badge>
                                                        ) : (
                                                            applicant.steps.map((step) => (
                                                                <Badge key={step} tone="green">
                                                                    {stepShort[step] ?? step}
                                                                </Badge>
                                                            ))
                                                        )}
                                                    </span>
                                                </label>
                                            </li>
                                        ))}
                                    </ul>
                                )}
                            </CardBody>
                        </Card>

                        <Card>
                            <CardHeader
                                title="Wording"
                                description="Edit freely. These fill in when printed: {district}, {region}, {event_date}, {event_time}, {venue}, {applicant_count}. A line with only {applicants} becomes the numbered list. Leave a blank line between paragraphs."
                            />
                            <CardBody className="grid gap-5">
                                <Field
                                    label="Salutation"
                                    htmlFor="salutation"
                                    error={errors.salutation}
                                    required
                                >
                                    <Input
                                        id="salutation"
                                        name="salutation"
                                        maxLength={150}
                                        required
                                        defaultValue={letter?.salutation ?? defaults.salutation}
                                    />
                                </Field>
                                <Field
                                    label="Body"
                                    htmlFor="body"
                                    error={errors.body}
                                    required
                                >
                                    <Textarea
                                        id="body"
                                        name="body"
                                        rows={18}
                                        required
                                        value={body}
                                        onChange={(event) => setBody(event.target.value)}
                                    />
                                </Field>
                                <div>
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        onClick={() => setBody(templateFor(type))}
                                    >
                                        Reset to the standard wording
                                    </Button>
                                </div>
                            </CardBody>
                        </Card>

                        <div className="flex items-center justify-end gap-3">
                            <Link
                                href={letter ? show.url(letter.id) : index.url()}
                                className="text-sm text-fg-muted hover:text-fg"
                            >
                                Cancel
                            </Link>
                            <Button type="submit" loading={processing}>
                                {letter ? 'Save changes' : 'Save letter'}
                            </Button>
                        </div>
                    </>
                )}
            </Form>
        </>
    );
}
