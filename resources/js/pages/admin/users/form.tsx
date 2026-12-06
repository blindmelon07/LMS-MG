import { Form, Head, Link } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { NativeSelect } from '@/components/native-select';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import users from '@/routes/admin/users';
import type { ValueOption } from '@/types';

type EditableUser = {
    id: number;
    name: string;
    username: string;
    email: string | null;
    mobile_number: string | null;
    role: string;
    is_active: boolean;
};

type Props = {
    user: EditableUser | null;
    roles: ValueOption[];
};

export default function UserForm({ user, roles }: Props) {
    const isEditing = user !== null;
    const form = isEditing ? users.update.form(user.id) : users.store.form();

    return (
        <>
            <Head title={isEditing ? `Edit ${user.name}` : 'New account'} />
            <div className="flex max-w-2xl flex-1 flex-col gap-6 p-4">
                <PageHeader
                    title={isEditing ? `Edit ${user.name}` : 'Create account'}
                    description={
                        isEditing
                            ? `Username: ${user.username}`
                            : 'A username and temporary password will be generated and sent by SMS to the registered mobile number. The user must change the password on first login.'
                    }
                />

                <Card>
                    <CardContent>
                        <Form {...form} className="grid gap-6">
                            {({ processing, errors }) => (
                                <>
                                    <div className="grid gap-2">
                                        <Label htmlFor="name">Full name</Label>
                                        <Input
                                            id="name"
                                            name="name"
                                            defaultValue={user?.name}
                                            required
                                            placeholder="e.g. Juan S. Dela Cruz"
                                        />
                                        <InputError message={errors.name} />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="role">Role</Label>
                                        <NativeSelect
                                            id="role"
                                            name="role"
                                            defaultValue={
                                                user?.role ?? 'teacher'
                                            }
                                            required
                                        >
                                            {roles.map((role) => (
                                                <option
                                                    key={role.value}
                                                    value={role.value}
                                                >
                                                    {role.label}
                                                </option>
                                            ))}
                                        </NativeSelect>
                                        <InputError message={errors.role} />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="mobile_number">
                                            Registered mobile number
                                        </Label>
                                        <Input
                                            id="mobile_number"
                                            name="mobile_number"
                                            type="tel"
                                            defaultValue={
                                                user?.mobile_number ?? ''
                                            }
                                            required
                                            placeholder="09171234567"
                                        />
                                        <InputError
                                            message={errors.mobile_number}
                                        />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="email">
                                            Email address (optional)
                                        </Label>
                                        <Input
                                            id="email"
                                            name="email"
                                            type="email"
                                            defaultValue={user?.email ?? ''}
                                        />
                                        <InputError message={errors.email} />
                                    </div>

                                    <div className="flex gap-2">
                                        <Button
                                            type="submit"
                                            disabled={processing}
                                        >
                                            {processing && <Spinner />}
                                            {isEditing
                                                ? 'Save changes'
                                                : 'Create account & send credentials'}
                                        </Button>
                                        <Button variant="ghost" asChild>
                                            <Link href={users.index()}>
                                                Cancel
                                            </Link>
                                        </Button>
                                    </div>
                                </>
                            )}
                        </Form>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

UserForm.layout = {
    breadcrumbs: [
        { title: 'User Management', href: users.index() },
        { title: 'Account', href: users.create() },
    ],
};
