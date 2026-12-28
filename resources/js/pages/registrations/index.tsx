import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import { FilterBar } from '@/components/filter-bar';
import { StatusBadge } from '@/components/ui/badge';
import { Button, buttonClasses } from '@/components/ui/button';
import {
    Card,
    CardBody,
    CardHeader,
    EmptyState,
    PageHeader,
} from '@/components/ui/card';
import { Field, Select, Textarea } from '@/components/ui/form';
import { Pagination, Table, Td, Th, Tr } from '@/components/ui/table';
import { datetime } from '@/lib/format';
import { poster, show } from '@/routes/registrations';
import type { MemberRegistration, Option, Paginated } from '@/types';

type Club = { id: number; name: string; register_url: string };

type Props = {
    registrations: Paginated<MemberRegistration>;
    filters: Record<string, string>;
    statuses: Option[];
    clubs: Club[];
};

export default function RegistrationsIndex({
    registrations,
    filters,
    statuses,
    clubs,
}: Props) {
    return (
        <>
            <Head title="Registrations" />
            <PageHeader
                title="Registrations"
                description="Members asking for a portal account. Check each one against your member list before approving."
            />

            <Card>
                <FilterBar
                    values={filters}
                    fields={[
                        {
                            name: 'status',
                            label: 'Status',
                            type: 'select',
                            options: statuses,
                        },
                    ]}
                />
                {registrations.data.length === 0 ? (
                    <EmptyState
                        title="No registrations"
                        description="Share the poster or message below so members know they can register."
                    />
                ) : (
                    <Table>
                        <thead>
                            <tr>
                                <Th>Name</Th>
                                <Th>Club</Th>
                                <Th>Mobile</Th>
                                <Th>Sent</Th>
                                <Th>Status</Th>
                            </tr>
                        </thead>
                        <tbody>
                            {registrations.data.map((registration) => (
                                <Tr key={registration.id}>
                                    <Td>
                                        <Link
                                            href={show.url(registration.id)}
                                            className="font-medium text-brand-700 hover:underline dark:text-brand-300"
                                        >
                                            {registration.full_name}
                                        </Link>
                                    </Td>
                                    <Td>{registration.chapter?.name}</Td>
                                    <Td>{registration.mobile}</Td>
                                    <Td className="whitespace-nowrap">
                                        {datetime(registration.created_at)}
                                    </Td>
                                    <Td>
                                        <StatusBadge
                                            status={registration.status}
                                        />
                                    </Td>
                                </Tr>
                            ))}
                        </tbody>
                    </Table>
                )}
                <Pagination page={registrations} />
            </Card>

            {clubs.length > 0 && <InviteCard clubs={clubs} />}
        </>
    );
}

function InviteCard({ clubs }: { clubs: Club[] }) {
    const [clubId, setClubId] = useState(clubs[0].id);
    const [copied, setCopied] = useState(false);
    const club = clubs.find((item) => item.id === clubId) ?? clubs[0];
    const message = `Magandang araw, mga kapatid sa ${club.name}!

May member portal na po tayo. Dito ninyo makikita ang inyong dues, official receipts, documents at announcements.

Mag-register dito: ${club.register_url}

1. Ilagay ang inyong detalye at gumawa ng password.
2. Iche-check ito ng ating club secretary.
3. Kapag approved na, puwede na kayong mag-sign in.

Kung may tanong, mag-message lang sa ating club secretary. Salamat po!`;

    const copy = async () => {
        await navigator.clipboard.writeText(message);
        setCopied(true);
    };

    return (
        <Card className="mt-6">
            <CardHeader
                title="Invite members"
                description="Post the message in your group chat and print the poster for your next meeting."
            />
            <CardBody className="flex flex-col gap-4">
                {clubs.length > 1 && (
                    <Field label="Club" htmlFor="invite-club">
                        <Select
                            id="invite-club"
                            value={club.id}
                            onChange={(event) => {
                                setClubId(Number(event.target.value));
                                setCopied(false);
                            }}
                            options={clubs.map((item) => ({
                                value: item.id,
                                label: item.name,
                            }))}
                            className="max-w-sm"
                        />
                    </Field>
                )}
                <Field label="Group chat message" htmlFor="invite-message">
                    <Textarea
                        id="invite-message"
                        value={message}
                        readOnly
                        rows={13}
                    />
                </Field>
                <div className="flex flex-wrap gap-2">
                    <Button onClick={() => void copy()}>
                        {copied ? 'Copied' : 'Copy message'}
                    </Button>
                    <a
                        href={poster.url({ query: { chapter_id: club.id } })}
                        className={buttonClasses('outline')}
                    >
                        Download poster
                    </a>
                    {clubs.length > 1 && (
                        <a
                            href={poster.url()}
                            className={buttonClasses('ghost')}
                        >
                            Posters for all clubs
                        </a>
                    )}
                </div>
            </CardBody>
        </Card>
    );
}
