import { Form, Head } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardBody,
    CardHeader,
    DescriptionList,
    PageHeader,
} from '@/components/ui/card';
import { Field, Input } from '@/components/ui/form';
import { update } from '@/routes/settings';

type Props = {
    settings: Record<string, string>;
    logoUrl: string | null;
    paymongo: {
        configured: boolean;
        webhook_configured: boolean;
        webhook_url: string;
        mode: 'test' | 'live';
    };
};

export default function OrganizationSettings({
    settings,
    logoUrl,
    paymongo,
}: Props) {
    const text = (
        name: string,
        label: string,
        props: { required?: boolean; hint?: string; type?: string } = {},
    ) => (
        <Field
            label={label}
            htmlFor={name}
            required={props.required}
            hint={props.hint}
        >
            <Input
                id={name}
                name={name}
                type={props.type ?? 'text'}
                defaultValue={settings[name] ?? ''}
                required={props.required}
            />
        </Field>
    );

    return (
        <>
            <Head title="Settings" />
            <PageHeader
                title="Organization settings"
                description="Shown on documents, receipts, reports, and emails."
            />

            <div className="grid gap-6 xl:grid-cols-3">
                <Form
                    {...update.form()}
                    options={{ preserveScroll: true }}
                    className="flex flex-col gap-6 xl:col-span-2"
                >
                    {({ errors, processing }) => (
                        <>
                            <Card>
                                <CardHeader title="Identity" />
                                <CardBody className="grid gap-5 sm:grid-cols-2">
                                    {text('org_name', 'Organization name', {
                                        required: true,
                                    })}
                                    {text(
                                        'org_short_name',
                                        'Short name / acronym',
                                        { required: true },
                                    )}
                                    {text('org_address', 'Address')}
                                    {text('org_email', 'Email', {
                                        type: 'email',
                                    })}
                                    {text('org_phone', 'Phone')}
                                    <Field
                                        label="Logo"
                                        htmlFor="logo"
                                        error={errors.logo}
                                        hint="PNG/JPG, max 1 MB. Printed on documents."
                                    >
                                        <div className="flex items-center gap-3">
                                            {logoUrl && (
                                                <img
                                                    src={logoUrl}
                                                    alt=""
                                                    className="size-10 rounded object-contain"
                                                />
                                            )}
                                            <Input
                                                id="logo"
                                                name="logo"
                                                type="file"
                                                accept="image/png,image/jpeg"
                                                className="py-1.5"
                                            />
                                        </div>
                                    </Field>
                                </CardBody>
                            </Card>

                            <Card>
                                <CardHeader
                                    title="Signatories"
                                    description="Names printed on certificates, receipts, and membership forms."
                                />
                                <CardBody className="grid gap-5 sm:grid-cols-3">
                                    {text('president_name', 'President', {
                                        hint: 'Signs as Regional Governor on membership forms',
                                    })}
                                    {text('secretary_name', 'Secretary')}
                                    {text('treasurer_name', 'Treasurer')}
                                    {text(
                                        'national_president_name',
                                        'National President',
                                        { hint: 'Approves membership applications' },
                                    )}
                                    {text(
                                        'secretary_general_name',
                                        'Secretary General',
                                        { hint: 'Letters of intent go through this office' },
                                    )}
                                    {text(
                                        'peil_director_name',
                                        'PEIL Executive Director',
                                        { hint: 'Endorses membership applications' },
                                    )}
                                </CardBody>
                            </Card>

                            <Card>
                                <CardHeader title="Numbering" />
                                <CardBody className="grid gap-5 sm:grid-cols-3">
                                    {text(
                                        'member_no_prefix',
                                        'Member No. prefix',
                                        {
                                            required: true,
                                            hint: 'e.g. BER → BER-2026-0001',
                                        },
                                    )}
                                    {text('or_prefix', 'OR prefix', {
                                        required: true,
                                        hint: 'e.g. OR- → OR-000123',
                                    })}
                                    {text(
                                        'id_card_validity_years',
                                        'ID card validity (years)',
                                        { required: true, type: 'number' },
                                    )}
                                    {text(
                                        'good_standing_grace_days',
                                        'Good standing grace period (days)',
                                        {
                                            required: true,
                                            type: 'number',
                                            hint: 'Dues overdue longer than this make a member delinquent',
                                        },
                                    )}
                                </CardBody>
                            </Card>

                            <Card>
                                <CardHeader
                                    title="Dues reminders"
                                    description="Emailed each morning to active members with an email address. Set a value to 0 to turn that reminder off."
                                />
                                <CardBody className="grid gap-5 sm:grid-cols-2">
                                    {text(
                                        'reminder_days_before_due',
                                        'Heads-up before due date (days)',
                                        {
                                            required: true,
                                            type: 'number',
                                            hint: 'One reminder this many days before a billing falls due',
                                        },
                                    )}
                                    {text(
                                        'reminder_overdue_interval_days',
                                        'Repeat while overdue (every N days)',
                                        {
                                            required: true,
                                            type: 'number',
                                            hint: 'Overdue billings are reminded again at this interval until paid',
                                        },
                                    )}
                                </CardBody>
                            </Card>

                            {Object.keys(errors).length > 0 && (
                                <p className="text-sm text-red-600">
                                    Please fix the highlighted fields:{' '}
                                    {Object.values(errors).join(' ')}
                                </p>
                            )}

                            <div className="flex justify-end">
                                <Button type="submit" loading={processing}>
                                    Save settings
                                </Button>
                            </div>
                        </>
                    )}
                </Form>

                <Card className="h-fit">
                    <CardHeader
                        title="PayMongo"
                        description="Online payments (GCash, Maya, card, QRPh)"
                    />
                    <CardBody className="flex flex-col gap-4">
                        <DescriptionList
                            className="sm:grid-cols-1"
                            items={[
                                {
                                    label: 'API keys',
                                    value: paymongo.configured ? (
                                        <Badge tone="green">
                                            Configured ({paymongo.mode})
                                        </Badge>
                                    ) : (
                                        <Badge tone="red">Not configured</Badge>
                                    ),
                                },
                                {
                                    label: 'Webhook secret',
                                    value: paymongo.webhook_configured ? (
                                        <Badge tone="green">Configured</Badge>
                                    ) : (
                                        <Badge tone="red">Missing</Badge>
                                    ),
                                },
                                {
                                    label: 'Webhook URL',
                                    value: (
                                        <code className="text-xs break-all">
                                            {paymongo.webhook_url}
                                        </code>
                                    ),
                                },
                            ]}
                        />
                        <p className="text-xs text-fg-subtle">
                            Set <code>PAYMONGO_SECRET_KEY</code>,{' '}
                            <code>PAYMONGO_PUBLIC_KEY</code>, and{' '}
                            <code>PAYMONGO_WEBHOOK_SECRET</code> in the
                            server&apos;s environment. In the PayMongo
                            dashboard, create a webhook for the URL above with
                            the event <code>checkout_session.payment.paid</code>
                            .
                        </p>
                    </CardBody>
                </Card>
            </div>
        </>
    );
}
