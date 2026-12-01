import { Form, Head, Link, router } from '@inertiajs/react';
import { DownloadIcon } from '@/components/icons';
import { Badge, StatusBadge } from '@/components/ui/badge';
import { Button, buttonClasses, LinkButton } from '@/components/ui/button';
import {
    Card,
    CardBody,
    CardHeader,
    DescriptionList,
    PageHeader,
} from '@/components/ui/card';
import { Field, Input } from '@/components/ui/form';
import { date, today } from '@/lib/format';
import {
    complete,
    destroy,
    download,
    edit,
    index,
} from '@/routes/letters';
import { show as showMember } from '@/routes/members';

type Signatory = { name: string | null; lines: string[] };

type Props = {
    letter: {
        id: number;
        type: string;
        type_label: string;
        host: string;
        letter_date: string;
        event_date: string | null;
        event_time: string | null;
        venue: string | null;
        completed_on: string | null;
        created_by: string | null;
        steps: string[];
        applicants: {
            id: number;
            name: string;
            member_no: string;
            club: string | null;
            status: string;
        }[];
    };
    content: {
        district: string;
        date: string;
        salutation: string;
        blocks: (
            | { type: 'paragraph'; text: string }
            | { type: 'list'; items: string[] }
        )[];
        signer: Signatory;
    };
    canManage: boolean;
};

export default function LetterShow({ letter, content, canManage }: Props) {
    const remove = () => {
        if (confirm('Delete this letter of intent?')) {
            router.delete(destroy.url(letter.id));
        }
    };

    return (
        <>
            <Head title={letter.type_label} />
            <PageHeader
                title={letter.type_label}
                description={
                    <>
                        <Link
                            href={index.url()}
                            className="text-brand-700 hover:underline dark:text-brand-300"
                        >
                            Letters of Intent
                        </Link>{' '}
                        / {letter.host} · {date(letter.letter_date)}
                    </>
                }
                actions={
                    <>
                        {(['pdf', 'docx'] as const).map((format) => (
                            <a
                                key={format}
                                href={download.url({ letter: letter.id, format })}
                                className={buttonClasses('outline', 'sm', 'gap-1.5')}
                            >
                                <DownloadIcon className="size-4" />
                                {format === 'pdf' ? 'PDF' : 'Word'}
                            </a>
                        ))}
                        {canManage && (
                            <>
                                <LinkButton href={edit.url(letter.id)} variant="outline" size="sm">
                                    Edit
                                </LinkButton>
                                <Button variant="ghost" size="sm" onClick={remove}>
                                    Delete
                                </Button>
                            </>
                        )}
                    </>
                }
            />

            <div className="grid gap-6 lg:grid-cols-3">
                <div className="flex flex-col gap-6 lg:col-span-1">
                    <Card>
                        <CardHeader title="Details" />
                        <CardBody>
                            <DescriptionList
                                items={[
                                    { label: 'Prepared for', value: letter.host },
                                    {
                                        label: 'Activity',
                                        value: letter.event_date
                                            ? `${date(letter.event_date)}${letter.event_time ? ` · ${letter.event_time.slice(0, 5)}` : ''}`
                                            : '—',
                                    },
                                    { label: 'Venue', value: letter.venue ?? '—' },
                                    { label: 'Completes', value: letter.steps.join(', ') },
                                    { label: 'Prepared by', value: letter.created_by ?? '—' },
                                ]}
                            />
                        </CardBody>
                    </Card>

                    <Card>
                        <CardHeader title="Activity status" />
                        <CardBody>
                            {letter.completed_on ? (
                                <p className="text-sm">
                                    <Badge tone="green">Done</Badge> Recorded as done
                                    on {date(letter.completed_on)}. The applicants'
                                    progress is updated.
                                </p>
                            ) : canManage ? (
                                <Form
                                    {...complete.form(letter.id)}
                                    options={{ preserveScroll: true }}
                                    className="flex flex-col gap-3"
                                >
                                    {({ errors, processing }) => (
                                        <>
                                            <p className="text-sm text-fg-muted">
                                                After the activity, record it here.
                                                Every applicant listed completes:{' '}
                                                {letter.steps.join(', ')}.
                                            </p>
                                            <Field
                                                label="Date done"
                                                htmlFor="completed_on"
                                                error={errors.completed_on}
                                                required
                                            >
                                                <Input
                                                    id="completed_on"
                                                    name="completed_on"
                                                    type="date"
                                                    max={today()}
                                                    defaultValue={
                                                        letter.event_date && letter.event_date <= today()
                                                            ? letter.event_date
                                                            : today()
                                                    }
                                                    required
                                                />
                                            </Field>
                                            <Button
                                                type="submit"
                                                loading={processing}
                                                disabled={letter.applicants.length === 0}
                                            >
                                                Record as done
                                            </Button>
                                        </>
                                    )}
                                </Form>
                            ) : (
                                <Badge tone="amber">Pending</Badge>
                            )}
                        </CardBody>
                    </Card>

                    <Card>
                        <CardHeader title={`Applicants (${letter.applicants.length})`} />
                        <CardBody>
                            {letter.applicants.length === 0 ? (
                                <p className="text-sm text-fg-muted">No applicants listed.</p>
                            ) : (
                                <ul className="flex flex-col gap-2 text-sm">
                                    {letter.applicants.map((applicant) => (
                                        <li key={applicant.id} className="flex flex-wrap items-center justify-between gap-2">
                                            <span>
                                                <Link
                                                    href={showMember.url(applicant.id)}
                                                    className="font-medium text-brand-700 hover:underline dark:text-brand-300"
                                                >
                                                    {applicant.name}
                                                </Link>
                                                {applicant.club && (
                                                    <span className="text-fg-muted"> · {applicant.club}</span>
                                                )}
                                            </span>
                                            <StatusBadge status={applicant.status} />
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </CardBody>
                    </Card>
                </div>

                <Card className="lg:col-span-2">
                    <CardHeader title="Preview" description="Download the PDF or Word file for the letterhead and signature blocks." />
                    <CardBody className="font-serif text-sm leading-relaxed">
                        <p className="text-center text-base font-semibold text-blue-700 dark:text-blue-300">
                            {content.district}
                        </p>
                        <p className="mt-4 font-semibold">{content.date}</p>
                        <p className="mt-4">{content.salutation}</p>
                        {content.blocks.map((block, blockIndex) =>
                            block.type === 'list' ? (
                                <ol key={blockIndex} className="mt-3 list-decimal pl-8">
                                    {block.items.map((item) => (
                                        <li key={item}>{item}</li>
                                    ))}
                                </ol>
                            ) : (
                                <p key={blockIndex} className="mt-3 text-justify">
                                    {block.text}
                                </p>
                            ),
                        )}
                        <p className="mt-6">Fraternally yours,</p>
                        <p className="mt-8 font-semibold">
                            {content.signer.name ?? '______________________'}
                        </p>
                        {content.signer.lines.map((line) => (
                            <p key={line}>{line}</p>
                        ))}
                    </CardBody>
                </Card>
            </div>
        </>
    );
}
