import { Head, Link } from '@inertiajs/react';
import { Avatar } from '@/components/avatar';
import { FilterBar } from '@/components/filter-bar';
import { PlusIcon } from '@/components/icons';
import { StatusBadge } from '@/components/ui/badge';
import { LinkButton } from '@/components/ui/button';
import { Card, EmptyState, PageHeader } from '@/components/ui/card';
import { Pagination, Table, Td, Th, Tr } from '@/components/ui/table';
import { useCan } from '@/hooks/use-can';
import { date } from '@/lib/format';
import { create, show } from '@/routes/members';
import type { Chapter, District, Member, Option, Paginated } from '@/types';

type Props = {
    members: Paginated<Member>;
    filters: Record<string, string>;
    chapters: Chapter[];
    districts: Pick<District, 'id' | 'name'>[];
    statuses: Option[];
};

export default function MembersIndex({
    members,
    filters,
    chapters,
    districts,
    statuses,
}: Props) {
    const can = useCan();

    return (
        <>
            <Head title="Members" />
            <PageHeader
                title="Members"
                description="Search, filter, and manage the membership roster."
                actions={
                    can('members.manage') && (
                        <LinkButton href={create.url()}>
                            <PlusIcon className="size-4" /> New member
                        </LinkButton>
                    )
                }
            />
            <Card>
                <FilterBar
                    values={filters}
                    fields={[
                        { name: 'search', label: 'Search', type: 'text' },
                        ...(districts.length > 1
                            ? [
                                  {
                                      name: 'district_id',
                                      label: 'District',
                                      type: 'select' as const,
                                      options: districts.map((d) => ({
                                          value: d.id,
                                          label: d.name,
                                      })),
                                  },
                              ]
                            : []),
                        {
                            name: 'chapter_id',
                            label: 'Club',
                            type: 'select',
                            options: chapters.map((c) => ({
                                value: c.id,
                                label: c.name,
                            })),
                        },
                        {
                            name: 'status',
                            label: 'Status',
                            type: 'select',
                            options: statuses,
                        },
                        { name: 'batch', label: 'Batch', type: 'text' },
                    ]}
                />
                {members.data.length === 0 ? (
                    <EmptyState
                        title="No members found"
                        description="Try a different search or clear the filters."
                    />
                ) : (
                    <Table>
                        <thead>
                            <tr>
                                <Th>Member</Th>
                                <Th>Member No.</Th>
                                <Th>Club</Th>
                                <Th>Batch</Th>
                                <Th>Initiated</Th>
                                <Th>Status</Th>
                            </tr>
                        </thead>
                        <tbody>
                            {members.data.map((member) => (
                                <Tr key={member.id}>
                                    <Td>
                                        <Link
                                            href={show.url(member.id)}
                                            className="flex items-center gap-3"
                                        >
                                            <Avatar member={member} />
                                            <div className="min-w-0">
                                                <p className="truncate font-medium text-fg hover:text-brand-700 dark:hover:text-brand-300">
                                                    {member.last_name},{' '}
                                                    {member.first_name}
                                                </p>
                                                <p className="truncate text-xs text-fg-subtle">
                                                    {member.email ??
                                                        member.mobile ??
                                                        '—'}
                                                </p>
                                            </div>
                                        </Link>
                                    </Td>
                                    <Td className="font-mono text-xs">
                                        {member.member_no}
                                    </Td>
                                    <Td>{member.chapter?.name}</Td>
                                    <Td>{member.batch_name ?? '—'}</Td>
                                    <Td>{date(member.initiated_at)}</Td>
                                    <Td>
                                        <StatusBadge status={member.status} />
                                    </Td>
                                </Tr>
                            ))}
                        </tbody>
                    </Table>
                )}
                <Pagination page={members} />
            </Card>
        </>
    );
}
