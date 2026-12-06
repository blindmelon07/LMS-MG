import { Form, Head, router } from '@inertiajs/react';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import { DataTable, EmptyRow, Td, Th } from '@/components/data-table';
import { FormDialog } from '@/components/form-dialog';
import InputError from '@/components/input-error';
import { NativeSelect } from '@/components/native-select';
import { PageHeader } from '@/components/page-header';
import { Pagination } from '@/components/pagination';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import competencyRoutes from '@/routes/competencies';
import type { Option, Paginated } from '@/types';

type Competency = {
    id: number;
    learning_area_id: number;
    grade_level_id: number;
    quarter: number;
    code: string;
    description: string;
    learning_area: Option;
    grade_level: Option;
    assessment_items_count: number;
};

type Filters = {
    search?: string;
    learning_area_id?: string;
    grade_level_id?: string;
    quarter?: string;
};

type Props = {
    competencies: Paginated<Competency>;
    filters: Filters;
    learningAreas: Option[];
    gradeLevels: Option[];
    canManage: boolean;
};

const QUARTERS = [1, 2, 3, 4];

function CompetencyFields({
    competency,
    learningAreas,
    gradeLevels,
    errors,
}: {
    competency?: Competency;
    learningAreas: Option[];
    gradeLevels: Option[];
    errors: Record<string, string>;
}) {
    return (
        <>
            <div className="grid grid-cols-2 gap-4">
                <div className="grid gap-2">
                    <Label htmlFor="learning_area_id">Learning area</Label>
                    <NativeSelect
                        id="learning_area_id"
                        name="learning_area_id"
                        defaultValue={
                            competency?.learning_area_id ?? learningAreas[0]?.id
                        }
                    >
                        {learningAreas.map((area) => (
                            <option key={area.id} value={area.id}>
                                {area.name}
                            </option>
                        ))}
                    </NativeSelect>
                    <InputError message={errors.learning_area_id} />
                </div>
                <div className="grid gap-2">
                    <Label htmlFor="grade_level_id">Grade level</Label>
                    <NativeSelect
                        id="grade_level_id"
                        name="grade_level_id"
                        defaultValue={
                            competency?.grade_level_id ?? gradeLevels[0]?.id
                        }
                    >
                        {gradeLevels.map((grade) => (
                            <option key={grade.id} value={grade.id}>
                                {grade.name}
                            </option>
                        ))}
                    </NativeSelect>
                    <InputError message={errors.grade_level_id} />
                </div>
                <div className="grid gap-2">
                    <Label htmlFor="quarter">Quarter</Label>
                    <NativeSelect
                        id="quarter"
                        name="quarter"
                        defaultValue={competency?.quarter ?? 1}
                    >
                        {QUARTERS.map((quarter) => (
                            <option key={quarter} value={quarter}>
                                Quarter {quarter}
                            </option>
                        ))}
                    </NativeSelect>
                    <InputError message={errors.quarter} />
                </div>
                <div className="grid gap-2">
                    <Label htmlFor="code">Code</Label>
                    <Input
                        id="code"
                        name="code"
                        defaultValue={competency?.code}
                        placeholder="e.g. M7NS-Ia-1"
                        required
                    />
                    <InputError message={errors.code} />
                </div>
            </div>
            <div className="grid gap-2">
                <Label htmlFor="description">Competency</Label>
                <textarea
                    id="description"
                    name="description"
                    defaultValue={competency?.description}
                    required
                    rows={3}
                    className="rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                />
                <InputError message={errors.description} />
            </div>
        </>
    );
}

export default function CompetenciesIndex({
    competencies,
    filters,
    learningAreas,
    gradeLevels,
    canManage,
}: Props) {
    function destroy(competency: Competency) {
        if (confirm(`Delete competency ${competency.code}?`)) {
            router.delete(competencyRoutes.destroy(competency.id).url, {
                preserveScroll: true,
            });
        }
    }

    return (
        <>
            <Head title="Learning Competencies" />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <PageHeader
                    title="Learning Competencies"
                    description="Competencies per learning area, grade level and quarter. Assessment items are tagged with these for competency-based analysis."
                    actions={
                        canManage && (
                            <FormDialog
                                title="New competency"
                                form={competencyRoutes.store.form()}
                                trigger={
                                    <Button>
                                        <Plus /> New competency
                                    </Button>
                                }
                            >
                                {({ errors }) => (
                                    <CompetencyFields
                                        learningAreas={learningAreas}
                                        gradeLevels={gradeLevels}
                                        errors={errors}
                                    />
                                )}
                            </FormDialog>
                        )
                    }
                />

                <Form
                    {...competencyRoutes.index.form()}
                    options={{ preserveState: true }}
                    className="flex flex-wrap gap-2"
                >
                    <Input
                        name="search"
                        defaultValue={filters.search ?? ''}
                        placeholder="Search code or text"
                        className="max-w-xs"
                    />
                    <NativeSelect
                        name="learning_area_id"
                        defaultValue={filters.learning_area_id ?? ''}
                        className="max-w-56"
                    >
                        <option value="">All learning areas</option>
                        {learningAreas.map((area) => (
                            <option key={area.id} value={area.id}>
                                {area.name}
                            </option>
                        ))}
                    </NativeSelect>
                    <NativeSelect
                        name="grade_level_id"
                        defaultValue={filters.grade_level_id ?? ''}
                        className="max-w-40"
                    >
                        <option value="">All grades</option>
                        {gradeLevels.map((grade) => (
                            <option key={grade.id} value={grade.id}>
                                {grade.name}
                            </option>
                        ))}
                    </NativeSelect>
                    <NativeSelect
                        name="quarter"
                        defaultValue={filters.quarter ?? ''}
                        className="max-w-36"
                    >
                        <option value="">All quarters</option>
                        {QUARTERS.map((quarter) => (
                            <option key={quarter} value={quarter}>
                                Quarter {quarter}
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
                            <Th>Code</Th>
                            <Th>Competency</Th>
                            <Th>Learning area</Th>
                            <Th>Grade</Th>
                            <Th>Qtr</Th>
                            <Th>Items</Th>
                            {canManage && (
                                <Th className="text-right">Actions</Th>
                            )}
                        </tr>
                    </thead>
                    <tbody>
                        {competencies.data.length === 0 && (
                            <EmptyRow colSpan={7}>
                                No competencies found.
                            </EmptyRow>
                        )}
                        {competencies.data.map((competency) => (
                            <tr key={competency.id}>
                                <Td className="font-mono text-xs whitespace-nowrap">
                                    {competency.code}
                                </Td>
                                <Td className="max-w-md">
                                    {competency.description}
                                </Td>
                                <Td>{competency.learning_area.name}</Td>
                                <Td className="whitespace-nowrap">
                                    {competency.grade_level.name}
                                </Td>
                                <Td>Q{competency.quarter}</Td>
                                <Td>{competency.assessment_items_count}</Td>
                                {canManage && (
                                    <Td>
                                        <div className="flex justify-end gap-1">
                                            <FormDialog
                                                title={`Edit ${competency.code}`}
                                                form={competencyRoutes.update.form(
                                                    competency.id,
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
                                                    <CompetencyFields
                                                        competency={competency}
                                                        learningAreas={
                                                            learningAreas
                                                        }
                                                        gradeLevels={
                                                            gradeLevels
                                                        }
                                                        errors={errors}
                                                    />
                                                )}
                                            </FormDialog>
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                title="Delete"
                                                disabled={
                                                    competency.assessment_items_count >
                                                    0
                                                }
                                                onClick={() =>
                                                    destroy(competency)
                                                }
                                            >
                                                <Trash2 />
                                            </Button>
                                        </div>
                                    </Td>
                                )}
                            </tr>
                        ))}
                    </tbody>
                </DataTable>

                <Pagination paginator={competencies} />
            </div>
        </>
    );
}

CompetenciesIndex.layout = {
    breadcrumbs: [
        { title: 'Learning Competencies', href: competencyRoutes.index() },
    ],
};
