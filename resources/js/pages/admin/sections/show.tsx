import { Form, Head, Link, router } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
import { DataTable, EmptyRow, Td, Th } from '@/components/data-table';
import InputError from '@/components/input-error';
import { NativeSelect } from '@/components/native-select';
import { PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { titleCase } from '@/lib/format';
import learnerRoutes from '@/routes/learners';
import sectionRoutes from '@/routes/admin/sections';
import teachingAssignmentRoutes from '@/routes/admin/teaching-assignments';
import type { Option } from '@/types';

type Props = {
    section: {
        id: number;
        name: string;
        display_name: string;
        school_year: string;
        adviser: string | null;
        teaching_assignments: Array<{
            id: number;
            learning_area: string;
            teacher: string;
        }>;
        learners: Array<{
            id: number;
            lrn: string;
            last_name: string;
            first_name: string;
            full_name: string;
            sex: string;
            status: string;
        }>;
    };
    teachers: Option[];
    learningAreas: Option[];
};

export default function SectionShow({
    section,
    teachers,
    learningAreas,
}: Props) {
    function removeAssignment(id: number) {
        if (confirm('Remove this teaching assignment?')) {
            router.delete(teachingAssignmentRoutes.destroy(id).url, {
                preserveScroll: true,
            });
        }
    }

    return (
        <>
            <Head title={section.display_name} />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <PageHeader
                    title={section.display_name}
                    description={`School year ${section.school_year} · Adviser: ${section.adviser ?? 'not assigned'}`}
                />

                <div className="grid gap-6 lg:grid-cols-[2fr_3fr]">
                    <Card>
                        <CardHeader>
                            <CardTitle>Subject teachers</CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-4">
                            <ul className="divide-y rounded-md border">
                                {section.teaching_assignments.length === 0 && (
                                    <li className="p-3 text-sm text-muted-foreground">
                                        No teachers assigned yet.
                                    </li>
                                )}
                                {section.teaching_assignments.map(
                                    (assignment) => (
                                        <li
                                            key={assignment.id}
                                            className="flex items-center justify-between gap-2 p-3 text-sm"
                                        >
                                            <div>
                                                <p className="font-medium">
                                                    {assignment.learning_area}
                                                </p>
                                                <p className="text-muted-foreground">
                                                    {assignment.teacher}
                                                </p>
                                            </div>
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                title="Remove"
                                                onClick={() =>
                                                    removeAssignment(
                                                        assignment.id,
                                                    )
                                                }
                                            >
                                                <Trash2 />
                                            </Button>
                                        </li>
                                    ),
                                )}
                            </ul>

                            <Form
                                {...teachingAssignmentRoutes.store.form(
                                    section.id,
                                )}
                                options={{ preserveScroll: true }}
                                resetOnSuccess
                                className="grid gap-2"
                            >
                                {({ errors, processing }) => (
                                    <>
                                        <div className="grid gap-2 sm:grid-cols-2">
                                            <NativeSelect
                                                name="learning_area_id"
                                                required
                                                defaultValue=""
                                            >
                                                <option value="" disabled>
                                                    Learning area
                                                </option>
                                                {learningAreas.map((area) => (
                                                    <option
                                                        key={area.id}
                                                        value={area.id}
                                                    >
                                                        {area.name}
                                                    </option>
                                                ))}
                                            </NativeSelect>
                                            <NativeSelect
                                                name="user_id"
                                                required
                                                defaultValue=""
                                            >
                                                <option value="" disabled>
                                                    Teacher
                                                </option>
                                                {teachers.map((teacher) => (
                                                    <option
                                                        key={teacher.id}
                                                        value={teacher.id}
                                                    >
                                                        {teacher.name}
                                                    </option>
                                                ))}
                                            </NativeSelect>
                                        </div>
                                        <InputError
                                            message={
                                                errors.learning_area_id ??
                                                errors.user_id
                                            }
                                        />
                                        <Button
                                            type="submit"
                                            variant="secondary"
                                            disabled={processing}
                                        >
                                            Assign teacher
                                        </Button>
                                    </>
                                )}
                            </Form>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>
                                Learners ({section.learners.length})
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <DataTable>
                                <thead>
                                    <tr>
                                        <Th>LRN</Th>
                                        <Th>Name</Th>
                                        <Th>Sex</Th>
                                        <Th>Status</Th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {section.learners.length === 0 && (
                                        <EmptyRow colSpan={4}>
                                            No learners enrolled.
                                        </EmptyRow>
                                    )}
                                    {section.learners.map((learner) => (
                                        <tr key={learner.id}>
                                            <Td className="font-mono text-xs">
                                                {learner.lrn}
                                            </Td>
                                            <Td>
                                                <Link
                                                    href={learnerRoutes.show(
                                                        learner.id,
                                                    )}
                                                    className="hover:underline"
                                                >
                                                    {learner.full_name}
                                                </Link>
                                            </Td>
                                            <Td>{titleCase(learner.sex)}</Td>
                                            <Td>
                                                <Badge variant="outline">
                                                    {titleCase(learner.status)}
                                                </Badge>
                                            </Td>
                                        </tr>
                                    ))}
                                </tbody>
                            </DataTable>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}

SectionShow.layout = {
    breadcrumbs: [
        { title: 'Grade Levels & Sections', href: sectionRoutes.index() },
    ],
};
