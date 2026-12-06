import { Form, Head, Link, router } from '@inertiajs/react';
import { KeyRound, Pencil, Plus, Power } from 'lucide-react';
import { DataTable, EmptyRow, Td, Th } from '@/components/data-table';
import { NativeSelect } from '@/components/native-select';
import { PageHeader } from '@/components/page-header';
import { Pagination } from '@/components/pagination';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import users from '@/routes/admin/users';
import type { Paginated, ValueOption } from '@/types';

type UserRow = {
    id: number;
    name: string;
    username: string;
    email: string | null;
    mobile_number: string | null;
    role: string;
    role_label: string;
    is_active: boolean;
    must_change_password: boolean;
};

type Props = {
    users: Paginated<UserRow>;
    filters: { search?: string; role?: string };
    roles: ValueOption[];
};

export default function UsersIndex({
    users: paginator,
    filters,
    roles,
}: Props) {
    function resendCredentials(user: UserRow) {
        if (
            confirm(
                `Generate a new temporary password for ${user.name} and send it by SMS to ${user.mobile_number}? Their current password will stop working.`,
            )
        ) {
            router.post(
                users.resendCredentials(user.id).url,
                {},
                { preserveScroll: true },
            );
        }
    }

    function toggleActive(user: UserRow) {
        const action = user.is_active ? 'Deactivate' : 'Activate';

        if (confirm(`${action} the account of ${user.name}?`)) {
            router.patch(
                users.toggleActive(user.id).url,
                {},
                { preserveScroll: true },
            );
        }
    }

    return (
        <>
            <Head title="User Management" />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <PageHeader
                    title="User Management"
                    description="Create school personnel accounts. Temporary login credentials are sent to the registered mobile number by SMS."
                    actions={
                        <Button asChild>
                            <Link href={users.create()}>
                                <Plus /> New account
                            </Link>
                        </Button>
                    }
                />

                <Form
                    {...users.index.form()}
                    options={{ preserveState: true }}
                    className="flex flex-wrap gap-2"
                >
                    <Input
                        name="search"
                        defaultValue={filters.search ?? ''}
                        placeholder="Search name or username"
                        className="max-w-xs"
                    />
                    <NativeSelect
                        name="role"
                        defaultValue={filters.role ?? ''}
                        className="max-w-48"
                    >
                        <option value="">All roles</option>
                        {roles.map((role) => (
                            <option key={role.value} value={role.value}>
                                {role.label}
                            </option>
                        ))}
                    </NativeSelect>
                    <Button type="submit" variant="secondary">
                        Filter
                    </Button>
                </Form>

                <DataTable>
                    <thead>
                        <tr>
                            <Th>Name</Th>
                            <Th>Username</Th>
                            <Th>Role</Th>
                            <Th>Mobile</Th>
                            <Th>Status</Th>
                            <Th className="text-right">Actions</Th>
                        </tr>
                    </thead>
                    <tbody>
                        {paginator.data.length === 0 && (
                            <EmptyRow colSpan={6}>No accounts found.</EmptyRow>
                        )}
                        {paginator.data.map((user) => (
                            <tr key={user.id}>
                                <Td className="font-medium">{user.name}</Td>
                                <Td className="font-mono text-xs">
                                    {user.username}
                                </Td>
                                <Td>{user.role_label}</Td>
                                <Td>{user.mobile_number}</Td>
                                <Td>
                                    <div className="flex flex-wrap gap-1">
                                        <Badge
                                            variant={
                                                user.is_active
                                                    ? 'secondary'
                                                    : 'destructive'
                                            }
                                        >
                                            {user.is_active
                                                ? 'Active'
                                                : 'Inactive'}
                                        </Badge>
                                        {user.must_change_password && (
                                            <Badge variant="outline">
                                                Awaiting first login
                                            </Badge>
                                        )}
                                    </div>
                                </Td>
                                <Td>
                                    <div className="flex justify-end gap-1">
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            asChild
                                            title="Edit"
                                        >
                                            <Link href={users.edit(user.id)}>
                                                <Pencil />
                                            </Link>
                                        </Button>
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            title="Send new temporary credentials"
                                            onClick={() =>
                                                resendCredentials(user)
                                            }
                                        >
                                            <KeyRound />
                                        </Button>
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            title={
                                                user.is_active
                                                    ? 'Deactivate'
                                                    : 'Activate'
                                            }
                                            onClick={() => toggleActive(user)}
                                        >
                                            <Power />
                                        </Button>
                                    </div>
                                </Td>
                            </tr>
                        ))}
                    </tbody>
                </DataTable>

                <Pagination paginator={paginator} />
            </div>
        </>
    );
}

UsersIndex.layout = {
    breadcrumbs: [{ title: 'User Management', href: users.index() }],
};
