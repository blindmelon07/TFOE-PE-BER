import { router } from '@inertiajs/react';
import { useState } from 'react';
import type { FormEvent, ReactNode } from 'react';
import { MemberPicker } from '@/components/member-picker';
import { Button } from '@/components/ui/button';
import { Checkbox, Field, Input, Select } from '@/components/ui/form';
import type { ReportFilterField } from '@/types';

type FilterBarProps = {
    fields: ReportFilterField[];
    values: Record<string, unknown>;
    /** Path to reload with the filters as query string. Defaults to the current path. */
    url?: string;
    extra?: ReactNode;
};

/** Generic filter form; submits filters as query parameters and keeps component state. */
export function FilterBar({ fields, values, url, extra }: FilterBarProps) {
    const [state, setState] = useState<Record<string, string>>(() =>
        Object.fromEntries(
            fields.map((field) => [
                field.name,
                values[field.name] == null ? '' : String(values[field.name]),
            ]),
        ),
    );

    const apply = (next: Record<string, string>) => {
        const query = Object.fromEntries(
            Object.entries(next).filter(([, value]) => value !== ''),
        );

        router.get(url ?? window.location.pathname, query, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        apply(state);
    };

    const reset = () => {
        const cleared = Object.fromEntries(
            fields.map((field) => [field.name, '']),
        );
        setState(cleared);
        apply(cleared);
    };

    const set = (name: string, value: string) =>
        setState((current) => ({ ...current, [name]: value }));

    return (
        <form
            onSubmit={submit}
            className="flex flex-wrap items-end gap-3 border-b border-line p-4"
        >
            {fields.map((field) => (
                <Field
                    key={field.name}
                    label={field.label}
                    htmlFor={`filter-${field.name}`}
                    required={field.required}
                    className={
                        field.type === 'member'
                            ? 'w-full sm:w-80'
                            : field.type === 'text'
                              ? 'w-full sm:w-56'
                              : 'w-full sm:w-44'
                    }
                >
                    {field.type === 'select' && (
                        <Select
                            id={`filter-${field.name}`}
                            value={state[field.name]}
                            onChange={(event) =>
                                set(field.name, event.target.value)
                            }
                            options={field.options ?? []}
                            placeholder="All"
                        />
                    )}
                    {field.type === 'date' && (
                        <Input
                            id={`filter-${field.name}`}
                            type="date"
                            value={state[field.name]}
                            onChange={(event) =>
                                set(field.name, event.target.value)
                            }
                        />
                    )}
                    {field.type === 'text' && (
                        <Input
                            id={`filter-${field.name}`}
                            type="search"
                            value={state[field.name]}
                            placeholder="Type to search…"
                            onChange={(event) =>
                                set(field.name, event.target.value)
                            }
                        />
                    )}
                    {field.type === 'boolean' && (
                        <label className="flex h-10 items-center gap-2 text-sm text-fg-muted">
                            <Checkbox
                                id={`filter-${field.name}`}
                                checked={state[field.name] === '1'}
                                onChange={(event) =>
                                    set(
                                        field.name,
                                        event.target.checked ? '1' : '',
                                    )
                                }
                            />
                            Yes
                        </label>
                    )}
                    {field.type === 'member' && (
                        <MemberPicker
                            id={`filter-${field.name}`}
                            value={
                                state[field.name]
                                    ? Number(state[field.name])
                                    : null
                            }
                            onChange={(member) =>
                                set(field.name, member ? String(member.id) : '')
                            }
                        />
                    )}
                </Field>
            ))}
            <div className="flex gap-2">
                <Button type="submit">Apply</Button>
                <Button type="button" variant="ghost" onClick={reset}>
                    Reset
                </Button>
            </div>
            {extra && <div className="ml-auto flex gap-2">{extra}</div>}
        </form>
    );
}
