import { Form, Head, router } from '@inertiajs/react';
import { useState } from 'react';
import { FilterBar } from '@/components/filter-bar';
import { PlusIcon } from '@/components/icons';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, PageHeader } from '@/components/ui/card';
import { Checkbox, Field, Input, Select } from '@/components/ui/form';
import { Modal } from '@/components/ui/modal';
import { Pagination, Table, Td, Th, Tr } from '@/components/ui/table';
import { datetime } from '@/lib/format';
import { resetLink, store, update } from '@/routes/users';
import type { Paginated } from '@/types';

type UserRow = {
    id: number;
    name: string;
    email: string;
    is_active: boolean;
    last_login_at: string | null;
    role: string | null;
    member_no: string | null;
};

type Props = {
    users: Paginated<UserRow>;
    filters: Record<string, string>;
    roles: string[];
};

export default function Users({ users, filters, roles }: Props) {
    const [editing, setEditing] = useState<UserRow | 'new' | null>(null);
    const current = editing === 'new' ? null : editing;
    const roleOptions = roles.map((role) => ({ value: role, label: role }));

    return (
        <>
            <Head title="Users & Roles" />
            <PageHeader
                title="Users & roles"
                description="Officer accounts and their access level. Member accounts are created from the member profile."
                actions={
                    <Button onClick={() => setEditing('new')}>
                        <PlusIcon className="size-4" /> New user
                    </Button>
                }
            />
            <Card>
                <FilterBar
                    values={filters}
                    fields={[
                        { name: 'search', label: 'Search', type: 'text' },
                        {
                            name: 'role',
                            label: 'Role',
                            type: 'select',
                            options: roleOptions,
                        },
                    ]}
                />
                <Table>
                    <thead>
                        <tr>
                            <Th>Name</Th>
                            <Th>Role</Th>
                            <Th>Status</Th>
                            <Th>Last sign-in</Th>
                            <Th />
                        </tr>
                    </thead>
                    <tbody>
                        {users.data.map((user) => (
                            <Tr key={user.id}>
                                <Td>
                                    <p className="font-medium">{user.name}</p>
                                    <p className="text-xs text-fg-subtle">
                                        {user.email}
                                        {user.member_no &&
                                            ` · ${user.member_no}`}
                                    </p>
                                </Td>
                                <Td>
                                    <Badge
                                        tone={
                                            user.role === 'Admin'
                                                ? 'brand'
                                                : user.role === 'Member'
                                                  ? 'gray'
                                                  : 'blue'
                                        }
                                    >
                                        {user.role ?? 'None'}
                                    </Badge>
                                </Td>
                                <Td>
                                    {user.is_active ? (
                                        <Badge tone="green">Active</Badge>
                                    ) : (
                                        <Badge tone="red">Deactivated</Badge>
                                    )}
                                </Td>
                                <Td>{datetime(user.last_login_at)}</Td>
                                <Td className="text-right whitespace-nowrap">
                                    <Button
                                        size="sm"
                                        variant="ghost"
                                        onClick={() => setEditing(user)}
                                    >
                                        Edit
                                    </Button>
                                    <Button
                                        size="sm"
                                        variant="ghost"
                                        onClick={() =>
                                            router.post(
                                                resetLink.url(user.id),
                                                {},
                                                { preserveScroll: true },
                                            )
                                        }
                                    >
                                        Send reset link
                                    </Button>
                                </Td>
                            </Tr>
                        ))}
                    </tbody>
                </Table>
                <Pagination page={users} />
            </Card>

            <Modal
                open={editing !== null}
                onClose={() => setEditing(null)}
                title={current ? 'Edit user' : 'New user'}
                description={
                    current
                        ? undefined
                        : 'A set-password link will be emailed to the user.'
                }
            >
                <Form
                    {...(current ? update.form(current.id) : store.form())}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setEditing(null)}
                    className="flex flex-col gap-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <Field
                                label="Name"
                                htmlFor="name"
                                error={errors.name}
                                required
                            >
                                <Input
                                    id="name"
                                    name="name"
                                    defaultValue={current?.name}
                                    required
                                />
                            </Field>
                            <Field
                                label="Email"
                                htmlFor="email"
                                error={errors.email}
                                required
                            >
                                <Input
                                    id="email"
                                    name="email"
                                    type="email"
                                    defaultValue={current?.email}
                                    required
                                />
                            </Field>
                            <Field
                                label="Role"
                                htmlFor="role"
                                error={errors.role}
                                required
                            >
                                <Select
                                    id="role"
                                    name="role"
                                    options={roleOptions}
                                    defaultValue={current?.role ?? 'Secretary'}
                                />
                            </Field>
                            <label className="flex items-center gap-2 text-sm">
                                <Checkbox
                                    name="is_active"
                                    value="1"
                                    defaultChecked={current?.is_active ?? true}
                                />
                                Account active
                            </label>
                            <div className="flex justify-end gap-2">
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
