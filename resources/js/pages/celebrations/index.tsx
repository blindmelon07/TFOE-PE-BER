import { Head, Link, router } from '@inertiajs/react';
import { Avatar } from '@/components/avatar';
import { FilterBar } from '@/components/filter-bar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, EmptyState, PageHeader } from '@/components/ui/card';
import { celebrationLabel } from '@/lib/celebrations';
import { cn } from '@/lib/utils';
import { index } from '@/routes/celebrations';
import { show as showMember } from '@/routes/members';
import type { Celebration } from '@/types';

type Props = {
    celebrations: Celebration[];
    month: string;
    monthLabel: string;
    filters: Record<string, string>;
    today: string;
    chapters: { id: number; name: string }[];
    districts: { id: number; name: string }[];
};

function shiftMonth(month: string, by: number): string {
    const [year, monthNumber] = month.split('-').map(Number);
    const shifted = new Date(year, monthNumber - 1 + by, 1);

    return `${shifted.getFullYear()}-${String(shifted.getMonth() + 1).padStart(2, '0')}`;
}

function dayLabel(value: string): string {
    return new Date(`${value}T00:00:00`).toLocaleDateString('en-PH', {
        weekday: 'short',
        month: 'short',
        day: 'numeric',
    });
}

export default function CelebrationsIndex({
    celebrations,
    month,
    monthLabel,
    filters,
    today,
    chapters,
    districts,
}: Props) {
    const goTo = (target: string) =>
        router.get(
            index.url({ query: { ...filters, month: target } }),
            {},
            { preserveScroll: true },
        );

    const byDate = celebrations.reduce<Record<string, Celebration[]>>(
        (groups, celebration) => {
            (groups[celebration.date] ??= []).push(celebration);

            return groups;
        },
        {},
    );

    return (
        <>
            <Head title="Birthdays & anniversaries" />
            <PageHeader
                title="Birthdays & anniversaries"
                description="Members' birthdays and induction anniversaries, so officers can send greetings."
                actions={
                    <div className="flex items-center gap-2">
                        <Button
                            variant="outline"
                            size="sm"
                            onClick={() => goTo(shiftMonth(month, -1))}
                            aria-label="Previous month"
                        >
                            ←
                        </Button>
                        <span className="min-w-32 text-center text-sm font-semibold">
                            {monthLabel}
                        </span>
                        <Button
                            variant="outline"
                            size="sm"
                            onClick={() => goTo(shiftMonth(month, 1))}
                            aria-label="Next month"
                        >
                            →
                        </Button>
                    </div>
                }
            />
            <Card>
                <FilterBar
                    key={month}
                    url={index.url({ query: { month } })}
                    values={filters}
                    fields={[
                        {
                            name: 'type',
                            label: 'Occasion',
                            type: 'select',
                            options: [
                                { value: 'birthday', label: 'Birthdays' },
                                {
                                    value: 'anniversary',
                                    label: 'Induction anniversaries',
                                },
                            ],
                        },
                        ...(districts.length > 1
                            ? [
                                  {
                                      name: 'district_id',
                                      label: 'District',
                                      type: 'select' as const,
                                      options: districts.map((district) => ({
                                          value: district.id,
                                          label: district.name,
                                      })),
                                  },
                              ]
                            : []),
                        ...(chapters.length > 1
                            ? [
                                  {
                                      name: 'chapter_id',
                                      label: 'Club',
                                      type: 'select' as const,
                                      options: chapters.map((club) => ({
                                          value: club.id,
                                          label: club.name,
                                      })),
                                  },
                              ]
                            : []),
                    ]}
                />
                {celebrations.length === 0 ? (
                    <EmptyState
                        title={`Nothing in ${monthLabel}`}
                        description="Members need a birthdate or induction date on their profile to appear here."
                    />
                ) : (
                    <ol className="divide-y divide-line">
                        {Object.entries(byDate).map(([day, entries]) => (
                            <li
                                key={day}
                                className={cn(
                                    'flex flex-col gap-3 px-5 py-4 sm:flex-row sm:gap-6',
                                    day === today &&
                                        'bg-brand-50 dark:bg-brand-950/40',
                                )}
                            >
                                <div className="w-28 shrink-0 text-sm font-semibold">
                                    {dayLabel(day)}
                                    {day === today && (
                                        <Badge tone="brand" className="ml-2">
                                            Today
                                        </Badge>
                                    )}
                                </div>
                                <ul className="flex flex-1 flex-col gap-3">
                                    {entries.map((celebration) => (
                                        <li
                                            key={`${celebration.type}-${celebration.member.id}`}
                                            className="flex flex-wrap items-center justify-between gap-3"
                                        >
                                            <Link
                                                href={showMember.url(
                                                    celebration.member.id,
                                                )}
                                                className="flex min-w-0 items-center gap-3"
                                            >
                                                <Avatar
                                                    member={celebration.member}
                                                />
                                                <div className="min-w-0">
                                                    <p className="truncate font-medium text-fg hover:text-brand-700 dark:hover:text-brand-300">
                                                        {
                                                            celebration.member
                                                                .full_name
                                                        }
                                                    </p>
                                                    <p className="truncate text-xs text-fg-subtle">
                                                        {celebration.chapter}
                                                        {celebration.member
                                                            .mobile &&
                                                            ` · ${celebration.member.mobile}`}
                                                    </p>
                                                </div>
                                            </Link>
                                            <Badge
                                                tone={
                                                    celebration.type ===
                                                    'birthday'
                                                        ? 'amber'
                                                        : 'blue'
                                                }
                                            >
                                                {celebrationLabel(celebration)}
                                            </Badge>
                                        </li>
                                    ))}
                                </ul>
                            </li>
                        ))}
                    </ol>
                )}
            </Card>
        </>
    );
}
