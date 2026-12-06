import { Form, Head } from '@inertiajs/react';
import { Download, TriangleAlert } from 'lucide-react';
import { SimpleBarChart } from '@/components/bar-chart';
import { DataTable, EmptyRow, Td, Th } from '@/components/data-table';
import { NativeSelect } from '@/components/native-select';
import { PageHeader } from '@/components/page-header';
import { PrintButton } from '@/components/print-button';
import { Stat } from '@/components/stat';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { cn } from '@/lib/utils';
import analytics from '@/routes/analytics';
import type { Option } from '@/types';

type Props = {
    filters: { grade_level_id: number | null; quarter: number | null };
    gradeLevels: Option[];
    threshold: number;
    sections: Array<{
        id: number;
        name: string;
        cells: Record<number, number>;
        mps: number | null;
        mastery_level: string | null;
        assessments: number;
    }>;
    learningAreas: Array<{
        id: number;
        name: string;
        code: string | null;
        mps: number | null;
    }>;
    overall: { mps: number | null; mastery_level: string | null };
};

function MpsCell({
    value,
    threshold,
    className,
}: {
    value: number | null | undefined;
    threshold: number;
    className?: string;
}) {
    if (value === null || value === undefined) {
        return (
            <Td className={cn('text-right text-muted-foreground', className)}>
                —
            </Td>
        );
    }

    const below = value < threshold;

    return (
        <Td className={cn('text-right tabular-nums', className)}>
            <span
                className={cn(
                    'inline-flex items-center gap-1',
                    below && 'font-medium text-destructive',
                )}
                title={below ? `Below the ${threshold}% threshold` : undefined}
            >
                {below && <TriangleAlert className="size-3.5" />}
                {value.toFixed(2)}
            </span>
        </Td>
    );
}

export default function ClassPerformance({
    filters,
    gradeLevels,
    threshold,
    sections,
    learningAreas,
    overall,
}: Props) {
    const query = {
        grade_level_id: filters.grade_level_id ?? undefined,
        quarter: filters.quarter ?? undefined,
    };
    const ranked = sections.filter((section) => section.mps !== null);
    const belowCount = ranked.filter(
        (section) => (section.mps ?? 0) < threshold,
    ).length;

    return (
        <>
            <Head title="Class performance" />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <PageHeader
                    title="Class performance"
                    description={`Mean percentage scores (MPS) of published assessments${filters.quarter ? ` in Quarter ${filters.quarter}` : ''}, by section and learning area.`}
                    actions={
                        <>
                            <Button
                                variant="outline"
                                className="print:hidden"
                                asChild
                            >
                                <a
                                    href={analytics.classPerformance.export.url(
                                        { query },
                                    )}
                                >
                                    <Download /> Export CSV
                                </a>
                            </Button>
                            <PrintButton />
                        </>
                    }
                />

                <Form
                    {...analytics.classPerformance.form()}
                    options={{ preserveState: true }}
                    className="flex flex-wrap gap-2 print:hidden"
                >
                    <NativeSelect
                        name="grade_level_id"
                        defaultValue={filters.grade_level_id ?? ''}
                        className="max-w-48"
                    >
                        <option value="">All grade levels</option>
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
                        {[1, 2, 3, 4].map((quarter) => (
                            <option key={quarter} value={quarter}>
                                Quarter {quarter}
                            </option>
                        ))}
                    </NativeSelect>
                    <Button type="submit" variant="secondary">
                        Apply
                    </Button>
                </Form>

                <div className="grid gap-4 sm:grid-cols-3">
                    <Stat
                        label="Overall MPS"
                        value={overall.mps !== null ? `${overall.mps}%` : '—'}
                        hint={overall.mastery_level}
                    />
                    <Stat
                        label="Sections with results"
                        value={`${ranked.length} of ${sections.length}`}
                    />
                    <Stat
                        label={`Sections below ${threshold}%`}
                        value={belowCount}
                    />
                </div>

                <Card className="break-inside-avoid">
                    <CardHeader>
                        <CardTitle>MPS per section</CardTitle>
                        <CardDescription>
                            Across all learning areas, weighted by the number of
                            recorded results.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        {ranked.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                No published assessment results yet.
                            </p>
                        ) : (
                            <SimpleBarChart
                                data={ranked.map((section) => ({
                                    name: section.name,
                                    mps: section.mps,
                                }))}
                                categoryKey="name"
                                valueKey="mps"
                                valueLabel="MPS"
                                orientation="horizontal"
                                threshold={threshold}
                                height={160}
                            />
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Section × learning area</CardTitle>
                        <CardDescription>
                            MPS of each class. Values below {threshold}% are
                            marked with a warning sign.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <DataTable>
                            <thead>
                                <tr>
                                    <Th>Section</Th>
                                    {learningAreas.map((area) => (
                                        <Th
                                            key={area.id}
                                            className="text-right"
                                            title={area.name}
                                        >
                                            {area.code ?? area.name}
                                        </Th>
                                    ))}
                                    <Th className="text-right">Overall</Th>
                                </tr>
                            </thead>
                            <tbody>
                                {sections.length === 0 && (
                                    <EmptyRow
                                        colSpan={learningAreas.length + 2}
                                    >
                                        No sections to show.
                                    </EmptyRow>
                                )}
                                {sections.map((section) => (
                                    <tr key={section.id}>
                                        <Td className="font-medium whitespace-nowrap">
                                            {section.name}
                                        </Td>
                                        {learningAreas.map((area) => (
                                            <MpsCell
                                                key={area.id}
                                                value={section.cells[area.id]}
                                                threshold={threshold}
                                            />
                                        ))}
                                        <MpsCell
                                            value={section.mps}
                                            threshold={threshold}
                                            className="font-semibold"
                                        />
                                    </tr>
                                ))}
                                {sections.length > 1 && (
                                    <tr className="bg-muted/30">
                                        <Td className="font-semibold">
                                            All sections
                                        </Td>
                                        {learningAreas.map((area) => (
                                            <MpsCell
                                                key={area.id}
                                                value={area.mps}
                                                threshold={threshold}
                                                className="font-semibold"
                                            />
                                        ))}
                                        <MpsCell
                                            value={overall.mps}
                                            threshold={threshold}
                                            className="font-semibold"
                                        />
                                    </tr>
                                )}
                            </tbody>
                        </DataTable>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
