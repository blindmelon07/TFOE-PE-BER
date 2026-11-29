import { useEffect, useRef, useState } from 'react';
import { StatusBadge } from '@/components/ui/badge';
import { Input } from '@/components/ui/form';
import { money } from '@/lib/format';
import { cn } from '@/lib/utils';
import { search as memberSearch } from '@/routes/members';
import type { MemberLookup } from '@/types';

type MemberPickerProps = {
    id?: string;
    value: number | null;
    onChange: (member: MemberLookup | null) => void;
    invalid?: boolean;
};

async function lookup(query: Record<string, string>): Promise<MemberLookup[]> {
    const response = await fetch(memberSearch.url({ query }), {
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'same-origin',
    });

    if (!response.ok) {
        return [];
    }

    return ((await response.json()) as { data: MemberLookup[] }).data;
}

/** Type-ahead member search backed by the members.search endpoint. */
export function MemberPicker({
    id,
    value,
    onChange,
    invalid,
}: MemberPickerProps) {
    const [term, setTerm] = useState('');
    const [results, setResults] = useState<MemberLookup[]>([]);
    const [selected, setSelected] = useState<MemberLookup | null>(null);
    const [open, setOpen] = useState(false);
    const [loading, setLoading] = useState(false);
    const container = useRef<HTMLDivElement>(null);

    useEffect(() => {
        if (value && selected?.id !== value) {
            void lookup({ id: String(value) }).then((members) =>
                setSelected(members[0] ?? null),
            );
        }

        if (!value) {
            setSelected(null);
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [value]);

    useEffect(() => {
        if (!open) {
            return;
        }

        setLoading(true);
        const timer = window.setTimeout(() => {
            void lookup({ q: term }).then((members) => {
                setResults(members);
                setLoading(false);
            });
        }, 250);

        return () => window.clearTimeout(timer);
    }, [term, open]);

    useEffect(() => {
        const close = (event: MouseEvent) => {
            if (!container.current?.contains(event.target as Node)) {
                setOpen(false);
            }
        };

        document.addEventListener('mousedown', close);

        return () => document.removeEventListener('mousedown', close);
    }, []);

    const choose = (member: MemberLookup | null) => {
        setSelected(member);
        setOpen(false);
        setTerm('');
        onChange(member);
    };

    if (selected && !open) {
        return (
            <div className="flex h-10 items-center justify-between gap-2 rounded-lg border border-line bg-surface px-3 text-sm">
                <span className="min-w-0 truncate">
                    <span className="font-medium">{selected.full_name}</span>{' '}
                    <span className="text-fg-subtle">
                        · {selected.member_no}
                    </span>
                </span>
                <button
                    type="button"
                    className="text-xs font-medium text-brand-700 hover:underline dark:text-brand-300"
                    onClick={() => choose(null)}
                >
                    Change
                </button>
            </div>
        );
    }

    return (
        <div ref={container} className="relative">
            <Input
                id={id}
                type="search"
                autoComplete="off"
                placeholder="Search name or member no…"
                value={term}
                aria-invalid={invalid || undefined}
                onFocus={() => setOpen(true)}
                onChange={(event) => {
                    setTerm(event.target.value);
                    setOpen(true);
                }}
            />
            {open && (
                <ul className="absolute z-20 mt-1 max-h-72 w-full overflow-auto rounded-lg border border-line bg-surface py-1 shadow-lg">
                    {loading && (
                        <li className="px-3 py-2 text-sm text-fg-subtle">
                            Searching…
                        </li>
                    )}
                    {!loading && results.length === 0 && (
                        <li className="px-3 py-2 text-sm text-fg-subtle">
                            No members found.
                        </li>
                    )}
                    {!loading &&
                        results.map((member) => (
                            <li key={member.id}>
                                <button
                                    type="button"
                                    onClick={() => choose(member)}
                                    className={cn(
                                        'flex w-full items-center justify-between gap-3 px-3 py-2 text-left text-sm hover:bg-surface-muted',
                                    )}
                                >
                                    <span className="min-w-0">
                                        <span className="block truncate font-medium">
                                            {member.full_name}
                                        </span>
                                        <span className="block text-xs text-fg-subtle">
                                            {member.member_no} ·{' '}
                                            {member.chapter}
                                        </span>
                                    </span>
                                    <span className="flex shrink-0 flex-col items-end gap-1">
                                        <StatusBadge status={member.status} />
                                        {member.balance > 0 && (
                                            <span className="text-xs text-amber-700 dark:text-amber-300">
                                                {money(member.balance)} due
                                            </span>
                                        )}
                                    </span>
                                </button>
                            </li>
                        ))}
                </ul>
            )}
        </div>
    );
}
