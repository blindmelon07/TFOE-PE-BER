import { Form, Head, Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Card, CardBody, CardHeader, PageHeader } from '@/components/ui/card';
import { Field, Input, Select } from '@/components/ui/form';
import { show } from '@/routes/members';
import { update } from '@/routes/members/application';
import type { Option } from '@/types';

type Application = Record<string, string | null>;

type Props = {
    member: {
        id: number;
        member_no: string;
        full_name: string;
        address: string | null;
        email: string | null;
    };
    application: Application;
    applicationTypes: Option[];
    employmentStatuses: Option[];
    companyTypes: Option[];
};

type FieldSpec = {
    name: string;
    label: string;
    span?: 1 | 2;
    placeholder?: string;
    type?: string;
};

const addressFields = (prefix: 'present' | 'work'): FieldSpec[] => [
    { name: `${prefix}_unit`, label: 'Rm/Flr/Unit No.' },
    { name: `${prefix}_house`, label: 'House/Lot & Blk #' },
    { name: `${prefix}_street`, label: 'Street name', span: 2 },
    { name: `${prefix}_subdivision`, label: 'Subdivision', span: 2 },
    { name: `${prefix}_barangay`, label: 'Barangay/District', span: 2 },
    {
        name: `${prefix}_city`,
        label: 'City/Municipality/Province',
        span: 2,
    },
    { name: `${prefix}_postal_code`, label: 'Postal code' },
];

export default function MemberApplication({
    member,
    application,
    applicationTypes,
    employmentStatuses,
    companyTypes,
}: Props) {
    return (
        <>
            <Head title={`Application details · ${member.full_name}`} />
            <PageHeader
                title="Application details"
                description={`${member.full_name} · ${member.member_no}. Printed on the Eagles Membership Application Form (TFOE(PE) Form No. 1). Name, birthdate, gender, civil status, contact number, photo, signature, club, and sponsor come from the member profile.`}
            />

            <Form
                {...update.form(member.id)}
                className="flex flex-col gap-6"
            >
                {({ errors, processing }) => {
                    const input = ({
                        name,
                        label,
                        span = 1,
                        placeholder,
                        type,
                    }: FieldSpec) => (
                        <Field
                            key={name}
                            label={label}
                            htmlFor={name}
                            error={errors[name]}
                            className={span === 2 ? 'sm:col-span-2' : undefined}
                        >
                            <Input
                                id={name}
                                name={name}
                                type={type}
                                placeholder={placeholder}
                                defaultValue={application[name] ?? ''}
                            />
                        </Field>
                    );
                    const select = (
                        name: string,
                        label: string,
                        options: Option[],
                    ) => (
                        <Field
                            label={label}
                            htmlFor={name}
                            error={errors[name]}
                        >
                            <Select
                                id={name}
                                name={name}
                                options={options}
                                placeholder="—"
                                defaultValue={application[name] ?? ''}
                            />
                        </Field>
                    );

                    return (
                        <>
                            <Card>
                                <CardHeader title="A. Application type & personal information" />
                                <CardBody className="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                                    {select(
                                        'application_type',
                                        'Application type',
                                        applicationTypes,
                                    )}
                                    {input({
                                        name: 'place_of_birth',
                                        label: 'Place of birth',
                                        span: 2,
                                        placeholder:
                                            'City/Municipality, Province',
                                    })}
                                    {input({
                                        name: 'nationality',
                                        label: 'Nationality',
                                        placeholder: 'Filipino',
                                    })}
                                    {input({
                                        name: 'blood_type',
                                        label: 'Blood type',
                                        placeholder: 'B+',
                                    })}
                                    {input({
                                        name: 'religion',
                                        label: 'Religion',
                                    })}
                                    {input({
                                        name: 'height',
                                        label: 'Height',
                                        placeholder: "5'5",
                                    })}
                                    {input({
                                        name: 'weight',
                                        label: 'Weight (kg)',
                                    })}
                                </CardBody>
                            </Card>

                            <Card>
                                <CardHeader
                                    title="Government ID numbers"
                                    description="Stored encrypted. Only officers who manage members can see them, and they are masked in the audit trail."
                                />
                                <CardBody className="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                                    {input({
                                        name: 'gsis_sss_no',
                                        label: 'GSIS/SSS No.',
                                    })}
                                    {input({
                                        name: 'philhealth_no',
                                        label: 'PhilHealth No.',
                                    })}
                                    {input({
                                        name: 'hdmf_no',
                                        label: 'HDMF (Pag-IBIG) No.',
                                    })}
                                    {input({ name: 'tin', label: 'TIN' })}
                                </CardBody>
                            </Card>

                            <Card>
                                <CardHeader title="Business/profession & family" />
                                <CardBody className="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                                    {input({
                                        name: 'business_name',
                                        label: 'Name of business/company',
                                        span: 2,
                                    })}
                                    {input({
                                        name: 'business_position',
                                        label: 'Position/rank',
                                    })}
                                    {input({
                                        name: 'business_length',
                                        label: 'Length in operation/service',
                                        placeholder: '3 years',
                                    })}
                                    {input({
                                        name: 'spouse_name',
                                        label: 'Spouse name',
                                        span: 2,
                                    })}
                                    {input({
                                        name: 'emergency_contact_name',
                                        label: 'In case of emergency, contact',
                                    })}
                                    {input({
                                        name: 'emergency_contact_number',
                                        label: 'Emergency contact no.',
                                        placeholder: '09XXXXXXXXX',
                                    })}
                                </CardBody>
                            </Card>

                            <Card>
                                <CardHeader title="Educational attainment" />
                                <CardBody className="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                                    {input({
                                        name: 'tertiary_school',
                                        label: 'Tertiary (school)',
                                        span: 2,
                                    })}
                                    {input({
                                        name: 'tertiary_course',
                                        label: 'Course',
                                    })}
                                    {input({
                                        name: 'tertiary_year',
                                        label: 'Year graduated',
                                    })}
                                    {input({
                                        name: 'postgrad_school',
                                        label: 'Post graduate (school)',
                                        span: 2,
                                    })}
                                    {input({
                                        name: 'postgrad_course',
                                        label: 'Course',
                                    })}
                                    {input({
                                        name: 'postgrad_year',
                                        label: 'Year graduated',
                                    })}
                                    {input({
                                        name: 'hobbies',
                                        label: 'Hobbies and special skills',
                                        span: 2,
                                    })}
                                </CardBody>
                            </Card>

                            <Card>
                                <CardHeader
                                    title="C. Present address"
                                    description={
                                        member.address
                                            ? `Profile address: ${member.address}. It prints on the form while these fields are empty.`
                                            : undefined
                                    }
                                />
                                <CardBody className="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                                    {addressFields('present').map(input)}
                                    {input({
                                        name: 'facebook',
                                        label: 'Facebook account',
                                    })}
                                </CardBody>
                            </Card>

                            <Card>
                                <CardHeader title="Work address" />
                                <CardBody className="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                                    {select(
                                        'employment_status',
                                        'Employment status',
                                        employmentStatuses,
                                    )}
                                    {select(
                                        'company_type',
                                        'Company type',
                                        companyTypes,
                                    )}
                                    {input({
                                        name: 'work_email',
                                        label: 'Work email',
                                        type: 'email',
                                    })}
                                    {input({
                                        name: 'work_facebook',
                                        label: 'Facebook account',
                                    })}
                                    {addressFields('work').map(input)}
                                </CardBody>
                            </Card>

                            <div className="flex items-center justify-end gap-3">
                                <Link
                                    href={show.url(member.id)}
                                    className="text-sm text-fg-muted hover:text-fg"
                                >
                                    Cancel
                                </Link>
                                <Button type="submit" loading={processing}>
                                    Save details
                                </Button>
                            </div>
                        </>
                    );
                }}
            </Form>
        </>
    );
}
