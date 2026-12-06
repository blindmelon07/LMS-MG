import { Form, Head, Link } from '@inertiajs/react';
import { Download } from 'lucide-react';
import { useState } from 'react';
import { CompetencyMasteryCard } from '@/components/competency-mastery-card';
import { NativeSelect } from '@/components/native-select';
import { PageHeader } from '@/components/page-header';
import { PrintButton } from '@/components/print-button';
import { Stat } from '@/components/stat';
import { Button } from '@/components/ui/button';
import analytics from '@/routes/analytics';
import assessmentRoutes from '@/routes/assessments';
import type { CompetencyMastery, Option } from '@/types';

type Filters = {
    learning_area_id: number | null;
    grade_level_id: number | null;
    section_id: number | null;
    quarter: number | null;
};

type Props = {
    filters: Filters;
    learningAreas: Option[];
    gradeLevels: Option[];
    sections: Array<Option & { grade_level_id: number }>;
    assessments: Array<{
        id: number;
        title: string;
        section: string;
        quarter: number;
        scheduled_on: string | null;
    }>;
    competencies: CompetencyMastery[];
    threshold: number;
};

export default function CompetencyAnalysis({
    filters,
    learningAreas,
    gradeLevels,
    sections,
    assessments,
    competencies,
    threshold,
}: Props) {
    const [gradeLevelId, setGradeLevelId] = useState(
        String(filters.grade_level_id ?? ''),
    );
    const query = Object.fromEntries(
        Object.entries(filters).filter(([, value]) => value !== null),
    );
    const leastMastered = competencies.filter(
        (competency) => competency.is_least_mastered,
    );
    const flaggedLearners = new Set(
        leastMastered.flatMap((competency) =>
            competency.learners_below.map((learner) => learner.id),
        ),
    );
    const learningArea = learningAreas.find(
        (area) => area.id === filters.learning_area_id,
    );
    const gradeLevel = gradeLevels.find(
        (grade) => grade.id === filters.grade_level_id,
    );
    const section = sections.find((option) => option.id === filters.section_id);

    return (
        <>
            <Head title="Competency analysis" />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <PageHeader
                    title="Competency analysis"
                    description={
                        learningArea && gradeLevel
                            ? `${learningArea.name} · ${section?.name ?? `${gradeLevel.name}, all sections`}${filters.quarter ? ` · Quarter ${filters.quarter}` : ''}`
                            : 'Mastery of learning competencies across published assessments.'
                    }
                    actions={
                        <>
                            <Button
                                variant="outline"
                                className="print:hidden"
                                asChild
                            >
                                <a
                                    href={analytics.competencies.export.url({
                                        query,
                                    })}
                                >
                                    <Download /> Export CSV
                                </a>
                            </Button>
                            <PrintButton />
                        </>
                    }
                />

                <Form
                    {...analytics.competencies.form()}
                    options={{ preserveState: true }}
                    className="flex flex-wrap gap-2 print:hidden"
                >
                    <NativeSelect
                        name="learning_area_id"
                        defaultValue={filters.learning_area_id ?? ''}
                        className="max-w-56"
                        aria-label="Learning area"
                    >
                        {learningAreas.map((area) => (
                            <option key={area.id} value={area.id}>
                                {area.name}
                            </option>
                        ))}
                    </NativeSelect>
                    <NativeSelect
                        name="grade_level_id"
                        value={gradeLevelId}
                        onChange={(event) =>
                            setGradeLevelId(event.target.value)
                        }
                        className="max-w-40"
                        aria-label="Grade level"
                    >
                        {gradeLevels.map((grade) => (
                            <option key={grade.id} value={grade.id}>
                                {grade.name}
                            </option>
                        ))}
                    </NativeSelect>
                    <NativeSelect
                        key={gradeLevelId}
                        name="section_id"
                        defaultValue={filters.section_id ?? ''}
                        className="max-w-56"
                        aria-label="Section"
                    >
                        <option value="">All sections</option>
                        {sections
                            .filter(
                                (option) =>
                                    String(option.grade_level_id) ===
                                    gradeLevelId,
                            )
                            .map((option) => (
                                <option key={option.id} value={option.id}>
                                    {option.name}
                                </option>
                            ))}
                    </NativeSelect>
                    <NativeSelect
                        name="quarter"
                        defaultValue={filters.quarter ?? ''}
                        className="max-w-36"
                        aria-label="Quarter"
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
                        label="Competencies analysed"
                        value={competencies.length}
                        hint={`From ${assessments.length} published assessment${assessments.length === 1 ? '' : 's'}`}
                    />
                    <Stat
                        label={`Least mastered (below ${threshold}%)`}
                        value={leastMastered.length}
                    />
                    <Stat
                        label="Learners below threshold"
                        value={flaggedLearners.size}
                        hint="In at least one least-mastered competency"
                    />
                </div>

                {assessments.length === 0 ? (
                    <p className="rounded-lg border bg-muted/40 px-4 py-6 text-center text-sm text-muted-foreground">
                        No published assessments with per-item results match
                        these filters.
                    </p>
                ) : (
                    <>
                        <CompetencyMasteryCard
                            competencies={competencies}
                            threshold={threshold}
                        />

                        <div className="text-sm">
                            <p className="mb-2 font-medium">
                                Assessments included
                            </p>
                            <ul className="grid gap-1 text-muted-foreground sm:grid-cols-2">
                                {assessments.map((assessment) => (
                                    <li key={assessment.id}>
                                        <Link
                                            href={assessmentRoutes.analysis(
                                                assessment.id,
                                            )}
                                            className="hover:text-foreground hover:underline"
                                        >
                                            {assessment.title}
                                        </Link>{' '}
                                        · {assessment.section} · Q
                                        {assessment.quarter}
                                        {assessment.scheduled_on &&
                                            ` · ${assessment.scheduled_on}`}
                                    </li>
                                ))}
                            </ul>
                        </div>
                    </>
                )}
            </div>
        </>
    );
}
