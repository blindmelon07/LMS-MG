import { Head, router } from '@inertiajs/react';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import { DataTable, EmptyRow, Td, Th } from '@/components/data-table';
import { FormDialog } from '@/components/form-dialog';
import InputError from '@/components/input-error';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import learningAreaRoutes from '@/routes/admin/learning-areas';

type LearningArea = {
    id: number;
    name: string;
    code: string | null;
    teaching_assignments_count: number;
};

function Fields({
    learningArea,
    errors,
}: {
    learningArea?: LearningArea;
    errors: Record<string, string>;
}) {
    return (
        <>
            <div className="grid gap-2">
                <Label htmlFor="name">Learning area</Label>
                <Input
                    id="name"
                    name="name"
                    defaultValue={learningArea?.name}
                    required
                />
                <InputError message={errors.name} />
            </div>
            <div className="grid gap-2">
                <Label htmlFor="code">Code (optional)</Label>
                <Input
                    id="code"
                    name="code"
                    defaultValue={learningArea?.code ?? ''}
                    placeholder="e.g. MATH"
                />
                <InputError message={errors.code} />
            </div>
        </>
    );
}

export default function LearningAreasIndex({
    learningAreas,
}: {
    learningAreas: LearningArea[];
}) {
    function destroy(learningArea: LearningArea) {
        if (confirm(`Delete ${learningArea.name}?`)) {
            router.delete(learningAreaRoutes.destroy(learningArea.id).url, {
                preserveScroll: true,
            });
        }
    }

    return (
        <>
            <Head title="Learning Areas" />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <PageHeader
                    title="Learning Areas"
                    description="Subjects used for teaching assignments, assessments and learning resources."
                    actions={
                        <FormDialog
                            title="New learning area"
                            form={learningAreaRoutes.store.form()}
                            trigger={
                                <Button>
                                    <Plus /> New learning area
                                </Button>
                            }
                        >
                            {({ errors }) => <Fields errors={errors} />}
                        </FormDialog>
                    }
                />

                <DataTable>
                    <thead>
                        <tr>
                            <Th>Learning area</Th>
                            <Th>Code</Th>
                            <Th>Teaching assignments</Th>
                            <Th className="text-right">Actions</Th>
                        </tr>
                    </thead>
                    <tbody>
                        {learningAreas.length === 0 && (
                            <EmptyRow colSpan={4}>
                                No learning areas yet.
                            </EmptyRow>
                        )}
                        {learningAreas.map((learningArea) => (
                            <tr key={learningArea.id}>
                                <Td className="font-medium">
                                    {learningArea.name}
                                </Td>
                                <Td className="font-mono text-xs">
                                    {learningArea.code ?? '—'}
                                </Td>
                                <Td>
                                    {learningArea.teaching_assignments_count}
                                </Td>
                                <Td>
                                    <div className="flex justify-end gap-1">
                                        <FormDialog
                                            title={`Edit ${learningArea.name}`}
                                            form={learningAreaRoutes.update.form(
                                                learningArea.id,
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
                                                <Fields
                                                    learningArea={learningArea}
                                                    errors={errors}
                                                />
                                            )}
                                        </FormDialog>
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            title="Delete"
                                            disabled={
                                                learningArea.teaching_assignments_count >
                                                0
                                            }
                                            onClick={() =>
                                                destroy(learningArea)
                                            }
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

LearningAreasIndex.layout = {
    breadcrumbs: [
        { title: 'Learning Areas', href: learningAreaRoutes.index() },
    ],
};
