import { Form, Head, Link } from '@inertiajs/react';
import type { ChangeEvent } from 'react';
import { useState } from 'react';
import { DuplicateMemberWarning } from '@/components/duplicate-member-warning';
import type { MemberIdentity } from '@/components/duplicate-member-warning';
import { MemberPicker } from '@/components/member-picker';
import { Button } from '@/components/ui/button';
import { Card, CardBody, CardHeader, PageHeader } from '@/components/ui/card';
import { Field, Input, Select, Textarea } from '@/components/ui/form';
import { index, show, store, update } from '@/routes/members';
import type { Chapter, Member, Option } from '@/types';

type Props = {
    member?: Member;
    chapters: Chapter[];
    statuses: Option[];
    genders: Option[];
    civilStatuses: Option[];
};

export default function MemberForm({
    member,
    chapters,
    statuses,
    genders,
    civilStatuses,
}: Props) {
    const [sponsorId, setSponsorId] = useState<number | null>(
        member?.sponsor_id ?? null,
    );
    const [status, setStatus] = useState<string>(member?.status ?? 'active');
    const statusChanged = member !== undefined && status !== member.status;
    const action = member ? update.form(member.id) : store.form();
    const [identity, setIdentity] = useState<MemberIdentity>({
        first_name: '',
        last_name: '',
        birthdate: '',
        email: '',
        mobile: '',
    });
    const watchIdentity = member
        ? undefined
        : (event: ChangeEvent<HTMLInputElement>) => {
              const { name, value } = event.target;
              setIdentity((previous) => ({ ...previous, [name]: value }));
          };

    return (
        <>
            <Head title={member ? `Edit ${member.full_name}` : 'New member'} />
            <PageHeader
                title={member ? `Edit ${member.full_name}` : 'New member'}
                description={
                    member
                        ? `Member No. ${member.member_no}`
                        : 'A member number is assigned automatically if left blank.'
                }
            />

            <Form {...action} className="flex flex-col gap-6">
                {({ errors, processing, progress }) => (
                    <>
                        <Card>
                            <CardHeader title="Personal information" />
                            <CardBody className="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                                <Field
                                    label="First name"
                                    htmlFor="first_name"
                                    error={errors.first_name}
                                    required
                                >
                                    <Input
                                        id="first_name"
                                        name="first_name"
                                        onChange={watchIdentity}
                                        defaultValue={member?.first_name}
                                        required
                                    />
                                </Field>
                                <Field
                                    label="Middle name"
                                    htmlFor="middle_name"
                                    error={errors.middle_name}
                                >
                                    <Input
                                        id="middle_name"
                                        name="middle_name"
                                        defaultValue={member?.middle_name ?? ''}
                                    />
                                </Field>
                                <Field
                                    label="Last name"
                                    htmlFor="last_name"
                                    error={errors.last_name}
                                    required
                                >
                                    <Input
                                        id="last_name"
                                        name="last_name"
                                        onChange={watchIdentity}
                                        defaultValue={member?.last_name}
                                        required
                                    />
                                </Field>
                                <Field
                                    label="Suffix"
                                    htmlFor="suffix"
                                    error={errors.suffix}
                                >
                                    <Input
                                        id="suffix"
                                        name="suffix"
                                        defaultValue={member?.suffix ?? ''}
                                        placeholder="Jr., III"
                                    />
                                </Field>
                                <Field
                                    label="Birthdate"
                                    htmlFor="birthdate"
                                    error={errors.birthdate}
                                >
                                    <Input
                                        id="birthdate"
                                        name="birthdate"
                                        onChange={watchIdentity}
                                        type="date"
                                        defaultValue={
                                            member?.birthdate?.slice(0, 10) ??
                                            ''
                                        }
                                    />
                                </Field>
                                <Field
                                    label="Gender"
                                    htmlFor="gender"
                                    error={errors.gender}
                                >
                                    <Select
                                        id="gender"
                                        name="gender"
                                        options={genders}
                                        placeholder="—"
                                        defaultValue={member?.gender ?? ''}
                                    />
                                </Field>
                                <Field
                                    label="Civil status"
                                    htmlFor="civil_status"
                                    error={errors.civil_status}
                                >
                                    <Select
                                        id="civil_status"
                                        name="civil_status"
                                        options={civilStatuses}
                                        placeholder="—"
                                        defaultValue={
                                            member?.civil_status ?? ''
                                        }
                                    />
                                </Field>
                                <Field
                                    label="Photo"
                                    htmlFor="photo"
                                    error={errors.photo}
                                    hint="JPG/PNG, max 2 MB"
                                >
                                    <Input
                                        id="photo"
                                        name="photo"
                                        type="file"
                                        accept="image/*"
                                        className="py-1.5 file:mr-3 file:rounded-md file:border-0 file:bg-surface-muted file:px-2 file:py-1 file:text-xs"
                                    />
                                </Field>
                                <Field
                                    label="Signature"
                                    htmlFor="signature"
                                    error={errors.signature}
                                    hint={
                                        member?.signature_url
                                            ? 'On file. Upload a new one to replace it.'
                                            : 'JPG/PNG, max 1 MB. Printed on the I.D. Form.'
                                    }
                                >
                                    <Input
                                        id="signature"
                                        name="signature"
                                        type="file"
                                        accept="image/png,image/jpeg"
                                        className="py-1.5 file:mr-3 file:rounded-md file:border-0 file:bg-surface-muted file:px-2 file:py-1 file:text-xs"
                                    />
                                </Field>
                            </CardBody>
                        </Card>

                        <Card>
                            <CardHeader title="Contact" />
                            <CardBody className="grid gap-5 sm:grid-cols-2">
                                <Field
                                    label="Email"
                                    htmlFor="email"
                                    error={errors.email}
                                    hint="Used for the member portal and receipts."
                                >
                                    <Input
                                        id="email"
                                        name="email"
                                        onChange={watchIdentity}
                                        type="email"
                                        defaultValue={member?.email ?? ''}
                                    />
                                </Field>
                                <Field
                                    label="Mobile"
                                    htmlFor="mobile"
                                    error={errors.mobile}
                                >
                                    <Input
                                        id="mobile"
                                        name="mobile"
                                        onChange={watchIdentity}
                                        defaultValue={member?.mobile ?? ''}
                                        placeholder="09XXXXXXXXX"
                                    />
                                </Field>
                                <Field
                                    label="Address"
                                    htmlFor="address"
                                    error={errors.address}
                                    className="sm:col-span-2"
                                >
                                    <Textarea
                                        id="address"
                                        name="address"
                                        rows={2}
                                        defaultValue={member?.address ?? ''}
                                    />
                                </Field>
                            </CardBody>
                        </Card>

                        <Card>
                            <CardHeader title="Membership" />
                            <CardBody className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                                <Field
                                    label="Member No."
                                    htmlFor="member_no"
                                    error={errors.member_no}
                                    hint={
                                        member
                                            ? undefined
                                            : 'Leave blank to auto-assign'
                                    }
                                >
                                    <Input
                                        id="member_no"
                                        name="member_no"
                                        defaultValue={member?.member_no ?? ''}
                                    />
                                </Field>
                                <Field
                                    label="National I.D. No."
                                    htmlFor="national_id_no"
                                    error={errors.national_id_no}
                                    hint="As printed on the national I.D., e.g. 001234"
                                >
                                    <Input
                                        id="national_id_no"
                                        name="national_id_no"
                                        maxLength={30}
                                        defaultValue={
                                            member?.national_id_no ?? ''
                                        }
                                    />
                                </Field>
                                <Field
                                    label="Club"
                                    htmlFor="chapter_id"
                                    error={errors.chapter_id}
                                    hint={
                                        member
                                            ? 'Use Transfer on the member page to move clubs'
                                            : undefined
                                    }
                                    required
                                >
                                    <Select
                                        id="chapter_id"
                                        name="chapter_id"
                                        required
                                        disabled={member !== undefined}
                                        placeholder="Select club"
                                        options={chapters.map((chapter) => ({
                                            value: chapter.id,
                                            label: chapter.name,
                                        }))}
                                        defaultValue={member?.chapter_id ?? ''}
                                    />
                                </Field>
                                <Field
                                    label="Status"
                                    htmlFor="status"
                                    error={errors.status}
                                    required
                                >
                                    <Select
                                        id="status"
                                        name="status"
                                        options={statuses}
                                        value={status}
                                        onChange={(event) =>
                                            setStatus(event.target.value)
                                        }
                                    />
                                </Field>
                                {statusChanged && (
                                    <div className="grid gap-5 rounded-lg border border-line bg-surface-muted p-4 sm:col-span-2 sm:grid-cols-3 lg:col-span-3">
                                        <p className="text-sm text-fg-muted sm:col-span-3">
                                            This status change is saved to the
                                            member's status history. Both fields
                                            are optional.
                                        </p>
                                        <Field
                                            label="Effective date"
                                            htmlFor="status_effective_on"
                                            error={errors.status_effective_on}
                                            hint="Defaults to today"
                                        >
                                            <Input
                                                id="status_effective_on"
                                                name="status_effective_on"
                                                type="date"
                                                max={new Date().toLocaleDateString(
                                                    'en-CA',
                                                )}
                                            />
                                        </Field>
                                        <Field
                                            label="Reason"
                                            htmlFor="status_reason"
                                            error={errors.status_reason}
                                            className="sm:col-span-2"
                                        >
                                            <Input
                                                id="status_reason"
                                                name="status_reason"
                                                maxLength={255}
                                                placeholder="e.g. Six months of unpaid dues"
                                            />
                                        </Field>
                                    </div>
                                )}
                                <Field
                                    label="Alias / Fraternal name"
                                    htmlFor="alias"
                                    error={errors.alias}
                                >
                                    <Input
                                        id="alias"
                                        name="alias"
                                        defaultValue={member?.alias ?? ''}
                                    />
                                </Field>
                                <Field
                                    label="Batch"
                                    htmlFor="batch_name"
                                    error={errors.batch_name}
                                >
                                    <Input
                                        id="batch_name"
                                        name="batch_name"
                                        defaultValue={member?.batch_name ?? ''}
                                        placeholder="Batch 2024"
                                    />
                                </Field>
                                <Field
                                    label="Other positions"
                                    htmlFor="other_positions"
                                    error={errors.other_positions}
                                    hint="District, regional, or national positions"
                                >
                                    <Input
                                        id="other_positions"
                                        name="other_positions"
                                        maxLength={255}
                                        defaultValue={
                                            member?.other_positions ?? ''
                                        }
                                        placeholder="e.g. District Auditor"
                                    />
                                </Field>
                                <Field
                                    label="Date inducted"
                                    htmlFor="initiated_at"
                                    error={errors.initiated_at}
                                >
                                    <Input
                                        id="initiated_at"
                                        name="initiated_at"
                                        type="date"
                                        defaultValue={
                                            member?.initiated_at?.slice(
                                                0,
                                                10,
                                            ) ?? ''
                                        }
                                    />
                                </Field>
                                <Field
                                    label="Sponsor"
                                    htmlFor="sponsor"
                                    error={errors.sponsor_id}
                                    className="sm:col-span-2"
                                >
                                    <MemberPicker
                                        id="sponsor"
                                        value={sponsorId}
                                        onChange={(selected) =>
                                            setSponsorId(selected?.id ?? null)
                                        }
                                    />
                                    <input
                                        type="hidden"
                                        name="sponsor_id"
                                        value={sponsorId ?? ''}
                                    />
                                </Field>
                            </CardBody>
                        </Card>

                        {!member && (
                            <DuplicateMemberWarning
                                identity={identity}
                                error={errors.confirmed_not_duplicate}
                            />
                        )}

                        <div className="flex items-center justify-end gap-3">
                            {progress && (
                                <span className="text-xs text-fg-subtle">
                                    Uploading {progress.percentage}%
                                </span>
                            )}
                            <Link
                                href={
                                    member ? show.url(member.id) : index.url()
                                }
                                className="text-sm text-fg-muted hover:text-fg"
                            >
                                Cancel
                            </Link>
                            <Button type="submit" loading={processing}>
                                {member ? 'Save changes' : 'Create member'}
                            </Button>
                        </div>
                    </>
                )}
            </Form>
        </>
    );
}
