import { Form, Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { PlusIcon } from '@/components/icons';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, EmptyState, PageHeader } from '@/components/ui/card';
import { Checkbox, Field, Input } from '@/components/ui/form';
import { Modal } from '@/components/ui/modal';
import { Table, Td, Th, Tr } from '@/components/ui/table';
import { useGeneratedCode } from '@/hooks/use-generated-code';
import { number } from '@/lib/format';
import { index as chapters } from '@/routes/chapters';
import { destroy, store, update } from '@/routes/districts';
import type { District } from '@/types';

export default function DistrictsIndex({
    districts,
}: {
    districts: District[];
}) {
    const [editing, setEditing] = useState<District | null | 'new'>(null);
    const current = editing === 'new' ? null : editing;

    return (
        <>
            <Head title="Districts" />
            <PageHeader
                title="Districts"
                description="Districts of the region. Each club belongs to a district."
                actions={
                    <Button onClick={() => setEditing('new')}>
                        <PlusIcon className="size-4" /> New district
                    </Button>
                }
            />
            <Card>
                {districts.length === 0 ? (
                    <EmptyState
                        title="No districts yet"
                        description="Create the districts of the region, then assign clubs to them."
                    />
                ) : (
                    <Table>
                        <thead>
                            <tr>
                                <Th>Name</Th>
                                <Th>Code</Th>
                                <Th>Governor</Th>
                                <Th className="text-right">Clubs</Th>
                                <Th>Status</Th>
                                <Th />
                            </tr>
                        </thead>
                        <tbody>
                            {districts.map((district) => (
                                <Tr key={district.id}>
                                    <Td className="font-medium">
                                        {district.name}
                                    </Td>
                                    <Td className="font-mono text-xs">
                                        {district.code}
                                    </Td>
                                    <Td>{district.governor_name ?? '—'}</Td>
                                    <Td className="text-right tabular-nums">
                                        <Link
                                            href={chapters.url({
                                                query: {
                                                    district_id: district.id,
                                                },
                                            })}
                                            className="text-brand-700 hover:underline"
                                        >
                                            {number(district.chapters_count)}
                                        </Link>
                                    </Td>
                                    <Td>
                                        {district.is_active ? (
                                            <Badge tone="green">Active</Badge>
                                        ) : (
                                            <Badge>Inactive</Badge>
                                        )}
                                    </Td>
                                    <Td className="text-right whitespace-nowrap">
                                        <Button
                                            size="sm"
                                            variant="ghost"
                                            onClick={() => setEditing(district)}
                                        >
                                            Edit
                                        </Button>
                                        {district.chapters_count === 0 && (
                                            <Button
                                                size="sm"
                                                variant="ghost"
                                                className="text-red-600"
                                                onClick={() =>
                                                    confirm(
                                                        `Delete ${district.name}?`,
                                                    ) &&
                                                    router.delete(
                                                        destroy.url(
                                                            district.id,
                                                        ),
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
                title={current ? 'Edit district' : 'New district'}
            >
                <Form
                    {...(current ? update.form(current.id) : store.form())}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setEditing(null)}
                    className="grid gap-4 sm:grid-cols-2"
                >
                    {({ errors, processing }) => (
                        <>
                            <NameAndCodeFields
                                key={current?.id ?? 'new'}
                                district={current}
                                errors={errors}
                            />
                            <Field
                                label="District Governor"
                                htmlFor="governor_name"
                                error={errors.governor_name}
                                hint="Signs the club membership forms"
                            >
                                <Input
                                    key={current?.id ?? 'new'}
                                    id="governor_name"
                                    name="governor_name"
                                    maxLength={150}
                                    defaultValue={current?.governor_name ?? ''}
                                />
                            </Field>
                            <label className="flex items-center gap-2 self-end pb-2 text-sm">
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

/** Name and code inputs; the code fills in from the name. */
function NameAndCodeFields({
    district,
    errors,
}: {
    district: District | null;
    errors: Record<string, string>;
}) {
    const { nameProps, codeProps, codeGenerated } = useGeneratedCode(
        district ? { name: district.name, code: district.code } : null,
    );

    return (
        <>
            <Field
                label="Name"
                htmlFor="name"
                error={errors.name}
                required
                className="sm:col-span-2"
            >
                <Input id="name" name="name" {...nameProps} required />
            </Field>
            <Field
                label="Code"
                htmlFor="code"
                error={errors.code}
                hint="Filled in from the name. Edit it if you prefer another code."
            >
                <input
                    type="hidden"
                    name="code_generated"
                    value={codeGenerated}
                />
                <Input id="code" name="code" {...codeProps} />
            </Field>
        </>
    );
}
