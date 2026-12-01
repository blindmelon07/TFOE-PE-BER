import { Head, Link, router } from '@inertiajs/react';
import { Badge, StatusBadge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, EmptyState, PageHeader } from '@/components/ui/card';
import { Select } from '@/components/ui/form';
import { Table, Td, Th, Tr } from '@/components/ui/table';
import { datetime } from '@/lib/format';
import { show } from '@/routes/members';
import {
    resetPassword,
    store as createAccount,
} from '@/routes/members/portal-account';
import { index, store as createAll } from '@/routes/portal-accounts';
import type { MemberStatus } from '@/types';

type AccountRow = {
    id: number;
    member_no: string;
    full_name: string;
    status: MemberStatus;
    can_have_account: boolean;
    account: {
        username: string | null;
        email: string | null;
        is_active: boolean;
        is_officer: boolean;
        last_login_at: string | null;
        starting_password: string | null;
    } | null;
};

type Props = {
    chapters: { id: number; name: string }[];
    chapter: { id: number; name: string } | null;
    members: AccountRow[];
};

export default function PortalAccountsIndex({
    chapters,
    chapter,
    members,
}: Props) {
    const withoutAccount = members.filter(
        (member) => !member.account && member.can_have_account,
    );
    const waiting = members.filter(
        (member) => member.account?.starting_password,
    );

    const post = (url: string, question: string) => {
        if (confirm(question)) {
            router.post(url, {}, { preserveScroll: true });
        }
    };

    return (
        <>
            <Head title="Portal accounts" />
            <PageHeader
                title={`Portal accounts${chapter ? ` · ${chapter.name}` : ''}`}
                description="Create member accounts and print the sign-in details to hand out. Members must choose a new password the first time they sign in."
                actions={
                    chapter && (
                        <div className="flex flex-wrap gap-2 print:hidden">
                            {chapters.length > 1 && (
                                <Select
                                    aria-label="Club"
                                    value={chapter.id}
                                    onChange={(event) =>
                                        router.get(
                                            index.url({
                                                query: {
                                                    chapter_id:
                                                        event.target.value,
                                                },
                                            }),
                                        )
                                    }
                                    options={chapters.map((club) => ({
                                        value: club.id,
                                        label: club.name,
                                    }))}
                                    className="h-9 w-56"
                                />
                            )}
                            <Button
                                variant="outline"
                                onClick={() => window.print()}
                                disabled={members.length === 0}
                            >
                                Print list
                            </Button>
                            {withoutAccount.length > 0 && (
                                <Button
                                    onClick={() =>
                                        post(
                                            createAll.url({
                                                query: {
                                                    chapter_id: chapter.id,
                                                },
                                            }),
                                            `Create portal accounts for ${withoutAccount.length} members of ${chapter.name}?`,
                                        )
                                    }
                                >
                                    Create accounts for all (
                                    {withoutAccount.length})
                                </Button>
                            )}
                        </div>
                    )
                }
            />

            <p className="mb-4 text-sm text-fg-muted">
                {members.length - withoutAccount.length} of {members.length}{' '}
                members have an account · {waiting.length} still on their
                starting password · sign in at{' '}
                <span className="font-mono">{window.location.host}</span>
            </p>

            <Card className="print:border-0 print:shadow-none">
                {chapter === null ? (
                    <EmptyState
                        title="No club assigned"
                        description="Portal accounts are managed by club officers for their own club."
                    />
                ) : members.length === 0 ? (
                    <EmptyState
                        title="No members yet"
                        description="Add members to this club first."
                    />
                ) : (
                    <Table>
                        <thead>
                            <tr>
                                <Th>Member</Th>
                                <Th>Username</Th>
                                <Th>Starting password</Th>
                                <Th className="print:hidden">Last sign-in</Th>
                                <Th className="print:hidden" />
                            </tr>
                        </thead>
                        <tbody>
                            {members.map((member) => (
                                <Tr
                                    key={member.id}
                                    className="break-inside-avoid"
                                >
                                    <Td>
                                        <Link
                                            href={show.url(member.id)}
                                            className="font-medium hover:text-brand-700 dark:hover:text-brand-300"
                                        >
                                            {member.full_name}
                                        </Link>
                                        <p className="font-mono text-xs text-fg-subtle">
                                            {member.member_no}
                                        </p>
                                    </Td>
                                    <Td className="font-mono">
                                        {member.account
                                            ? (member.account.username ??
                                              member.account.email)
                                            : '—'}
                                    </Td>
                                    <Td>
                                        <AccountState member={member} />
                                    </Td>
                                    <Td className="text-xs text-fg-muted print:hidden">
                                        {member.account?.last_login_at
                                            ? datetime(
                                                  member.account.last_login_at,
                                              )
                                            : '—'}
                                    </Td>
                                    <Td className="text-right print:hidden">
                                        {!member.account &&
                                            member.can_have_account && (
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    onClick={() =>
                                                        post(
                                                            createAccount.url(
                                                                member.id,
                                                            ),
                                                            `Create a portal account for ${member.full_name}?`,
                                                        )
                                                    }
                                                >
                                                    Create account
                                                </Button>
                                            )}
                                        {member.account &&
                                            !member.account.is_officer && (
                                                <Button
                                                    variant="ghost"
                                                    size="sm"
                                                    onClick={() =>
                                                        post(
                                                            resetPassword.url(
                                                                member.id,
                                                            ),
                                                            `Reset ${member.full_name}'s password to the starting password? They will have to choose a new one when they sign in.`,
                                                        )
                                                    }
                                                >
                                                    Reset password
                                                </Button>
                                            )}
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

function AccountState({ member }: { member: AccountRow }) {
    if (!member.account) {
        return member.can_have_account ? (
            <span className="text-fg-subtle">No account yet</span>
        ) : (
            <StatusBadge status={member.status} />
        );
    }

    if (member.account.starting_password) {
        return (
            <span className="font-mono">
                {member.account.starting_password}
            </span>
        );
    }

    if (!member.account.is_active) {
        return <Badge tone="red">Deactivated</Badge>;
    }

    return (
        <Badge tone="green">
            {member.account.is_officer ? 'Officer account' : 'Own password set'}
        </Badge>
    );
}
