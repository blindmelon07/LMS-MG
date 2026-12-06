import { Form, Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { AssessmentStatusBadge } from '@/components/assessment-status-badge';
import { DataTable, EmptyRow, Td, Th } from '@/components/data-table';
import { NativeSelect } from '@/components/native-select';
import { PageHeader } from '@/components/page-header';
import { Pagination } from '@/components/pagination';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import assessmentRoutes from '@/routes/assessments';
import type { Option, Paginated } from '@/types';

type AssessmentRow = {
    id: number;
    title: string;
    type: string;
    section: string;
    learning_area: string;
    teacher: string;
    quarter: number;
    scheduled_on: string | null;
    total_items: number;
    status: string;
    results_count: number;
    average_percentage: number | null;
};

type Filters = {
    search?: string;
    section_id?: string;
    learning_area_id?: string;
    quarter?: string;
    status?: string;
};

type Props = {
    assessments: Paginated<AssessmentRow>;
    filters: Filters;
    sections: Option[];
    learningAreas: Option[];
    canCreate: boolean;
};

export default function AssessmentsIndex({
    assessments,
    filters,
    sections,
    learningAreas,
    canCreate,
}: Props) {
    return (
        <>
            <Head title="Assessments" />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <PageHeader
                    title="Assessment and Examination Hub"
                    description="Summative assessments and quarterly examinations with their recorded results."
                    actions={
                        canCreate && (
                            <Button asChild>
                                <Link href={assessmentRoutes.create()}>
                                    <Plus /> New assessment
                                </Link>
                            </Button>
                        )
                    }
                />

                <Form
                    {...assessmentRoutes.index.form()}
                    options={{ preserveState: true }}
                    className="flex flex-wrap gap-2"
                >
                    <Input
                        name="search"
                        defaultValue={filters.search ?? ''}
                        placeholder="Search title"
                        className="max-w-xs"
                    />
                    <NativeSelect
                        name="section_id"
                        defaultValue={filters.section_id ?? ''}
                        className="max-w-56"
                    >
                        <option value="">All sections</option>
                        {sections.map((section) => (
                            <option key={section.id} value={section.id}>
                                {section.name}
                            </option>
                        ))}
                    </NativeSelect>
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
                        name="quarter"
                        defaultValue={filters.quarter ?? ''}
                        className="max-w-36"
                    >
                        <option value="">All quarters</option>
                        {[1, 2, 3, 4].map((quarter) => (
                            <option key={quarter} value={quarter}>
                                Quarter {quarter}
                            </option>
                        ))}
                    </NativeSelect>
                    <NativeSelect
                        name="status"
                        defaultValue={filters.status ?? ''}
                        className="max-w-36"
                    >
                        <option value="">All statuses</option>
                        <option value="draft">Draft</option>
                        <option value="published">Published</option>
                        <option value="closed">Closed</option>
                    </NativeSelect>
                    <Button type="submit" variant="secondary">
                        Filter
                    </Button>
                </Form>

                <DataTable>
                    <thead>
                        <tr>
                            <Th>Assessment</Th>
                            <Th>Class</Th>
                            <Th>Qtr</Th>
                            <Th>Date</Th>
                            <Th>Items</Th>
                            <Th>Assessed</Th>
                            <Th>MPS</Th>
                            <Th>Status</Th>
                        </tr>
                    </thead>
                    <tbody>
                        {assessments.data.length === 0 && (
                            <EmptyRow colSpan={8}>
                                No assessments found.
                            </EmptyRow>
                        )}
                        {assessments.data.map((assessment) => (
                            <tr
                                key={assessment.id}
                                className="hover:bg-muted/30"
                            >
                                <Td>
                                    <Link
                                        href={assessmentRoutes.show(
                                            assessment.id,
                                        )}
                                        className="font-medium hover:underline"
                                    >
                                        {assessment.title}
                                    </Link>
                                    <p className="text-xs text-muted-foreground">
                                        {assessment.type} · {assessment.teacher}
                                    </p>
                                </Td>
                                <Td>
                                    {assessment.section}
                                    <p className="text-xs text-muted-foreground">
                                        {assessment.learning_area}
                                    </p>
                                </Td>
                                <Td>Q{assessment.quarter}</Td>
                                <Td className="whitespace-nowrap">
                                    {assessment.scheduled_on ?? '—'}
                                </Td>
                                <Td>{assessment.total_items}</Td>
                                <Td>{assessment.results_count}</Td>
                                <Td>
                                    {assessment.average_percentage !== null
                                        ? `${assessment.average_percentage.toFixed(2)}%`
                                        : '—'}
                                </Td>
                                <Td>
                                    <AssessmentStatusBadge
                                        status={assessment.status}
                                    />
                                </Td>
                            </tr>
                        ))}
                    </tbody>
                </DataTable>

                <Pagination paginator={assessments} />
            </div>
        </>
    );
}

AssessmentsIndex.layout = {
    breadcrumbs: [{ title: 'Assessments', href: assessmentRoutes.index() }],
};
