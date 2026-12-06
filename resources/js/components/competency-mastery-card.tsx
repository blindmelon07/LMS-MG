import { Link } from '@inertiajs/react';
import { SimpleBarChart } from '@/components/bar-chart';
import { DataTable, Td, Th } from '@/components/data-table';
import { MasteryBadge } from '@/components/mastery-badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import analytics from '@/routes/analytics';
import type { CompetencyMastery } from '@/types';

/**
 * Competency mastery chart and table, with the learners below the threshold.
 */
export function CompetencyMasteryCard({
    competencies,
    threshold,
    title = 'Competency mastery',
    showLearners = true,
}: {
    competencies: CompetencyMastery[];
    threshold: number;
    title?: string;
    /** List the learners below the threshold; off for a single learner's report. */
    showLearners?: boolean;
}) {
    const leastMastered = competencies.filter(
        (competency) => competency.is_least_mastered,
    );

    return (
        <Card>
            <CardHeader>
                <CardTitle>{title}</CardTitle>
                <CardDescription>
                    Share of correct answers on the items tagged with each
                    competency, weakest first. Competencies below {threshold}%
                    are least mastered
                    {competencies.length > 0 &&
                        ` (${leastMastered.length} of ${competencies.length}).`}
                </CardDescription>
            </CardHeader>
            <CardContent className="grid gap-6">
                {competencies.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        No items have been tagged with a competency yet, or no
                        per-item results have been recorded.
                    </p>
                ) : (
                    <>
                        <div className="break-inside-avoid">
                            <SimpleBarChart
                                data={competencies.map((competency) => ({
                                    code: competency.code,
                                    mastery: competency.mastery,
                                }))}
                                categoryKey="code"
                                valueKey="mastery"
                                valueLabel="Mastery"
                                orientation="horizontal"
                                threshold={threshold}
                                height={160}
                            />
                        </div>
                        <DataTable>
                            <thead>
                                <tr>
                                    <Th>Competency</Th>
                                    <Th className="text-right">Items</Th>
                                    <Th>Mastery</Th>
                                    {showLearners && (
                                        <Th>Learners below {threshold}%</Th>
                                    )}
                                </tr>
                            </thead>
                            <tbody>
                                {competencies.map((competency) => (
                                    <tr key={competency.id}>
                                        <Td className="max-w-md">
                                            <p className="font-medium">
                                                {competency.code}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                {competency.description}
                                            </p>
                                        </Td>
                                        <Td className="text-right tabular-nums">
                                            {competency.items}
                                        </Td>
                                        <Td>
                                            <div className="grid gap-1">
                                                <MasteryBadge
                                                    percentage={
                                                        competency.mastery
                                                    }
                                                    threshold={threshold}
                                                />
                                                <span className="text-xs text-muted-foreground">
                                                    {competency.mastery_level}
                                                </span>
                                            </div>
                                        </Td>
                                        {showLearners && (
                                            <Td className="max-w-sm text-sm">
                                                <LearnersBelow
                                                    learners={
                                                        competency.learners_below
                                                    }
                                                    assessed={
                                                        competency.learners_assessed
                                                    }
                                                />
                                            </Td>
                                        )}
                                    </tr>
                                ))}
                            </tbody>
                        </DataTable>
                    </>
                )}
            </CardContent>
        </Card>
    );
}

function LearnersBelow({
    learners,
    assessed,
}: {
    learners: CompetencyMastery['learners_below'];
    assessed: number;
}) {
    if (learners.length === 0) {
        return <span className="text-muted-foreground">None</span>;
    }

    return (
        <details>
            <summary className="cursor-pointer">
                {learners.length} of {assessed} learners
            </summary>
            <ul className="mt-2 grid gap-0.5 text-xs">
                {learners.map((learner) => (
                    <li key={learner.id} className="flex justify-between gap-4">
                        <Link
                            href={analytics.learners.show(learner.id)}
                            className="hover:underline"
                        >
                            {learner.name}
                        </Link>
                        <span className="text-muted-foreground tabular-nums">
                            {learner.percentage}%
                        </span>
                    </li>
                ))}
            </ul>
        </details>
    );
}
