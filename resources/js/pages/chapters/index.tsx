import { Form, Head, router } from '@inertiajs/react';
import { useState } from 'react';
import { FilterBar } from '@/components/filter-bar';
import { PlusIcon } from '@/components/icons';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, EmptyState, PageHeader } from '@/components/ui/card';
import { Checkbox, Field, Input, Select } from '@/components/ui/form';
import { Modal } from '@/components/ui/modal';
import { Table, Td, Th, Tr } from '@/components/ui/table';
import { number } from '@/lib/format';
import { destroy, store, update } from '@/routes/chapters';
import type { Chapter, District } from '@/types';

type Props = {
    chapters: Chapter[];
    districts: Pick<District, 'id' | 'name' | 'is_active'>[];
    filters: Record<string, string>;
};

export default function ChaptersIndex({ chapters, districts, filters }: Props) {
    const [editing, setEditing] = useState<Chapter | null | 'new'>(null);
    const current = editing === 'new' ? null : editing;

    return (
        <>
            <Head title="Clubs" />
            <PageHeader
                title="Clubs"
                description="Local clubs members belong to, grouped by district."
                actions={
                    <Button onClick={() => setEditing('new')}>
                        <PlusIcon className="size-4" /> New club
                    </Button>
                }
            />
            <Card>
                <FilterBar
                    values={filters}
                    fields={[
                        {
                            name: 'district_id',
                            label: 'District',
                            type: 'select',
                            options: districts.map((d) => ({
                                value: d.id,
                                label: d.name,
                            })),
                        },
                    ]}
                />
                {chapters.length === 0 ? (
                    <EmptyState
                        title="No clubs found"
                        description="Create a club, or clear the district filter."
                    />
                ) : (
                    <Table>
                        <thead>
                            <tr>
                                <Th>Name</Th>
                                <Th>District</Th>
                                <Th>Code</Th>
                                <Th>Location</Th>
                                <Th className="text-right">Members</Th>
                                <Th>Status</Th>
                                <Th />
                            </tr>
                        </thead>
                        <tbody>
                            {chapters.map((chapter) => (
                                <Tr key={chapter.id}>
                                    <Td className="font-medium">
                                        {chapter.name}
                                    </Td>
                                    <Td>{chapter.district?.name ?? '—'}</Td>
                                    <Td className="font-mono text-xs">
                                        {chapter.code}
                                    </Td>
                                    <Td>{chapter.location ?? '—'}</Td>
                                    <Td className="text-right tabular-nums">
                                        {number(chapter.members_count)}
                                    </Td>
                                    <Td>
                                        {chapter.is_active ? (
                                            <Badge tone="green">Active</Badge>
                                        ) : (
                                            <Badge>Inactive</Badge>
                                        )}
                                    </Td>
                                    <Td className="text-right whitespace-nowrap">
                                        <Button
                                            size="sm"
                                            variant="ghost"
                                            onClick={() => setEditing(chapter)}
                                        >
                                            Edit
                                        </Button>
                                        {chapter.members_count === 0 && (
                                            <Button
                                                size="sm"
                                                variant="ghost"
                                                className="text-red-600"
                                                onClick={() =>
                                                    confirm(
                                                        `Delete ${chapter.name}?`,
                                                    ) &&
                                                    router.delete(
                                                        destroy.url(chapter.id),
                                                    )
                                                }
                                            >
                                                Delete
                                            </Button>
                                        )}
                                    </Td>
                                </Tr>
                            ))}
                        </tbody>
                    </Table>
                )}
            </Card>

            <Modal
                open={editing !== null}
                onClose={() => setEditing(null)}
                title={current ? 'Edit club' : 'New club'}
            >
                <Form
                    {...(current ? update.form(current.id) : store.form())}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setEditing(null)}
                    className="grid gap-4 sm:grid-cols-2"
                >
                    {({ errors, processing }) => (
                        <>
                            <Field
                                label="Name"
                                htmlFor="name"
                                error={errors.name}
                                required
                                className="sm:col-span-2"
                            >
                                <Input
                                    id="name"
                                    name="name"
                                    defaultValue={current?.name}
                                    required
                                />
                            </Field>
                            <Field
                                label="District"
                                htmlFor="district_id"
                                error={errors.district_id}
                                required
                                className="sm:col-span-2"
                            >
                                <Select
                                    id="district_id"
                                    name="district_id"
                                    placeholder="Select district"
                                    options={districts
                                        .filter(
                                            (d) =>
                                                d.is_active ||
                                                d.id === current?.district_id,
                                        )
                                        .map((d) => ({
                                            value: d.id,
                                            label: d.name,
                                        }))}
                                    defaultValue={current?.district_id ?? ''}
                                    required
                                />
                            </Field>
                            <Field
                                label="Code"
                                htmlFor="code"
                                error={errors.code}
                                required
                            >
                                <Input
                                    id="code"
                                    name="code"
                                    defaultValue={current?.code}
                                    required
                                />
                            </Field>
                            <Field
                                label="Location"
                                htmlFor="location"
                                error={errors.location}
                            >
                                <Input
                                    id="location"
                                    name="location"
                                    defaultValue={current?.location ?? ''}
                                />
                            </Field>
                            <label className="flex items-center gap-2 text-sm">
                                <Checkbox
                                    name="is_active"
                                    value="1"
                                    defaultChecked={current?.is_active ?? true}
                                />
                                Active
                            </label>
                            <div className="flex justify-end gap-2 sm:col-span-2">
                                <Button
                                    variant="ghost"
                                    onClick={() => setEditing(null)}
                                >
                                    Cancel
                                </Button>
                                <Button type="submit" loading={processing}>
                                    Save
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </Modal>
        </>
    );
}
