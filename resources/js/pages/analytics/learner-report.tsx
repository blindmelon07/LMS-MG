import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { SimpleBarChart } from '@/components/bar-chart';
import { CompetencyMasteryCard } from '@/components/competency-mastery-card';
import { DataTable, EmptyRow, Td, Th } from '@/components/data-table';
import { MasteryBadge } from '@/components/mastery-badge';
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
import analytics from '@/routes/analytics';
import assessmentRoutes from '@/routes/assessments';
import learnerRoutes from '@/routes/learners';
import type { CompetencyMastery, Option } from '@/types';

type Props = {
    learner: {
        id: number;
        lrn: string;
        full_name: string;
        section: string | null;
    };
    schoolYears: Option[];
    schoolYearId: number | null;
    threshold: number;
    results: Array<{
        id: number;
        assessment_id: number;
        title: string;
        learning_area: string;
        quarter: number;
        scheduled_on: string | null;
        score: number;
        total_items: number;
        percentage: number;
        mastery_level: string;
    }>;
    learningAreas: Array<{
        name: string;
        quarters: Record<number, number | null>;
        average: number;
        mastery_level: string;
    }>;
    competencies: CompetencyMastery[];
};

export default function LearnerReport({
    learner,
    schoolYears,
    schoolYearId,
    threshold,
    results,
    learningAreas,
    competencies,
}: Props) {
    const average =
        results.length > 0
            ? (
                  results.reduce((sum, result) => sum + result.percentage, 0) /
                  results.length
              ).toFixed(2)
            : null;
    const leastMastered = competencies.filter(
        (competency) => competency.is_least_mastered,
    );

    return (
        <>
            <Head title={`Performance report · ${learner.full_name}`} />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <PageHeader
                    title={`Learner performance report: ${learner.full_name}`}
                    description={`LRN ${learner.lrn}${learner.section ? ` · ${learner.section}` : ''}`}
                    actions={
                        <>
                            <Button
                                variant="outline"
                                className="print:hidden"
                                asChild
                            >
                                <Link href={learnerRoutes.show(learner.id)}>
                                    <ArrowLeft /> Profile
                                </Link>
                            </Button>
                            <PrintButton />
                        </>
                    }
                />

                {schoolYears.length > 1 && (
                    <NativeSelect
                        value={schoolYearId ?? ''}
                        onChange={(event) =>
                            router.get(
                                analytics.learners.show.url(learner.id, {
                                    query: {
                                        school_year_id: event.target.value,
                                    },
                                }),
                            )
                        }
                        className="max-w-48 print:hidden"
                        aria-label="School year"
                    >
                        {schoolYears.map((schoolYear) => (
                            <option key={schoolYear.id} value={schoolYear.id}>
                                S.Y. {schoolYear.name}
                            </option>
                        ))}
                    </NativeSelect>
                )}

                <div className="grid gap-4 sm:grid-cols-3">
                    <Stat
                        label="Average score"
                        value={average !== null ? `${average}%` : '—'}
                        hint={`${results.length} published assessment${results.length === 1 ? '' : 's'}`}
                    />
                    <Stat
                        label="Competencies assessed"
                        value={competencies.length}
                    />
                    <Stat
                        label={`Competencies below ${threshold}%`}
                        value={leastMastered.length}
                    />
                </div>

                <Card className="break-inside-avoid">
                    <CardHeader>
                        <CardTitle>Performance by learning area</CardTitle>
                        <CardDescription>
                            Average percentage per quarter and for the school
                            year.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-6">
                        {learningAreas.length > 0 && (
                            <SimpleBarChart
                                data={learningAreas.map((area) => ({
                                    name: area.name,
                                    average: area.average,
                                }))}
                                categoryKey="name"
                                valueKey="average"
                                valueLabel="Average"
                                orientation="horizontal"
                                threshold={threshold}
                                height={120}
                            />
                        )}
                        <DataTable>
                            <thead>
                                <tr>
                                    <Th>Learning area</Th>
                                    {[1, 2, 3, 4].map((quarter) => (
                                        <Th
                                            key={quarter}
                                            className="text-right"
                                        >
                                            Q{quarter}
                                        </Th>
                                    ))}
                                    <Th>Average</Th>
                                    <Th>Mastery level</Th>
                                </tr>
                            </thead>
                            <tbody>
                                {learningAreas.length === 0 && (
                                    <EmptyRow colSpan={7}>
                                        No published results yet.
                                    </EmptyRow>
                                )}
                                {learningAreas.map((area) => (
                                    <tr key={area.name}>
                                        <Td className="font-medium">
                                            {area.name}
                                        </Td>
                                        {[1, 2, 3, 4].map((quarter) => (
                                            <Td
                                                key={quarter}
                                                className="text-right tabular-nums"
                                            >
                                                {area.quarters[quarter] ?? '—'}
                                            </Td>
                                        ))}
                                        <Td>
                                            <MasteryBadge
                                                percentage={area.average}
                                                threshold={threshold}
                                            />
                                        </Td>
                                        <Td className="text-muted-foreground">
                                            {area.mastery_level}
                                        </Td>
                                    </tr>
                                ))}
                            </tbody>
                        </DataTable>
                    </CardContent>
                </Card>

                {competencies.length > 0 && (
                    <CompetencyMasteryCard
                        competencies={competencies}
                        threshold={threshold}
                        title="Competency mastery of the learner"
                        showLearners={false}
                    />
                )}

                <Card>
                    <CardHeader>
                        <CardTitle>Assessment results</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <DataTable>
                            <thead>
                                <tr>
                                    <Th>Date</Th>
                                    <Th>Assessment</Th>
                                    <Th>Learning area</Th>
                                    <Th>Qtr</Th>
                                    <Th className="text-right">Score</Th>
                                    <Th>Percentage</Th>
                                </tr>
                            </thead>
                            <tbody>
                                {results.length === 0 && (
                                    <EmptyRow colSpan={6}>
                                        No published results yet.
                                    </EmptyRow>
                                )}
                                {results.map((result) => (
                                    <tr key={result.id}>
                                        <Td className="whitespace-nowrap text-muted-foreground">
                                            {result.scheduled_on ?? '—'}
                                        </Td>
                                        <Td>
                                            <Link
                                                href={assessmentRoutes.analysis(
                                                    result.assessment_id,
                                                )}
                                                className="font-medium hover:underline"
                                            >
                                                {result.title}
                                            </Link>
                                        </Td>
                                        <Td>{result.learning_area}</Td>
                                        <Td>{result.quarter}</Td>
                                        <Td className="text-right whitespace-nowrap tabular-nums">
                                            {result.score} /{' '}
                                            {result.total_items}
                                        </Td>
                                        <Td>
                                            <MasteryBadge
                                                percentage={result.percentage}
                                                threshold={threshold}
                                            />
                                        </Td>
                                    </tr>
                                ))}
                            </tbody>
                        </DataTable>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
