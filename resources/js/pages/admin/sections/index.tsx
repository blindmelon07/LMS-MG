import { Head, Link, router } from '@inertiajs/react';
import { Eye, Pencil, Plus, Trash2 } from 'lucide-react';
import { DataTable, EmptyRow, Td, Th } from '@/components/data-table';
import { FormDialog } from '@/components/form-dialog';
import InputError from '@/components/input-error';
import { NativeSelect } from '@/components/native-select';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import sectionRoutes from '@/routes/admin/sections';
import type { Option } from '@/types';

type Section = {
    id: number;
    name: string;
    school_year_id: number;
    grade_level_id: number;
    adviser_id: number | null;
    grade_level: { id: number; name: string };
    adviser: { id: number; name: string } | null;
    enrollments_count: number;
    teaching_assignments_count: number;
};

type Props = {
    sections: Section[];
    schoolYearId: number | null;
    schoolYears: Array<Option & { is_active: boolean }>;
    gradeLevels: Option[];
    teachers: Option[];
};

function SectionFields({
    section,
    schoolYearId,
    gradeLevels,
    teachers,
    errors,
}: {
    section?: Section;
    schoolYearId: number | null;
    gradeLevels: Option[];
    teachers: Option[];
    errors: Record<string, string>;
}) {
    return (
        <>
            <input
                type="hidden"
                name="school_year_id"
                value={section?.school_year_id ?? schoolYearId ?? ''}
            />
            <InputError message={errors.school_year_id} />
            <div className="grid gap-2">
                <Label htmlFor="grade_level_id">Grade level</Label>
                <NativeSelect
                    id="grade_level_id"
                    name="grade_level_id"
                    defaultValue={section?.grade_level_id ?? gradeLevels[0]?.id}
                    required
                >
                    {gradeLevels.map((gradeLevel) => (
                        <option key={gradeLevel.id} value={gradeLevel.id}>
                            {gradeLevel.name}
                        </option>
                    ))}
                </NativeSelect>
                <InputError message={errors.grade_level_id} />
            </div>
            <div className="grid gap-2">
                <Label htmlFor="name">Section name</Label>
                <Input
                    id="name"
                    name="name"
                    defaultValue={section?.name}
                    required
                    placeholder="e.g. Rizal"
                />
                <InputError message={errors.name} />
            </div>
            <div className="grid gap-2">
                <Label htmlFor="adviser_id">Class adviser</Label>
                <NativeSelect
                    id="adviser_id"
                    name="adviser_id"
                    defaultValue={section?.adviser_id ?? ''}
                >
                    <option value="">No adviser yet</option>
                    {teachers.map((teacher) => (
                        <option key={teacher.id} value={teacher.id}>
                            {teacher.name}
                        </option>
                    ))}
                </NativeSelect>
                <InputError message={errors.adviser_id} />
            </div>
        </>
    );
}

export default function SectionsIndex({
    sections,
    schoolYearId,
    schoolYears,
    gradeLevels,
    teachers,
}: Props) {
    function destroy(section: Section) {
        if (
            confirm(
                `Delete section ${section.grade_level.name} - ${section.name}?`,
            )
        ) {
            router.delete(sectionRoutes.destroy(section.id).url, {
                preserveScroll: true,
            });
        }
    }

    return (
        <>
            <Head title="Grade Levels & Sections" />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <PageHeader
                    title="Grade Levels & Sections"
                    description="Organize sections per grade level, assign class advisers and subject teachers."
                    actions={
                        schoolYearId && (
                            <FormDialog
                                title="New section"
                                form={sectionRoutes.store.form()}
                                trigger={
                                    <Button>
                                        <Plus /> New section
                                    </Button>
                                }
                            >
                                {({ errors }) => (
                                    <SectionFields
                                        schoolYearId={schoolYearId}
                                        gradeLevels={gradeLevels}
                                        teachers={teachers}
                                        errors={errors}
                                    />
                                )}
                            </FormDialog>
                        )
                    }
                />

                <div className="flex items-center gap-2">
                    <Label htmlFor="school_year_filter">School year</Label>
                    <NativeSelect
                        id="school_year_filter"
                        className="max-w-48"
                        value={schoolYearId ?? ''}
                        onChange={(event) =>
                            router.get(
                                sectionRoutes.index().url,
                                { school_year_id: event.target.value },
                                { preserveState: true },
                            )
                        }
                    >
                        {schoolYears.length === 0 && (
                            <option value="">No school years</option>
                        )}
                        {schoolYears.map((schoolYear) => (
                            <option key={schoolYear.id} value={schoolYear.id}>
                                {schoolYear.name}
                                {schoolYear.is_active ? ' (active)' : ''}
                            </option>
                        ))}
                    </NativeSelect>
                </div>

                <DataTable>
                    <thead>
                        <tr>
                            <Th>Grade level</Th>
                            <Th>Section</Th>
                            <Th>Class adviser</Th>
                            <Th>Learners</Th>
                            <Th>Subject teachers</Th>
                            <Th className="text-right">Actions</Th>
                        </tr>
                    </thead>
                    <tbody>
                        {sections.length === 0 && (
                            <EmptyRow colSpan={6}>
                                {schoolYearId
                                    ? 'No sections in this school year yet.'
                                    : 'Create a school year first.'}
                            </EmptyRow>
                        )}
                        {sections.map((section) => (
                            <tr key={section.id}>
                                <Td>{section.grade_level.name}</Td>
                                <Td className="font-medium">{section.name}</Td>
                                <Td>
                                    {section.adviser?.name ?? (
                                        <span className="text-muted-foreground">
                                            —
                                        </span>
                                    )}
                                </Td>
                                <Td>{section.enrollments_count}</Td>
                                <Td>{section.teaching_assignments_count}</Td>
                                <Td>
                                    <div className="flex justify-end gap-1">
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            asChild
                                            title="View"
                                        >
                                            <Link
                                                href={sectionRoutes.show(
                                                    section.id,
                                                )}
                                            >
                                                <Eye />
                                            </Link>
                                        </Button>
                                        <FormDialog
                                            title={`Edit ${section.name}`}
                                            form={sectionRoutes.update.form(
                                                section.id,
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
                                                <SectionFields
                                                    section={section}
                                                    schoolYearId={schoolYearId}
                                                    gradeLevels={gradeLevels}
                                                    teachers={teachers}
                                                    errors={errors}
                                                />
                                            )}
                                        </FormDialog>
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            title="Delete"
                                            disabled={
                                                section.enrollments_count > 0
                                            }
                                            onClick={() => destroy(section)}
                                        >
                                            <Trash2 />
                                        </Button>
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

SectionsIndex.layout = {
    breadcrumbs: [
        { title: 'Grade Levels & Sections', href: sectionRoutes.index() },
    ],
};
