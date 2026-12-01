import { Head, Link } from '@inertiajs/react';
import { FilterBar } from '@/components/filter-bar';
import { PlusIcon } from '@/components/icons';
import { Badge } from '@/components/ui/badge';
import { LinkButton } from '@/components/ui/button';
import { Card, EmptyState, PageHeader } from '@/components/ui/card';
import { Pagination, Table, Td, Th, Tr } from '@/components/ui/table';
import { date } from '@/lib/format';
import { create, index, show } from '@/routes/letters';
import type { Option, Paginated } from '@/types';

type LetterRow = {
    id: number;
    type: string;
    host: string;
    letter_date: string;
    event_date: string | null;
    venue: string | null;
    applicants_count: number;
    completed_on: string | null;
};

type Props = {
    letters: Paginated<LetterRow>;
    filters: Record<string, string>;
    types: Option[];
    canCreate: boolean;
};

export default function LettersIndex({
    letters,
    filters,
    types,
    canCreate,
}: Props) {
    return (
        <>
            <Head title="Letters of Intent" />
            <PageHeader
                title="Letters of Intent"
                description="TFOE(PE) Form 2 letters to the National President for each stage of the applicants' (5) I's."
                actions={
                    canCreate && (
                        <LinkButton href={create.url()}>
                            <PlusIcon className="size-4" /> New letter
                        </LinkButton>
                    )
                }
            />

            <Card>
                <FilterBar
                    url={index.url()}
                    values={filters}
                    fields={[
                        {
                            name: 'type',
                            label: 'Letter',
                            type: 'select',
                            options: types,
                        },
                    ]}
                />
                {letters.data.length === 0 ? (
                    <EmptyState
                        title="No letters yet"
                        description={
                            canCreate
                                ? 'Prepare a letter for your applicants’ next step of the (5) I’s.'
                                : 'Letters your clubs and district prepare will appear here.'
                        }
                    />
                ) : (
                    <Table>
                        <thead>
                            <tr>
                                <Th>Date</Th>
                                <Th>Letter</Th>
                                <Th>Prepared by</Th>
                                <Th className="text-right">Applicants</Th>
                                <Th>Status</Th>
                            </tr>
                        </thead>
                        <tbody>
                            {letters.data.map((letter) => (
                                <Tr key={letter.id}>
                                    <Td className="whitespace-nowrap">
                                        {date(letter.letter_date)}
                                    </Td>
                                    <Td>
                                        <Link
                                            href={show.url(letter.id)}
                                            className="font-medium text-fg hover:text-brand-700 dark:hover:text-brand-300"
                                        >
                                            {letter.type}
                                        </Link>
                                        {(letter.event_date ||
                                            letter.venue) && (
                                            <p className="text-xs text-fg-subtle">
                                                {letter.event_date &&
                                                    date(letter.event_date)}
                                                {letter.event_date &&
                                                    letter.venue &&
                                                    ' · '}
                                                {letter.venue}
                                            </p>
                                        )}
                                    </Td>
                                    <Td>{letter.host}</Td>
                                    <Td className="text-right tabular-nums">
                                        {letter.applicants_count}
                                    </Td>
                                    <Td>
                                        {letter.completed_on ? (
                                            <Badge tone="green">
                                                Done {date(letter.completed_on)}
                                            </Badge>
                                        ) : (
                                            <Badge tone="amber">Pending</Badge>
                                        )}
                                    </Td>
                                </Tr>
                            ))}
                        </tbody>
                    </Table>
                )}
                <Pagination page={letters} />
            </Card>
        </>
    );
}
