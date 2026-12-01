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
import type { Chapter, District, Option, Paginated } from '@/types';

type UserRow = {
    id: number;
    name: string;
    username: string | null;
    email: string | null;
    is_active: boolean;
    last_login_at: string | null;
    role: string | null;
    member_no: string | null;
    level: string | null;
    district_id: number | null;
    chapter_id: number | null;
    jurisdiction: string | null;
};

const OFFICER_ROLES = ['President', 'Secretary', 'Treasurer'];

type Props = {
    users: Paginated<UserRow>;
    filters: Record<string, string>;
    roles: string[];
    levels: Option[];
    districts: Pick<District, 'id' | 'name'>[];
    chapters: Pick<Chapter, 'id' | 'name' | 'district_id'>[];
};

export default function Users({
    users,
    filters,
    roles,
    levels,
    districts,
    chapters,
}: Props) {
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
                        {
                            name: 'level',
                            label: 'Level',
                            type: 'select',
                            options: levels,
                        },
                    ]}
                />
                <Table>
                    <thead>
                        <tr>
                            <Th>Name</Th>
                            <Th>Role</Th>
                            <Th>Assignment</Th>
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
                                        {user.email ?? user.username}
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
                                <Td className="text-sm text-fg-muted">
                                    {user.role === 'Admin'
                                        ? 'Whole system'
                                        : (user.jurisdiction ??
                                          (OFFICER_ROLES.includes(
                                              user.role ?? '',
                                          ) ? (
                                              <Badge tone="red">
                                                  Not assigned
                                              </Badge>
                                          ) : (
                                              '—'
                                          )))}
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
                                required={!current?.username}
                            >
                                <Input
                                    id="email"
                                    name="email"
                                    type="email"
                                    defaultValue={current?.email ?? ''}
                                    required={!current?.username}
                                    placeholder={
                                        current?.username
                                            ? `Optional · signs in as ${current.username}`
                                            : undefined
                                    }
                                />
                            </Field>
                            <AssignmentFields
                                key={current?.id ?? 'new'}
                                user={current}
                                errors={errors}
                                roleOptions={roleOptions}
                                levels={levels}
                                districts={districts}
                                chapters={chapters}
                            />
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

/**
 * Role, level, and district/club pickers. Officers (President, Secretary, Treasurer) serve at a
 * regional, district, or club level; admins and members have no assignment.
 */
function AssignmentFields({
    user,
    errors,
    roleOptions,
    levels,
    districts,
    chapters,
}: {
    user: UserRow | null;
    errors: Record<string, string>;
    roleOptions: Option[];
    levels: Option[];
    districts: Props['districts'];
    chapters: Props['chapters'];
}) {
    const [role, setRole] = useState(user?.role ?? 'Secretary');
    const [level, setLevel] = useState(user?.level ?? '');
    const [districtFilter, setDistrictFilter] = useState<string>(
        String(
            chapters.find((c) => c.id === user?.chapter_id)?.district_id ?? '',
        ),
    );
    const isOfficer = OFFICER_ROLES.includes(role);
    const clubOptions = chapters
        .filter(
            (c) =>
                districtFilter === '' ||
                String(c.district_id) === districtFilter,
        )
        .map((c) => ({ value: c.id, label: c.name }));

    return (
        <>
            <Field label="Role" htmlFor="role" error={errors.role} required>
                <Select
                    id="role"
                    name="role"
                    options={roleOptions}
                    value={role}
                    onChange={(event) => setRole(event.target.value)}
                />
            </Field>
            {isOfficer && (
                <>
                    <Field
                        label="Serves at"
                        htmlFor="level"
                        error={errors.level}
                        hint="Regional and district officers can view records and reports of the clubs below them. Only club officers record payments and edit members."
                        required
                    >
                        <Select
                            id="level"
                            name="level"
                            placeholder="Select level"
                            options={levels}
                            value={level}
                            onChange={(event) => setLevel(event.target.value)}
                            required
                        />
                    </Field>
                    {level === 'district' && (
                        <Field
                            label="District"
                            htmlFor="district_id"
                            error={errors.district_id}
                            required
                        >
                            <Select
                                id="district_id"
                                name="district_id"
                                placeholder="Select district"
                                options={districts.map((d) => ({
                                    value: d.id,
                                    label: d.name,
                                }))}
                                defaultValue={user?.district_id ?? ''}
                                required
                            />
                        </Field>
                    )}
                    {level === 'club' && (
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field label="District" htmlFor="club_district">
                                <Select
                                    id="club_district"
                                    placeholder="All districts"
                                    options={districts.map((d) => ({
                                        value: d.id,
                                        label: d.name,
                                    }))}
                                    value={districtFilter}
                                    onChange={(event) =>
                                        setDistrictFilter(event.target.value)
                                    }
                                />
                            </Field>
                            <Field
                                label="Club"
                                htmlFor="chapter_id"
                                error={errors.chapter_id}
                                required
                            >
                                <Select
                                    id="chapter_id"
                                    name="chapter_id"
                                    placeholder="Select club"
                                    options={clubOptions}
                                    defaultValue={user?.chapter_id ?? ''}
                                    required
                                />
                            </Field>
                        </div>
                    )}
                </>
            )}
        </>
    );
}
