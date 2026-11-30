import { useEffect, useState } from 'react';
import { StatusBadge } from '@/components/ui/badge';
import { Checkbox, InputError } from '@/components/ui/form';
import { duplicates as duplicatesRoute, show } from '@/routes/members';
import type { DuplicateMatch } from '@/types';

export type MemberIdentity = {
    first_name: string;
    last_name: string;
    birthdate: string;
    email: string;
    mobile: string;
};

type Props = {
    identity: MemberIdentity;
    error?: string;
};

async function findDuplicates(
    identity: MemberIdentity,
    signal: AbortSignal,
): Promise<DuplicateMatch[]> {
    const query = Object.fromEntries(
        Object.entries(identity).filter(([, value]) => value.trim() !== ''),
    );
    const response = await fetch(duplicatesRoute.url({ query }), {
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'same-origin',
        signal,
    });

    if (!response.ok) {
        return [];
    }

    return ((await response.json()) as { data: DuplicateMatch[] }).data;
}

/**
 * Warns while a new member is being entered when they may already be on record in any club, and asks the
 * officer to confirm before saving. The server enforces the same check.
 */
export function DuplicateMemberWarning({ identity, error }: Props) {
    const [matches, setMatches] = useState<DuplicateMatch[]>([]);
    const key = JSON.stringify(identity);

    useEffect(() => {
        if (Object.values(identity).every((value) => value.trim() === '')) {
            setMatches([]);

            return;
        }

        const controller = new AbortController();
        const timer = window.setTimeout(() => {
            findDuplicates(identity, controller.signal)
                .then(setMatches)
                .catch(() => undefined);
        }, 400);

        return () => {
            window.clearTimeout(timer);
            controller.abort();
        };
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [key]);

    if (matches.length === 0 && !error) {
        return null;
    }

    return (
        <div
            role="alert"
            className="rounded-xl border border-amber-300 bg-amber-50 p-5 dark:border-amber-800 dark:bg-amber-950/40"
        >
            <p className="font-semibold text-amber-900 dark:text-amber-200">
                This person may already be on record
            </p>
            <p className="mt-1 text-sm text-amber-800 dark:text-amber-300">
                Open a match to compare. If it is the same person, use their
                existing record instead (transfer them if they belong to another
                club).
            </p>
            {matches.length > 0 && (
                <ul className="mt-4 divide-y divide-amber-200 rounded-lg border border-amber-200 bg-surface dark:divide-amber-900 dark:border-amber-900">
                    {matches.map((match) => (
                        <li
                            key={match.id}
                            className="flex flex-wrap items-center justify-between gap-3 px-4 py-3 text-sm"
                        >
                            <div className="min-w-0">
                                <a
                                    href={show.url(match.id)}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="font-medium text-fg hover:text-brand-700 hover:underline dark:hover:text-brand-300"
                                >
                                    {match.full_name}
                                </a>
                                <p className="text-xs text-fg-subtle">
                                    <span className="font-mono">
                                        {match.member_no}
                                    </span>{' '}
                                    · {match.chapter ?? 'No club'}
                                    {match.archived && ' · Archived'}
                                </p>
                            </div>
                            <div className="flex flex-wrap items-center gap-2">
                                <span className="text-xs font-medium text-amber-800 dark:text-amber-300">
                                    {match.reasons.join(', ')}
                                </span>
                                <StatusBadge status={match.status} />
                            </div>
                        </li>
                    ))}
                </ul>
            )}
            <label className="mt-4 flex items-start gap-2 text-sm text-fg">
                <Checkbox
                    name="confirmed_not_duplicate"
                    value="1"
                    className="mt-0.5"
                />
                <span>
                    I checked these records. This is a different person.
                </span>
            </label>
            <InputError message={error} />
        </div>
    );
}
