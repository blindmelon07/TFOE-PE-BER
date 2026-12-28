import { Form, Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import { ReasonDialog } from '@/components/reason-dialog';
import { Badge, StatusBadge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardBody,
    CardHeader,
    DescriptionList,
    PageHeader,
} from '@/components/ui/card';
import { Field, InputError, Select } from '@/components/ui/form';
import { date, datetime } from '@/lib/format';
import { show as showMember } from '@/routes/members';
import { approve, index, reject } from '@/routes/registrations';
import type { MemberRegistration } from '@/types';

type Match = {
    id: number;
    member_no: string;
    full_name: string;
    chapter: string | null;
    status: string;
    archived: boolean;
    reasons: string[];
    can_link: boolean;
};

type Props = {
    registration: MemberRegistration;
    matches: Match[];
    clubMembers: { id: number; label: string }[];
};

const NEW_APPLICANT = 'new';

export default function RegistrationShow({
    registration,
    matches,
    clubMembers,
}: Props) {
    const [choice, setChoice] = useState('');
    const [rejecting, setRejecting] = useState(false);
    const isPending = registration.status === 'pending';

    return (
        <>
            <Head title={registration.full_name} />
            <Link
                href={index.url()}
                className="text-sm text-fg-muted hover:underline"
            >
                Back to registrations
            </Link>
            <div className="mt-2">
                <PageHeader
                    title={registration.full_name}
                    description={`Registered under ${registration.chapter?.name ?? 'a club'} on ${datetime(registration.created_at)}`}
                    actions={<StatusBadge status={registration.status} />}
                />
            </div>

            <div className="grid items-start gap-6 lg:grid-cols-2">
                <Card>
                    <CardHeader title="Details they entered" />
                    <CardBody>
                        <DescriptionList
                            items={[
                                {
                                    label: 'Birthdate',
                                    value: date(registration.birthdate),
                                },
                                {
                                    label: 'Mobile',
                                    value: registration.mobile,
                                },
                                { label: 'Email', value: registration.email },
                                {
                                    label: 'Club',
                                    value: registration.chapter?.name,
                                },
                            ]}
                        />
                    </CardBody>
                </Card>

                {isPending ? (
                    <Card>
                        <CardHeader
                            title="Which member is this?"
                            description="Call the number if you are not sure who sent this. Approving lets them see this member's dues and documents."
                        />
                        <CardBody>
                            {matches.length === 0 ? (
                                <p className="text-sm text-fg-muted">
                                    No member has the same name, email or mobile
                                    number. Look for another spelling in the
                                    list below.
                                </p>
                            ) : (
                                <ul className="flex flex-col gap-2">
                                    {matches.map((match) => (
                                        <li
                                            key={match.id}
                                            className="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-line p-3"
                                        >
                                            <div className="min-w-0 text-sm">
                                                <p className="font-medium">
                                                    {match.full_name}
                                                </p>
                                                <p className="text-fg-muted">
                                                    {match.member_no},{' '}
                                                    {match.chapter ?? 'no club'}
                                                </p>
                                                <p className="mt-1 flex flex-wrap gap-1">
                                                    {match.reasons.map(
                                                        (reason) => (
                                                            <Badge
                                                                key={reason}
                                                                tone="blue"
                                                            >
                                                                {reason}
                                                            </Badge>
                                                        ),
                                                    )}
                                                </p>
                                            </div>
                                            {match.can_link ? (
                                                <Button
                                                    size="sm"
                                                    variant={
                                                        choice ===
                                                        String(match.id)
                                                            ? 'primary'
                                                            : 'outline'
                                                    }
                                                    aria-pressed={
                                                        choice ===
                                                        String(match.id)
                                                    }
                                                    onClick={() =>
                                                        setChoice(
                                                            String(match.id),
                                                        )
                                                    }
                                                >
                                                    {choice === String(match.id)
                                                        ? 'Chosen'
                                                        : 'Choose'}
                                                </Button>
                                            ) : (
                                                <p className="max-w-40 text-xs text-fg-subtle">
                                                    Cannot be chosen: in another
                                                    club, archived, or already
                                                    has an account.
                                                </p>
                                            )}
                                        </li>
                                    ))}
                                </ul>
                            )}

                            <Form
                                {...approve.form(registration.id)}
                                options={{ preserveScroll: true }}
                                className="mt-5 flex flex-col gap-4"
                            >
                                {({ errors, processing }) => (
                                    <>
                                        <input
                                            type="hidden"
                                            name="add_as_applicant"
                                            value={
                                                choice === NEW_APPLICANT
                                                    ? '1'
                                                    : '0'
                                            }
                                        />
                                        <input
                                            type="hidden"
                                            name="member_id"
                                            value={
                                                choice === NEW_APPLICANT
                                                    ? ''
                                                    : choice
                                            }
                                        />
                                        <Field
                                            label="Member record"
                                            htmlFor="member-choice"
                                            error={errors.member_id}
                                            hint={
                                                choice === NEW_APPLICANT
                                                    ? 'Creates a new member record with the status Applicant.'
                                                    : 'Only members without a portal account are listed.'
                                            }
                                        >
                                            <Select
                                                id="member-choice"
                                                value={choice}
                                                onChange={(event) =>
                                                    setChoice(
                                                        event.target.value,
                                                    )
                                                }
                                                placeholder="Choose a member"
                                                options={[
                                                    {
                                                        value: NEW_APPLICANT,
                                                        label: 'Not on the list: add as applicant',
                                                    },
                                                    ...clubMembers.map(
                                                        (member) => ({
                                                            value: member.id,
                                                            label: member.label,
                                                        }),
                                                    ),
                                                ]}
                                            />
                                        </Field>
                                        <InputError
                                            message={
                                                errors.email ??
                                                errors.username ??
                                                errors.status
                                            }
                                        />
                                        <div className="flex justify-end gap-2">
                                            <Button
                                                variant="outline"
                                                onClick={() =>
                                                    setRejecting(true)
                                                }
                                            >
                                                Reject
                                            </Button>
                                            <Button
                                                type="submit"
                                                loading={processing}
                                                disabled={choice === ''}
                                            >
                                                Approve
                                            </Button>
                                        </div>
                                    </>
                                )}
                            </Form>
                        </CardBody>
                    </Card>
                ) : (
                    <Card>
                        <CardHeader title="Decision" />
                        <CardBody>
                            <DescriptionList
                                items={[
                                    {
                                        label: 'Decided by',
                                        value: registration.decider?.name,
                                    },
                                    {
                                        label: 'Date',
                                        value: datetime(
                                            registration.decided_at,
                                        ),
                                    },
                                    ...(registration.member
                                        ? [
                                              {
                                                  label: 'Member record',
                                                  value: (
                                                      <Link
                                                          href={showMember.url(
                                                              registration
                                                                  .member.id,
                                                          )}
                                                          className="text-brand-700 hover:underline dark:text-brand-300"
                                                      >
                                                          {
                                                              registration
                                                                  .member
                                                                  .full_name
                                                          }
                                                      </Link>
                                                  ),
                                              },
                                          ]
                                        : []),
                                    ...(registration.decision_note
                                        ? [
                                              {
                                                  label: 'Reason',
                                                  value: registration.decision_note,
                                              },
                                          ]
                                        : []),
                                ]}
                            />
                        </CardBody>
                    </Card>
                )}
            </div>

            <ReasonDialog
                open={rejecting}
                onClose={() => setRejecting(false)}
                title="Reject registration"
                description="They will see this reason in an email if they gave an address."
                action={reject.form(registration.id)}
                confirmLabel="Reject registration"
            />
        </>
    );
}
