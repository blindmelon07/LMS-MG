import { Head, router } from '@inertiajs/react';
import { CheckCircle2, Pencil, Plus } from 'lucide-react';
import { DataTable, EmptyRow, Td, Th } from '@/components/data-table';
import { FormDialog } from '@/components/form-dialog';
import InputError from '@/components/input-error';
import { PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import schoolYearRoutes from '@/routes/admin/school-years';

type SchoolYear = {
    id: number;
    name: string;
    starts_on: string | null;
    ends_on: string | null;
    is_active: boolean;
    sections_count: number;
    enrollments_count: number;
};

function SchoolYearFields({
    schoolYear,
    errors,
}: {
    schoolYear?: SchoolYear;
    errors: Record<string, string>;
}) {
    return (
        <>
            <div className="grid gap-2">
                <Label htmlFor="name">School year</Label>
                <Input
                    id="name"
                    name="name"
                    defaultValue={schoolYear?.name}
                    placeholder="2026-2027"
                    required
                />
                <InputError message={errors.name} />
            </div>
            <div className="grid grid-cols-2 gap-4">
                <div className="grid gap-2">
                    <Label htmlFor="starts_on">Start date</Label>
                    <Input
                        id="starts_on"
                        name="starts_on"
                        type="date"
                        defaultValue={schoolYear?.starts_on?.slice(0, 10) ?? ''}
                    />
                    <InputError message={errors.starts_on} />
                </div>
                <div className="grid gap-2">
                    <Label htmlFor="ends_on">End date</Label>
                    <Input
                        id="ends_on"
                        name="ends_on"
                        type="date"
                        defaultValue={schoolYear?.ends_on?.slice(0, 10) ?? ''}
                    />
                    <InputError message={errors.ends_on} />
                </div>
            </div>
        </>
    );
}

export default function SchoolYearsIndex({
    schoolYears,
}: {
    schoolYears: SchoolYear[];
}) {
    function activate(schoolYear: SchoolYear) {
        if (
            confirm(
                `Set ${schoolYear.name} as the active school year? Class lists and teacher access follow the active school year.`,
            )
        ) {
            router.patch(
                schoolYearRoutes.activate(schoolYear.id).url,
                {},
                { preserveScroll: true },
            );
        }
    }

    return (
        <>
            <Head title="School Years" />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <PageHeader
                    title="School Years"
                    description="Manage school years. Exactly one school year is active at a time."
                    actions={
                        <FormDialog
                            title="New school year"
                            form={schoolYearRoutes.store.form()}
                            trigger={
                                <Button>
                                    <Plus /> New school year
                                </Button>
                            }
                        >
                            {({ errors }) => (
                                <SchoolYearFields errors={errors} />
                            )}
                        </FormDialog>
                    }
                />

                <DataTable>
                    <thead>
                        <tr>
                            <Th>School year</Th>
                            <Th>Duration</Th>
                            <Th>Sections</Th>
                            <Th>Enrolled learners</Th>
                            <Th>Status</Th>
                            <Th className="text-right">Actions</Th>
                        </tr>
                    </thead>
                    <tbody>
                        {schoolYears.length === 0 && (
                            <EmptyRow colSpan={6}>
                                No school years yet.
                            </EmptyRow>
                        )}
                        {schoolYears.map((schoolYear) => (
                            <tr key={schoolYear.id}>
                                <Td className="font-medium">
                                    {schoolYear.name}
                                </Td>
                                <Td className="text-muted-foreground">
                                    {schoolYear.starts_on
                                        ? `${schoolYear.starts_on.slice(0, 10)} to ${schoolYear.ends_on?.slice(0, 10) ?? '—'}`
                                        : '—'}
                                </Td>
                                <Td>{schoolYear.sections_count}</Td>
                                <Td>{schoolYear.enrollments_count}</Td>
                                <Td>
                                    {schoolYear.is_active ? (
                                        <Badge>Active</Badge>
                                    ) : (
                                        <Badge variant="outline">
                                            Inactive
                                        </Badge>
                                    )}
                                </Td>
                                <Td>
                                    <div className="flex justify-end gap-1">
                                        {!schoolYear.is_active && (
                                            <Button
                                                variant="ghost"
                                                size="sm"
                                                onClick={() =>
                                                    activate(schoolYear)
                                                }
                                            >
                                                <CheckCircle2 /> Set active
                                            </Button>
                                        )}
                                        <FormDialog
                                            title={`Edit ${schoolYear.name}`}
                                            form={schoolYearRoutes.update.form(
                                                schoolYear.id,
                                            )}
                                            trigger={
                                                <Button
                                                    variant="ghost"
                                                    size="icon"
                                                    title="Edit"
                                                >
                                                    <Pencil />
                                                </Button>
                                            }
                                        >
                                            {({ errors }) => (
                                                <SchoolYearFields
                                                    schoolYear={schoolYear}
                                                    errors={errors}
                                                />
                                            )}
                                        </FormDialog>
                                    </div>
                                </Td>
                            </tr>
                        ))}
                    </tbody>
                </DataTable>
            </div>
        </>
    );
}

SchoolYearsIndex.layout = {
    breadcrumbs: [{ title: 'School Years', href: schoolYearRoutes.index() }],
};
