import { Form, Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { Avatar } from '@/components/avatar';
import { DownloadIcon } from '@/components/icons';
import { Badge, StatusBadge } from '@/components/ui/badge';
import { Button, buttonClasses, LinkButton } from '@/components/ui/button';
import {
    Card,
    CardBody,
    CardHeader,
    DescriptionList,
    EmptyState,
    Skeleton,
    StatCard,
} from '@/components/ui/card';
import { Field, Input, Select } from '@/components/ui/form';
import { Modal } from '@/components/ui/modal';
import { Table, Td, Th, Tr } from '@/components/ui/table';
import { useCan } from '@/hooks/use-can';
import {
    date,
    datetime,
    displayValue,
    money,
    titleCase,
    today,
} from '@/lib/format';
import { cn } from '@/lib/utils';
import { store as storeBilling } from '@/routes/billings';
import { member as remindMember } from '@/routes/billings/reminders';
import { download, store as issueDocument } from '@/routes/documents';
import { show as showLetter } from '@/routes/letters';
import { show as showMeeting } from '@/routes/meetings';
import { destroy, edit, show } from '@/routes/members';
import {
    index as transfersIndex,
    store as requestTransfer,
} from '@/routes/transfers';
import { store as inviteToPortal } from '@/routes/members/account';
import {
    destroy as destroyApplicantStep,
    store as storeApplicantStep,
} from '@/routes/members/applicant-steps';
import {
    download as downloadApplication,
    edit as editApplication,
} from '@/routes/members/application';
import {
    resetPassword as resetPortalPassword,
    store as createPortalAccount,
} from '@/routes/members/portal-account';
import {
    destroy as destroyTerm,
    store as storeTerm,
} from '@/routes/officer-terms';
import {
    create as recordPayment,
    show as showPayment,
} from '@/routes/payments';
import type {
    AttendanceRecord,
    AttendanceSummary,
    AuditEntry,
    Billing,
    Chapter,
    GeneratedDocument,
    Member,
    MemberStanding,
    MemberStatusChange,
    MemberTransfer,
    OfficerTerm,
    Option,
    Payment,
} from '@/types';

type Props = {
    member: Member;
    balance: number;
    standing: MemberStanding;
    attendance: { summary: AttendanceSummary; records: AttendanceRecord[] };
    statusChanges: MemberStatusChange[];
    transfers: MemberTransfer[];
    canTransfer: boolean;
    suggestedUsername: string | null;
    canHaveAccount: boolean;
    transferIsImmediate: boolean;
    transferClubs: Pick<Chapter, 'id' | 'name'>[];
    billings: Billing[];
    payments: Payment[];
    documents: GeneratedDocument[];
    officerTerms: OfficerTerm[];
    auditLogs?: AuditEntry[];
    chapters: Chapter[];
    positions: Option[];
    documentTypes: Option[];
    applicantSteps: {
        id: number;
        step: string;
        label: string;
        completed_on: string;
        letter_id: number | null;
    }[];
    inductionSteps: Option[];
    canManageApplicant: boolean;
};

const tabs = [
    'Profile',
    "5 I's",
    'Billings',
    'Payments',
    'Documents',
    'Officer terms',
    'Attendance',
    'Status history',
    'History',
] as const;
type Tab = (typeof tabs)[number];

export default function MemberShow(props: Props) {
    const { member, balance, standing } = props;
    const can = useCan();
    const [tab, setTab] = useState<Tab>('Profile');
    const [issueOpen, setIssueOpen] = useState(false);
    const [transferOpen, setTransferOpen] = useState(false);
    const [accountOpen, setAccountOpen] = useState(false);
    const pendingTransfer = props.transfers.find(
        (transfer) => transfer.status === 'pending',
    );

    return (
        <>
            <Head title={member.full_name} />

            {pendingTransfer && (
                <div className="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-800 dark:bg-amber-950/50 dark:text-amber-200">
                    <span>
                        Transfer to{' '}
                        <strong>{pendingTransfer.to_chapter?.name}</strong> is
                        awaiting acceptance by that club.
                    </span>
                    <Link
                        href={transfersIndex.url()}
                        className="font-medium underline"
                    >
                        View transfers
                    </Link>
                </div>
            )}

            <Card className="mb-6">
                <CardBody className="flex flex-wrap items-center gap-5">
                    <Avatar member={member} size="lg" />
                    <div className="min-w-0 flex-1">
                        <div className="flex flex-wrap items-center gap-2">
                            <h1 className="text-2xl font-semibold tracking-tight">
                                {member.full_name}
                            </h1>
                            <StatusBadge status={member.status} />
                            {standing.in_good_standing ? (
                                <Badge tone="green">Good standing</Badge>
                            ) : (
                                standing.delinquent_balance > 0 && (
                                    <Badge tone="red">Delinquent</Badge>
                                )
                            )}
                            {member.user?.must_change_password ? (
                                <Badge tone="amber">
                                    Waiting for first sign-in
                                </Badge>
                            ) : member.user ? (
                                <Badge tone="blue">Portal access</Badge>
                            ) : (
                                <Badge>No portal account</Badge>
                            )}
                        </div>
                        <p className="mt-1 text-sm text-fg-muted">
                            <span className="font-mono">
                                {member.member_no}
                            </span>{' '}
                            · {member.chapter?.name}
                            {member.batch_name && ` · ${member.batch_name}`}
                            {member.alias && ` · “${member.alias}”`}
                        </p>
                    </div>
                    <div className="text-right">
                        <p className="text-xs font-medium tracking-wide text-fg-subtle uppercase">
                            Outstanding
                        </p>
                        <p
                            className={cn(
                                'text-2xl font-semibold tabular-nums',
                                balance > 0
                                    ? 'text-amber-700 dark:text-amber-300'
                                    : 'text-emerald-700 dark:text-emerald-300',
                            )}
                        >
                            {money(balance)}
                        </p>
                        {standing.delinquent_balance > 0 && (
                            <p className="mt-0.5 text-xs text-red-700 dark:text-red-300">
                                {money(standing.delinquent_balance)} overdue
                                more than {standing.grace_days} days
                            </p>
                        )}
                    </div>
                </CardBody>
                <div className="flex flex-wrap gap-2 border-t border-line px-5 py-3">
                    {can('members.manage') && (
                        <LinkButton
                            href={edit.url(member.id)}
                            variant="outline"
                            size="sm"
                        >
                            Edit profile
                        </LinkButton>
                    )}
                    {can('members.manage') && (
                        <LinkButton
                            href={editApplication.url(member.id)}
                            variant="outline"
                            size="sm"
                        >
                            Application details
                        </LinkButton>
                    )}
                    <a
                        href={downloadApplication.url(member.id)}
                        target="_blank"
                        rel="noreferrer"
                        className={buttonClasses('outline', 'sm', 'gap-1.5')}
                    >
                        <DownloadIcon className="size-4" /> Application form
                    </a>
                    {can('payments.record') && balance > 0 && (
                        <LinkButton
                            href={recordPayment.url({
                                query: { member_id: member.id },
                            })}
                            size="sm"
                        >
                            Record payment
                        </LinkButton>
                    )}
                    {can('documents.issue') && (
                        <Button
                            variant="outline"
                            size="sm"
                            onClick={() => setIssueOpen(true)}
                        >
                            Issue document
                        </Button>
                    )}
                    {props.canTransfer && !pendingTransfer && (
                        <Button
                            variant="outline"
                            size="sm"
                            onClick={() => setTransferOpen(true)}
                        >
                            Transfer
                        </Button>
                    )}
                    {can('members.manage') &&
                        !member.user &&
                        props.canHaveAccount && (
                            <Button
                                variant="outline"
                                size="sm"
                                onClick={() => setAccountOpen(true)}
                            >
                                Create portal account
                            </Button>
                        )}
                    {can('members.manage') && member.user && (
                        <Button
                            variant="ghost"
                            size="sm"
                            onClick={() => {
                                if (
                                    confirm(
                                        `Reset ${member.full_name}'s password to the starting password? They will have to choose a new one when they sign in.`,
                                    )
                                ) {
                                    router.post(
                                        resetPortalPassword.url(member.id),
                                        {},
                                        { preserveScroll: true },
                                    );
                                }
                            }}
                        >
                            Reset portal password
                        </Button>
                    )}
                    {can('members.manage') && member.email && (
                        <Button
                            variant="ghost"
                            size="sm"
                            onClick={() =>
                                router.post(
                                    inviteToPortal.url(member.id),
                                    {},
                                    { preserveScroll: true },
                                )
                            }
                        >
                            {member.user
                                ? 'Resend portal invite'
                                : 'Invite to portal'}
                        </Button>
                    )}
                    {can('members.manage') && (
                        <Button
                            variant="ghost"
                            size="sm"
                            className="ml-auto text-red-600 hover:text-red-700"
                            onClick={() => {
                                if (
                                    confirm(
                                        `Archive ${member.full_name}? The record is kept for the audit trail.`,
                                    )
                                ) {
                                    router.delete(destroy.url(member.id));
                                }
                            }}
                        >
                            Archive
                        </Button>
                    )}
                </div>
            </Card>

            <div
                className="mb-4 flex gap-1 overflow-x-auto border-b border-line"
                role="tablist"
            >
                {tabs.map((name) => (
                    <button
                        key={name}
                        role="tab"
                        aria-selected={tab === name}
                        onClick={() => setTab(name)}
                        className={cn(
                            '-mb-px border-b-2 px-4 py-2.5 text-sm font-medium whitespace-nowrap',
                            tab === name
                                ? 'border-brand-700 text-fg'
                                : 'border-transparent text-fg-muted hover:text-fg',
                        )}
                    >
                        {name}
                    </button>
                ))}
            </div>

            {tab === 'Profile' && <ProfileTab member={member} />}
            {tab === "5 I's" && <ApplicantStepsTab {...props} />}
            {tab === 'Billings' && <BillingsTab {...props} />}
            {tab === 'Payments' && <PaymentsTab payments={props.payments} />}
            {tab === 'Documents' && (
                <DocumentsTab documents={props.documents} />
            )}
            {tab === 'Officer terms' && <OfficerTermsTab {...props} />}
            {tab === 'Attendance' && (
                <AttendanceTab attendance={props.attendance} />
            )}
            {tab === 'Status history' && (
                <>
                    <StatusHistoryTab statusChanges={props.statusChanges} />
                    <TransfersCard transfers={props.transfers} />
                </>
            )}
            {tab === 'History' && <HistoryTab auditLogs={props.auditLogs} />}

            <Modal
                open={accountOpen}
                onClose={() => setAccountOpen(false)}
                title="Create portal account"
                description={member.full_name}
                size="sm"
            >
                <Form
                    {...createPortalAccount.form(member.id)}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setAccountOpen(false)}
                >
                    {({ errors, processing }) => (
                        <div className="flex flex-col gap-4">
                            <Field
                                label="Username"
                                htmlFor="portal_username"
                                error={errors.username}
                                required
                            >
                                <Input
                                    id="portal_username"
                                    name="username"
                                    defaultValue={props.suggestedUsername ?? ''}
                                    maxLength={50}
                                    autoCapitalize="none"
                                    spellCheck={false}
                                    required
                                />
                            </Field>
                            <p className="text-xs text-fg-subtle">
                                The starting password is the first letter of the
                                first name plus the last name, in lowercase
                                (e.g.{' '}
                                <span className="font-mono">mabaluado</span>
                                ). The member must choose a new password the
                                first time they sign in.
                            </p>
                            <div className="flex justify-end gap-2">
                                <Button
                                    variant="ghost"
                                    onClick={() => setAccountOpen(false)}
                                >
                                    Cancel
                                </Button>
                                <Button type="submit" loading={processing}>
                                    Create account
                                </Button>
                            </div>
                        </div>
                    )}
                </Form>
            </Modal>

            <Modal
                open={transferOpen}
                onClose={() => setTransferOpen(false)}
                title="Transfer to another club"
                description={`${member.full_name} · currently ${member.chapter?.name ?? ''}`}
                size="sm"
            >
                <Form
                    {...requestTransfer.form(member.id)}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setTransferOpen(false)}
                    resetOnSuccess
                >
                    {({ errors, processing }) => (
                        <div className="flex flex-col gap-4">
                            <Field
                                label="Receiving club"
                                htmlFor="to_chapter_id"
                                error={errors.to_chapter_id}
                                required
                            >
                                <Select
                                    id="to_chapter_id"
                                    name="to_chapter_id"
                                    required
                                    placeholder="Select club"
                                    options={props.transferClubs.map(
                                        (club) => ({
                                            value: club.id,
                                            label: club.name,
                                        }),
                                    )}
                                />
                            </Field>
                            <Field
                                label="Reason"
                                htmlFor="transfer_reason"
                                error={errors.reason}
                            >
                                <Input
                                    id="transfer_reason"
                                    name="reason"
                                    maxLength={255}
                                    placeholder="e.g. Moved to another town"
                                />
                            </Field>
                            <p className="text-xs text-fg-subtle">
                                Only active members in good standing can
                                transfer.{' '}
                                {props.transferIsImmediate
                                    ? 'As admin, the member moves immediately.'
                                    : 'The receiving club must accept before the member moves.'}{' '}
                                Payments already collected stay with this club;
                                unpaid billings move with the member.
                            </p>
                            <div className="flex justify-end gap-2">
                                <Button
                                    variant="ghost"
                                    onClick={() => setTransferOpen(false)}
                                >
                                    Cancel
                                </Button>
                                <Button type="submit" loading={processing}>
                                    {props.transferIsImmediate
                                        ? 'Transfer now'
                                        : 'Request transfer'}
                                </Button>
                            </div>
                        </div>
                    )}
                </Form>
            </Modal>

            <Modal
                open={issueOpen}
                onClose={() => setIssueOpen(false)}
                title="Issue document"
                description={`For ${member.full_name}`}
                size="sm"
            >
                <Form
                    {...issueDocument.form()}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setIssueOpen(false)}
                >
                    {({ errors, processing }) => (
                        <div className="flex flex-col gap-4">
                            <input
                                type="hidden"
                                name="member_id"
                                value={member.id}
                            />
                            <Field
                                label="Document"
                                htmlFor="type"
                                error={errors.type}
                                required
                            >
                                <Select
                                    id="type"
                                    name="type"
                                    options={props.documentTypes.filter(
                                        (type) =>
                                            type.value !== 'official_receipt',
                                    )}
                                    required
                                />
                            </Field>
                            <p className="text-xs text-fg-subtle">
                                Official receipts are issued automatically when
                                a payment is settled. A good standing
                                certificate requires an active member with no
                                dues overdue more than {standing.grace_days}{' '}
                                days.
                            </p>
                            <div className="flex justify-end gap-2">
                                <Button
                                    variant="ghost"
                                    onClick={() => setIssueOpen(false)}
                                >
                                    Cancel
                                </Button>
                                <Button type="submit" loading={processing}>
                                    Generate PDF
                                </Button>
                            </div>
                        </div>
                    )}
                </Form>
            </Modal>
        </>
    );
}

function ProfileTab({ member }: { member: Member }) {
    return (
        <div className="grid gap-6 lg:grid-cols-2">
            <Card>
                <CardHeader title="Personal" />
                <CardBody>
                    <DescriptionList
                        items={[
                            { label: 'Full name', value: member.full_name },
                            {
                                label: 'Birthdate',
                                value: date(member.birthdate),
                            },
                            {
                                label: 'Gender',
                                value: member.gender
                                    ? titleCase(member.gender)
                                    : '—',
                            },
                            {
                                label: 'Civil status',
                                value: member.civil_status
                                    ? titleCase(member.civil_status)
                                    : '—',
                            },
                            { label: 'Email', value: member.email ?? '—' },
                            { label: 'Mobile', value: member.mobile ?? '—' },
                            { label: 'Address', value: member.address ?? '—' },
                        ]}
                    />
                </CardBody>
            </Card>
            <Card>
                <CardHeader title="Membership" />
                <CardBody>
                    <DescriptionList
                        items={[
                            {
                                label: 'Member No.',
                                value: (
                                    <span className="font-mono">
                                        {member.member_no}
                                    </span>
                                ),
                            },
                            {
                                label: 'National I.D. No.',
                                value: member.national_id_no ? (
                                    <span className="font-mono">
                                        {member.national_id_no}
                                    </span>
                                ) : (
                                    '—'
                                ),
                            },
                            { label: 'Club', value: member.chapter?.name },
                            { label: 'Batch', value: member.batch_name ?? '—' },
                            {
                                label: 'Other positions',
                                value: member.other_positions ?? '—',
                            },
                            {
                                label: 'Signature',
                                value: member.signature_url ? (
                                    <img
                                        src={member.signature_url}
                                        alt={`Signature of ${member.full_name}`}
                                        className="h-12 w-auto rounded border border-line bg-white p-1"
                                    />
                                ) : (
                                    'Not uploaded'
                                ),
                            },
                            {
                                label: 'Inducted',
                                value: date(member.initiated_at),
                            },
                            {
                                label: 'Sponsor',
                                value: member.sponsor ? (
                                    <Link
                                        href={show.url(member.sponsor.id)}
                                        className="text-brand-700 hover:underline dark:text-brand-300"
                                    >
                                        {member.sponsor.first_name}{' '}
                                        {member.sponsor.last_name}
                                    </Link>
                                ) : (
                                    '—'
                                ),
                            },
                            {
                                label: 'Portal account',
                                value: member.user
                                    ? `${member.user.username ?? member.user.email}${member.user.username && member.user.email ? ` · ${member.user.email}` : ''} · last sign-in ${datetime(member.user.last_login_at)}`
                                    : 'No account yet',
                            },
                        ]}
                    />
                </CardBody>
            </Card>
        </div>
    );
}

function ApplicantStepsTab({
    member,
    applicantSteps,
    inductionSteps,
    canManageApplicant,
}: Props) {
    const done = new Map(applicantSteps.map((step) => [step.step, step]));
    const remaining = inductionSteps.filter(
        (option) => !done.has(String(option.value)),
    );

    const remove = (id: number) => {
        if (confirm('Remove this step from the applicant’s record?')) {
            router.delete(
                destroyApplicantStep.url({ member: member.id, step: id }),
                { preserveScroll: true },
            );
        }
    };

    return (
        <Card>
            <CardHeader
                title="(5) I's of becoming an Eagle"
                description="Steps are recorded here one at a time, or for every applicant at once from a Letter of Intent. Completing the Induction makes the applicant an active member."
            />
            <CardBody className="flex flex-col gap-6">
                <ol className="flex flex-col gap-2">
                    {inductionSteps.map((option) => {
                        const step = done.get(String(option.value));

                        return (
                            <li
                                key={option.value}
                                className="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-line px-4 py-2.5"
                            >
                                <span className="font-medium">
                                    {option.label}
                                </span>
                                <span className="flex items-center gap-2 text-sm">
                                    {step ? (
                                        <>
                                            <Badge tone="green">
                                                Done {date(step.completed_on)}
                                            </Badge>
                                            {step.letter_id && (
                                                <Link
                                                    href={showLetter.url(
                                                        step.letter_id,
                                                    )}
                                                    className="text-brand-700 hover:underline dark:text-brand-300"
                                                >
                                                    Letter
                                                </Link>
                                            )}
                                            {canManageApplicant && (
                                                <Button
                                                    variant="ghost"
                                                    size="sm"
                                                    onClick={() =>
                                                        remove(step.id)
                                                    }
                                                >
                                                    Remove
                                                </Button>
                                            )}
                                        </>
                                    ) : (
                                        <Badge>Not yet</Badge>
                                    )}
                                </span>
                            </li>
                        );
                    })}
                </ol>

                {canManageApplicant && remaining.length > 0 && (
                    <Form
                        {...storeApplicantStep.form(member.id)}
                        options={{ preserveScroll: true }}
                        resetOnSuccess
                        className="grid gap-4 border-t border-line pt-5 sm:grid-cols-[1fr_auto_auto] sm:items-end"
                    >
                        {({ errors, processing }) => (
                            <>
                                <Field
                                    label="Record a step"
                                    htmlFor="step"
                                    error={errors.step}
                                >
                                    <Select
                                        id="step"
                                        name="step"
                                        options={remaining}
                                    />
                                </Field>
                                <Field
                                    label="Date done"
                                    htmlFor="completed_on"
                                    error={errors.completed_on}
                                >
                                    <Input
                                        id="completed_on"
                                        name="completed_on"
                                        type="date"
                                        max={today()}
                                        defaultValue={today()}
                                    />
                                </Field>
                                <Button type="submit" loading={processing}>
                                    Record
                                </Button>
                            </>
                        )}
                    </Form>
                )}
            </CardBody>
        </Card>
    );
}

function BillingsTab({ member, billings, balance }: Props) {
    const can = useCan();
    const [open, setOpen] = useState(false);

    return (
        <Card>
            <CardHeader
                title="Billings"
                description="Dues and fees charged to this member"
                actions={
                    can('billings.manage') && (
                        <div className="flex flex-wrap gap-2">
                            {member.email && balance > 0 && (
                                <Button
                                    size="sm"
                                    variant="ghost"
                                    onClick={() =>
                                        router.post(
                                            remindMember.url(member.id),
                                            {},
                                            { preserveScroll: true },
                                        )
                                    }
                                >
                                    Send dues reminder
                                </Button>
                            )}
                            <Button
                                size="sm"
                                variant="outline"
                                onClick={() => setOpen(true)}
                            >
                                Add billing
                            </Button>
                        </div>
                    )
                }
            />
            {billings.length === 0 ? (
                <EmptyState title="No billings yet" />
            ) : (
                <Table>
                    <thead>
                        <tr>
                            <Th>Reference</Th>
                            <Th>Description</Th>
                            <Th>Due</Th>
                            <Th className="text-right">Amount</Th>
                            <Th className="text-right">Balance</Th>
                            <Th>Status</Th>
                            <Th>Last reminded</Th>
                        </tr>
                    </thead>
                    <tbody>
                        {billings.map((billing) => (
                            <Tr key={billing.id}>
                                <Td className="font-mono text-xs">
                                    {billing.reference_no}
                                </Td>
                                <Td>
                                    {billing.description}
                                    {billing.period_label && (
                                        <span className="text-fg-subtle">
                                            {' '}
                                            · {billing.period_label}
                                        </span>
                                    )}
                                </Td>
                                <Td>{date(billing.due_date)}</Td>
                                <Td className="text-right tabular-nums">
                                    {money(billing.amount)}
                                </Td>
                                <Td className="text-right font-medium tabular-nums">
                                    {money(billing.balance)}
                                </Td>
                                <Td>
                                    <StatusBadge status={billing.status} />
                                </Td>
                                <Td
                                    className="text-fg-muted"
                                    title={
                                        billing.last_reminded_at
                                            ? datetime(billing.last_reminded_at)
                                            : undefined
                                    }
                                >
                                    {billing.last_reminded_at
                                        ? date(billing.last_reminded_at)
                                        : '—'}
                                </Td>
                            </Tr>
                        ))}
                    </tbody>
                </Table>
            )}

            <Modal
                open={open}
                onClose={() => setOpen(false)}
                title="Add billing"
                description={`Charge ${member.full_name}`}
            >
                <Form
                    {...storeBilling.form()}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                >
                    {({ errors, processing }) => (
                        <div className="grid gap-4 sm:grid-cols-2">
                            <input
                                type="hidden"
                                name="member_id"
                                value={member.id}
                            />
                            <Field
                                label="Description"
                                htmlFor="description"
                                error={errors.description}
                                required
                                className="sm:col-span-2"
                            >
                                <Input
                                    id="description"
                                    name="description"
                                    required
                                    placeholder="e.g. Anniversary contribution"
                                />
                            </Field>
                            <Field
                                label="Amount (₱)"
                                htmlFor="amount"
                                error={errors.amount}
                                required
                            >
                                <Input
                                    id="amount"
                                    name="amount"
                                    type="number"
                                    step="0.01"
                                    min="1"
                                    required
                                />
                            </Field>
                            <Field
                                label="Due date"
                                htmlFor="due_date"
                                error={errors.due_date}
                            >
                                <Input
                                    id="due_date"
                                    name="due_date"
                                    type="date"
                                />
                            </Field>
                            <Field
                                label="Period"
                                htmlFor="period_label"
                                error={errors.period_label}
                                hint="Optional, e.g. 2026-11"
                            >
                                <Input id="period_label" name="period_label" />
                            </Field>
                            <Field
                                label="Remarks"
                                htmlFor="remarks"
                                error={errors.remarks}
                            >
                                <Input id="remarks" name="remarks" />
                            </Field>
                            <div className="flex justify-end gap-2 sm:col-span-2">
                                <Button
                                    variant="ghost"
                                    onClick={() => setOpen(false)}
                                >
                                    Cancel
                                </Button>
                                <Button type="submit" loading={processing}>
                                    Add billing
                                </Button>
                            </div>
                        </div>
                    )}
                </Form>
            </Modal>
        </Card>
    );
}

function PaymentsTab({ payments }: { payments: Payment[] }) {
    return (
        <Card>
            <CardHeader title="Payments" />
            {payments.length === 0 ? (
                <EmptyState title="No payments yet" />
            ) : (
                <Table>
                    <thead>
                        <tr>
                            <Th>Reference</Th>
                            <Th>OR No.</Th>
                            <Th>Method</Th>
                            <Th>Date</Th>
                            <Th className="text-right">Amount</Th>
                            <Th>Status</Th>
                        </tr>
                    </thead>
                    <tbody>
                        {payments.map((payment) => (
                            <Tr key={payment.id}>
                                <Td>
                                    <Link
                                        href={showPayment.url(payment.id)}
                                        className="font-mono text-xs text-brand-700 hover:underline dark:text-brand-300"
                                    >
                                        {payment.reference_no}
                                    </Link>
                                </Td>
                                <Td className="font-mono text-xs">
                                    {payment.or_number ?? '—'}
                                </Td>
                                <Td>
                                    {payment.method
                                        ? titleCase(payment.method)
                                        : titleCase(payment.channel)}
                                </Td>
                                <Td>
                                    {datetime(
                                        payment.paid_at ?? payment.created_at,
                                    )}
                                </Td>
                                <Td className="text-right font-medium tabular-nums">
                                    {money(payment.amount)}
                                </Td>
                                <Td>
                                    <StatusBadge status={payment.status} />
                                </Td>
                            </Tr>
                        ))}
                    </tbody>
                </Table>
            )}
        </Card>
    );
}

function DocumentsTab({ documents }: { documents: GeneratedDocument[] }) {
    return (
        <Card>
            <CardHeader
                title="Documents"
                description="Generated certificates, receipts, and ID cards"
            />
            {documents.length === 0 ? (
                <EmptyState title="No documents issued yet" />
            ) : (
                <Table>
                    <thead>
                        <tr>
                            <Th>Document No.</Th>
                            <Th>Type</Th>
                            <Th>Issued</Th>
                            <Th>Valid until</Th>
                            <Th>Status</Th>
                            <Th />
                        </tr>
                    </thead>
                    <tbody>
                        {documents.map((document) => (
                            <Tr key={document.id}>
                                <Td className="font-mono text-xs">
                                    {document.document_no}
                                </Td>
                                <Td>{titleCase(document.type)}</Td>
                                <Td>{datetime(document.issued_at)}</Td>
                                <Td>{date(document.valid_until)}</Td>
                                <Td>
                                    <StatusBadge
                                        status={
                                            document.revoked_at
                                                ? 'revoked'
                                                : 'valid'
                                        }
                                    />
                                </Td>
                                <Td className="text-right">
                                    <a
                                        href={download.url(document.id)}
                                        target="_blank"
                                        rel="noreferrer"
                                        className="inline-flex items-center gap-1 text-sm font-medium text-brand-700 hover:underline dark:text-brand-300"
                                    >
                                        <DownloadIcon className="size-4" /> PDF
                                    </a>
                                </Td>
                            </Tr>
                        ))}
                    </tbody>
                </Table>
            )}
        </Card>
    );
}

function OfficerTermsTab({ member, officerTerms, chapters, positions }: Props) {
    const can = useCan();

    return (
        <Card>
            <CardHeader
                title="Officer terms"
                description="Positions held in the organization"
            />
            {officerTerms.length === 0 ? (
                <EmptyState title="No officer terms recorded" />
            ) : (
                <Table>
                    <thead>
                        <tr>
                            <Th>Position</Th>
                            <Th>Club</Th>
                            <Th>Term</Th>
                            <Th />
                        </tr>
                    </thead>
                    <tbody>
                        {officerTerms.map((term) => (
                            <Tr key={term.id}>
                                <Td className="font-medium">
                                    {positions.find(
                                        (p) => p.value === term.position,
                                    )?.label ?? term.position}
                                </Td>
                                <Td>{term.chapter?.name}</Td>
                                <Td>
                                    {date(term.term_start)} –{' '}
                                    {term.term_end
                                        ? date(term.term_end)
                                        : 'present'}
                                </Td>
                                <Td className="text-right">
                                    {can('officers.manage') && (
                                        <button
                                            type="button"
                                            className="text-xs text-red-600 hover:underline"
                                            onClick={() => {
                                                if (
                                                    confirm(
                                                        'Remove this officer term?',
                                                    )
                                                ) {
                                                    router.delete(
                                                        destroyTerm.url(
                                                            term.id,
                                                        ),
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    );
                                                }
                                            }}
                                        >
                                            Remove
                                        </button>
                                    )}
                                </Td>
                            </Tr>
                        ))}
                    </tbody>
                </Table>
            )}
            {can('officers.manage') && (
                <Form
                    {...storeTerm.form(member.id)}
                    options={{ preserveScroll: true }}
                    resetOnSuccess
                    className="grid gap-3 border-t border-line p-5 sm:grid-cols-5 sm:items-end"
                >
                    {({ errors, processing }) => (
                        <>
                            <Field
                                label="Position"
                                htmlFor="position"
                                error={errors.position}
                            >
                                <Select
                                    id="position"
                                    name="position"
                                    options={positions}
                                    required
                                />
                            </Field>
                            <Field
                                label="Club"
                                htmlFor="term_chapter"
                                error={errors.chapter_id}
                            >
                                <Select
                                    id="term_chapter"
                                    name="chapter_id"
                                    options={chapters.map((chapter) => ({
                                        value: chapter.id,
                                        label: chapter.name,
                                    }))}
                                    defaultValue={member.chapter_id}
                                />
                            </Field>
                            <Field
                                label="Term start"
                                htmlFor="term_start"
                                error={errors.term_start}
                            >
                                <Input
                                    id="term_start"
                                    name="term_start"
                                    type="date"
                                    required
                                />
                            </Field>
                            <Field
                                label="Term end"
                                htmlFor="term_end"
                                error={errors.term_end}
                            >
                                <Input
                                    id="term_end"
                                    name="term_end"
                                    type="date"
                                />
                            </Field>
                            <Button type="submit" loading={processing}>
                                Add term
                            </Button>
                        </>
                    )}
                </Form>
            )}
        </Card>
    );
}

function StatusHistoryTab({
    statusChanges,
}: {
    statusChanges: MemberStatusChange[];
}) {
    return (
        <Card>
            <CardHeader
                title="Status history"
                description="Every change to this member's status, newest first"
            />
            {statusChanges.length === 0 ? (
                <EmptyState title="No status changes recorded" />
            ) : (
                <Table>
                    <thead>
                        <tr>
                            <Th>Effective</Th>
                            <Th>Change</Th>
                            <Th>Reason</Th>
                            <Th>Recorded by</Th>
                        </tr>
                    </thead>
                    <tbody>
                        {statusChanges.map((change) => (
                            <Tr key={change.id}>
                                <Td className="whitespace-nowrap">
                                    {date(change.effective_on)}
                                </Td>
                                <Td>
                                    <div className="flex items-center gap-1.5">
                                        {change.from_status && (
                                            <>
                                                <StatusBadge
                                                    status={change.from_status}
                                                />
                                                <span
                                                    aria-label="to"
                                                    className="text-fg-subtle"
                                                >
                                                    →
                                                </span>
                                            </>
                                        )}
                                        <StatusBadge
                                            status={change.to_status}
                                        />
                                    </div>
                                </Td>
                                <Td className="text-fg-muted">
                                    {change.reason ?? '—'}
                                </Td>
                                <Td className="text-xs whitespace-nowrap text-fg-subtle">
                                    {change.changed_by?.name ?? 'System'} ·{' '}
                                    {datetime(change.created_at)}
                                </Td>
                            </Tr>
                        ))}
                    </tbody>
                </Table>
            )}
        </Card>
    );
}

function AttendanceTab({ attendance }: { attendance: Props['attendance'] }) {
    const { summary, records } = attendance;

    return (
        <>
            <div className="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <StatCard
                    label="Attendance rate"
                    value={summary.rate === null ? '—' : `${summary.rate}%`}
                    hint="Club meetings, excused absences left out"
                    tone="brand"
                />
                <StatCard
                    label="Present"
                    value={summary.present}
                    tone="success"
                />
                <StatCard
                    label="Absent / Excused"
                    value={`${summary.absent} / ${summary.excused}`}
                    tone="warning"
                />
                <StatCard
                    label="Events attended"
                    value={summary.events_attended}
                    hint="District and region events"
                />
            </div>
            <Card>
                <CardHeader
                    title="Recent attendance"
                    description="The last 50 meetings and events this member was marked for"
                />
                {records.length === 0 ? (
                    <EmptyState title="No attendance recorded" />
                ) : (
                    <Table>
                        <thead>
                            <tr>
                                <Th>Date</Th>
                                <Th>Meeting</Th>
                                <Th>Status</Th>
                                <Th>Note</Th>
                            </tr>
                        </thead>
                        <tbody>
                            {records.map((record) => (
                                <Tr key={record.id}>
                                    <Td className="whitespace-nowrap">
                                        {date(record.meeting?.held_on ?? null)}
                                    </Td>
                                    <Td>
                                        <Link
                                            href={showMeeting.url(
                                                record.meeting_id,
                                            )}
                                            className="font-medium text-fg hover:text-brand-700 dark:hover:text-brand-300"
                                        >
                                            {record.meeting?.title}
                                        </Link>
                                        <p className="text-xs text-fg-subtle">
                                            {record.meeting?.level === 'club'
                                                ? record.meeting.chapter?.name
                                                : record.meeting?.level ===
                                                    'district'
                                                  ? `${record.meeting.district?.name ?? 'District'} event`
                                                  : 'Region event'}
                                        </p>
                                    </Td>
                                    <Td>
                                        <StatusBadge status={record.status} />
                                    </Td>
                                    <Td className="text-fg-muted">
                                        {record.note ?? '—'}
                                    </Td>
                                </Tr>
                            ))}
                        </tbody>
                    </Table>
                )}
            </Card>
        </>
    );
}

function TransfersCard({ transfers }: { transfers: MemberTransfer[] }) {
    return (
        <Card className="mt-6">
            <CardHeader
                title="Club transfers"
                description="Moves between clubs, newest first"
            />
            {transfers.length === 0 ? (
                <EmptyState title="No transfers" />
            ) : (
                <Table>
                    <thead>
                        <tr>
                            <Th>Requested</Th>
                            <Th>From → To</Th>
                            <Th>Status</Th>
                            <Th>Notes</Th>
                        </tr>
                    </thead>
                    <tbody>
                        {transfers.map((transfer) => (
                            <Tr key={transfer.id}>
                                <Td className="whitespace-nowrap">
                                    <p>{date(transfer.created_at)}</p>
                                    <p className="text-xs text-fg-subtle">
                                        {transfer.requester?.name ?? 'System'}
                                    </p>
                                </Td>
                                <Td>
                                    {transfer.from_chapter?.name} →{' '}
                                    {transfer.to_chapter?.name}
                                </Td>
                                <Td>
                                    <StatusBadge status={transfer.status} />
                                    {transfer.decided_at && (
                                        <p className="mt-1 text-xs text-fg-subtle">
                                            {transfer.decider?.name ?? 'System'}{' '}
                                            · {date(transfer.decided_at)}
                                        </p>
                                    )}
                                </Td>
                                <Td className="text-fg-muted">
                                    {[transfer.reason, transfer.decision_note]
                                        .filter(Boolean)
                                        .join(' · ') || '—'}
                                </Td>
                            </Tr>
                        ))}
                    </tbody>
                </Table>
            )}
        </Card>
    );
}

function HistoryTab({ auditLogs }: { auditLogs?: AuditEntry[] }) {
    return (
        <Card>
            <CardHeader
                title="Change history"
                description="Audit trail for this member record"
            />
            {auditLogs === undefined ? (
                <div className="flex flex-col gap-3 p-5">
                    {Array.from({ length: 4 }).map((_, index) => (
                        <Skeleton key={index} className="h-10" />
                    ))}
                </div>
            ) : auditLogs.length === 0 ? (
                <EmptyState title="No changes recorded" />
            ) : (
                <ol className="divide-y divide-line">
                    {auditLogs.map((entry) => (
                        <li key={entry.id} className="px-5 py-3">
                            <div className="flex flex-wrap items-center justify-between gap-2 text-sm">
                                <span className="font-medium">
                                    {titleCase(entry.event)}
                                </span>
                                <span className="text-xs text-fg-subtle">
                                    {entry.user?.name ?? 'System'} ·{' '}
                                    {datetime(entry.created_at)}
                                </span>
                            </div>
                            {entry.new_values && entry.event === 'updated' && (
                                <ul className="mt-1 flex flex-col gap-0.5 text-xs text-fg-muted">
                                    {Object.entries(entry.new_values).map(
                                        ([key, value]) => (
                                            <li key={key}>
                                                <span className="font-medium text-fg">
                                                    {titleCase(key)}
                                                </span>
                                                :{' '}
                                                <span className="line-through opacity-70">
                                                    {displayValue(
                                                        entry.old_values?.[key],
                                                    )}
                                                </span>{' '}
                                                → {displayValue(value)}
                                            </li>
                                        ),
                                    )}
                                </ul>
                            )}
                        </li>
                    ))}
                </ol>
            )}
        </Card>
    );
}
