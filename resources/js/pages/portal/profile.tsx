import { Form, Head } from '@inertiajs/react';
import { Avatar } from '@/components/avatar';
import { StatusBadge } from '@/components/ui/badge';
import { DownloadIcon } from '@/components/icons';
import { Button, buttonClasses } from '@/components/ui/button';
import {
    Card,
    CardBody,
    CardHeader,
    DescriptionList,
    PageHeader,
} from '@/components/ui/card';
import { Field, Input, Textarea } from '@/components/ui/form';
import { date, titleCase } from '@/lib/format';
import { applicationForm } from '@/routes/portal';
import { update } from '@/routes/portal/profile';
import type { Member } from '@/types';

export default function PortalProfile({ member }: { member: Member }) {
    return (
        <>
            <Head title="My profile" />
            <PageHeader
                title="My profile"
                description="To correct your name or membership details, contact your club secretary."
                actions={
                    <a
                        href={applicationForm.url()}
                        target="_blank"
                        rel="noreferrer"
                        className={buttonClasses('outline', 'sm', 'gap-1.5')}
                    >
                        <DownloadIcon className="size-4" /> Membership
                        application form
                    </a>
                }
            />

            <div className="grid gap-6 lg:grid-cols-3">
                <Card className="lg:col-span-2">
                    <CardBody className="flex flex-col gap-6">
                        <div className="flex items-center gap-4">
                            <Avatar member={member} size="lg" />
                            <div>
                                <p className="text-lg font-semibold">
                                    {member.full_name}
                                </p>
                                <p className="text-sm text-fg-muted">
                                    <span className="font-mono">
                                        {member.member_no}
                                    </span>{' '}
                                    · <StatusBadge status={member.status} />
                                </p>
                            </div>
                        </div>
                        <DescriptionList
                            items={[
                                {
                                    label: 'Club',
                                    value: member.chapter?.name,
                                },
                                {
                                    label: 'Batch',
                                    value: member.batch_name ?? '—',
                                },
                                { label: 'Alias', value: member.alias ?? '—' },
                                {
                                    label: 'Inducted',
                                    value: date(member.initiated_at),
                                },
                                {
                                    label: 'Birthdate',
                                    value: date(member.birthdate),
                                },
                                { label: 'Email', value: member.email ?? '—' },
                            ]}
                        />
                        {member.officer_terms &&
                            member.officer_terms.length > 0 && (
                                <div>
                                    <p className="mb-2 text-xs font-medium tracking-wide text-fg-subtle uppercase">
                                        Officer positions
                                    </p>
                                    <ul className="flex flex-col gap-1 text-sm">
                                        {member.officer_terms.map((term) => (
                                            <li key={term.id}>
                                                <span className="font-medium">
                                                    {titleCase(term.position)}
                                                </span>{' '}
                                                — {term.chapter?.name} (
                                                {date(term.term_start)} –{' '}
                                                {term.term_end
                                                    ? date(term.term_end)
                                                    : 'present'}
                                                )
                                            </li>
                                        ))}
                                    </ul>
                                </div>
                            )}
                    </CardBody>
                </Card>

                <Card className="h-fit">
                    <CardHeader
                        title="Contact details"
                        description="You can update these yourself."
                    />
                    <CardBody>
                        <Form
                            {...update.form()}
                            options={{ preserveScroll: true }}
                            className="flex flex-col gap-4"
                        >
                            {({ errors, processing }) => (
                                <>
                                    <Field
                                        label="Mobile"
                                        htmlFor="mobile"
                                        error={errors.mobile}
                                    >
                                        <Input
                                            id="mobile"
                                            name="mobile"
                                            defaultValue={member.mobile ?? ''}
                                        />
                                    </Field>
                                    <Field
                                        label="Address"
                                        htmlFor="address"
                                        error={errors.address}
                                    >
                                        <Textarea
                                            id="address"
                                            name="address"
                                            rows={3}
                                            defaultValue={member.address ?? ''}
                                        />
                                    </Field>
                                    <Button type="submit" loading={processing}>
                                        Save
                                    </Button>
                                </>
                            )}
                        </Form>
                    </CardBody>
                </Card>
            </div>
        </>
    );
}
