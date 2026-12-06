import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, Download, Info } from 'lucide-react';
import { SimpleBarChart } from '@/components/bar-chart';
import { CompetencyMasteryCard } from '@/components/competency-mastery-card';
import { DataTable, EmptyRow, Td, Th } from '@/components/data-table';
import { MasteryBadge } from '@/components/mastery-badge';
import { PageHeader } from '@/components/page-header';
import { PrintButton } from '@/components/print-button';
import { Stat } from '@/components/stat';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import analytics from '@/routes/analytics';
import assessmentRoutes from '@/routes/assessments';
import type { CompetencyMastery } from '@/types';

type Props = {
    assessment: {
        id: number;
        title: string;
        type: string;
        section: string;
        learning_area: string;
        teacher: string;
        quarter: number;
        scheduled_on: string | null;
        total_items: number;
        records_item_responses: boolean;
        status: string;
    };
    threshold: number;
    summary: {
        assessed: number;
        mean_score: number | null;
        mps: number | null;
        mastery_level: string | null;
        standard_deviation: number | null;
        highest: number | null;
        lowest: number | null;
        passed: number;
        passing_rate: number | null;
        distribution: Array<{ band: string; learners: number }>;
    };
    results: Array<{
        learner_id: number;
        learner: string;
        lrn: string;
        score: number;
        percentage: number;
        mastery_level: string;
        passed: boolean;
    }>;
    items: Array<{
        number: number;
        competency: string | null;
        correct: number;
        difficulty: number;
        difficulty_label: string;
        discrimination: number | null;
        discrimination_label: string | null;
        decision: 'Retain' | 'Revise' | 'Reject';
    }>;
    competencies: CompetencyMastery[];
};

const decisionVariant = {
    Retain: 'secondary',
    Revise: 'outline',
    Reject: 'destructive',
} as const;

export default function AssessmentAnalysis({
    assessment,
    threshold,
    summary,
    results,
    items,
    competencies,
}: Props) {
    const exportUrl = (report: string) =>
        assessmentRoutes.analysis.export.url(assessment.id, {
            query: { report },
        });

    return (
        <>
            <Head title={`Analysis · ${assessment.title}`} />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <PageHeader
                    title={`Results analysis: ${assessment.title}`}
                    description={`${assessment.type} · ${assessment.section} · ${assessment.learning_area} · Quarter ${assessment.quarter} · ${assessment.teacher}`}
                    actions={
                        <>
                            <Button
                                variant="outline"
                                className="print:hidden"
                                asChild
                            >
                                <Link
                                    href={assessmentRoutes.show(assessment.id)}
                                >
                                    <ArrowLeft /> Assessment
                                </Link>
                            </Button>
                            <DropdownMenu>
                                <DropdownMenuTrigger asChild>
                                    <Button
                                        variant="outline"
                                        className="print:hidden"
                                    >
                                        <Download /> Export CSV
                                    </Button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent align="end">
                                    <DropdownMenuItem asChild>
                                        <a href={exportUrl('results')}>
                                            Learner results
                                        </a>
                                    </DropdownMenuItem>
                                    {assessment.records_item_responses && (
                                        <>
                                            <DropdownMenuItem asChild>
                                                <a href={exportUrl('items')}>
                                                    Item analysis
                                                </a>
                                            </DropdownMenuItem>
                                            <DropdownMenuItem asChild>
                                                <a
                                                    href={exportUrl(
                                                        'competencies',
                                                    )}
                                                >
                                                    Competency analysis
                                                </a>
                                            </DropdownMenuItem>
                                        </>
                                    )}
                                </DropdownMenuContent>
                            </DropdownMenu>
                            <PrintButton />
                        </>
                    }
                />

                {assessment.status === 'draft' && (
                    <p className="flex items-center gap-2 rounded-lg border bg-muted/40 px-4 py-3 text-sm text-muted-foreground">
                        <Info className="size-4 shrink-0" />
                        This assessment is still a draft. Its results appear
                        here but do not count in the class and competency
                        reports until it is published.
                    </p>
                )}

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <Stat
                        label="Mean percentage score (MPS)"
                        value={summary.mps !== null ? `${summary.mps}%` : '—'}
                        hint={summary.mastery_level}
                    />
                    <Stat
                        label="Mean score"
                        value={
                            summary.mean_score !== null
                                ? `${summary.mean_score} / ${assessment.total_items}`
                                : '—'
                        }
                        hint={
                            summary.standard_deviation !== null
                                ? `Standard deviation ${summary.standard_deviation}`
                                : null
                        }
                    />
                    <Stat
                        label={`Reached ${threshold}%`}
                        value={
                            summary.passing_rate !== null
                                ? `${summary.passing_rate}%`
                                : '—'
                        }
                        hint={`${summary.passed} of ${summary.assessed} learners`}
                    />
                    <Stat
                        label="Highest / lowest score"
                        value={
                            summary.highest !== null
                                ? `${summary.highest} / ${summary.lowest}`
                                : '—'
                        }
                        hint={`${summary.assessed} learners assessed`}
                    />
                </div>

                <Card className="break-inside-avoid">
                    <CardHeader>
                        <CardTitle>Score distribution</CardTitle>
                        <CardDescription>
                            Number of learners per percentage band.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <SimpleBarChart
                            data={summary.distribution}
                            categoryKey="band"
                            valueKey="learners"
                            valueLabel="Learners"
                            maxValue={Math.max(
                                1,
                                ...summary.distribution.map(
                                    (band) => band.learners,
                                ),
                            )}
                            formatValue={(value) =>
                                `${value} learner${value === 1 ? '' : 's'}`
                            }
                            height={240}
                        />
                    </CardContent>
                </Card>

                {assessment.records_item_responses ? (
                    <>
                        <CompetencyMasteryCard
                            competencies={competencies}
                            threshold={threshold}
                        />
                        <ItemAnalysisCard items={items} />
                    </>
                ) : (
                    <p className="flex items-center gap-2 rounded-lg border bg-muted/40 px-4 py-3 text-sm text-muted-foreground">
                        <Info className="size-4 shrink-0" />
                        Item and competency analysis need per-item results. This
                        assessment records total scores only.
                    </p>
                )}

                <Card>
                    <CardHeader>
                        <CardTitle>Learner results</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <DataTable>
                            <thead>
                                <tr>
                                    <Th>Learner</Th>
                                    <Th className="text-right">Score</Th>
                                    <Th>Percentage</Th>
                                    <Th>Mastery level</Th>
                                </tr>
                            </thead>
                            <tbody>
                                {results.length === 0 && (
                                    <EmptyRow colSpan={4}>
                                        No scores have been recorded yet.
                                    </EmptyRow>
                                )}
                                {results.map((result) => (
                                    <tr key={result.learner_id}>
                                        <Td>
                                            <Link
                                                href={analytics.learners.show(
                                                    result.learner_id,
                                                )}
                                                className="font-medium hover:underline"
                                            >
                                                {result.learner}
                                            </Link>
                                        </Td>
                                        <Td className="text-right whitespace-nowrap tabular-nums">
                                            {result.score} /{' '}
                                            {assessment.total_items}
                                        </Td>
                                        <Td>
                                            <MasteryBadge
                                                percentage={result.percentage}
                                                threshold={threshold}
                                            />
                                        </Td>
                                        <Td className="text-muted-foreground">
                                            {result.mastery_level}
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

function ItemAnalysisCard({ items }: { items: Props['items'] }) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Item analysis</CardTitle>
                <CardDescription>
                    Difficulty index: share of learners who answered correctly.
                    Discrimination index: difference between the upper and lower
                    27% of learners. Items are retained when 0.21–0.80 difficult
                    and discriminating at 0.30 or more, rejected below 0.20, and
                    revised otherwise.
                </CardDescription>
            </CardHeader>
            <CardContent>
                <DataTable>
                    <thead>
                        <tr>
                            <Th>Item</Th>
                            <Th>Competency</Th>
                            <Th className="text-right">Correct</Th>
                            <Th>Difficulty</Th>
                            <Th>Discrimination</Th>
                            <Th>Decision</Th>
                        </tr>
                    </thead>
                    <tbody>
                        {items.length === 0 && (
                            <EmptyRow colSpan={6}>
                                No per-item results have been recorded yet.
                            </EmptyRow>
                        )}
                        {items.map((item) => (
                            <tr key={item.number}>
                                <Td className="tabular-nums">{item.number}</Td>
                                <Td className="whitespace-nowrap text-muted-foreground">
                                    {item.competency ?? 'Untagged'}
                                </Td>
                                <Td className="text-right tabular-nums">
                                    {item.correct}
                                </Td>
                                <Td className="whitespace-nowrap">
                                    <span className="tabular-nums">
                                        {item.difficulty.toFixed(2)}
                                    </span>{' '}
                                    <span className="text-muted-foreground">
                                        {item.difficulty_label}
                                    </span>
                                </Td>
                                <Td className="whitespace-nowrap">
                                    {item.discrimination === null ? (
                                        '—'
                                    ) : (
                                        <>
                                            <span className="tabular-nums">
                                                {item.discrimination.toFixed(2)}
                                            </span>{' '}
                                            <span className="text-muted-foreground">
                                                {item.discrimination_label}
                                            </span>
                                        </>
                                    )}
                                </Td>
                                <Td>
                                    <Badge
                                        variant={decisionVariant[item.decision]}
                                    >
                                        {item.decision}
                                    </Badge>
                                </Td>
                            </tr>
                        ))}
                    </tbody>
                </DataTable>
            </CardContent>
        </Card>
    );
}
