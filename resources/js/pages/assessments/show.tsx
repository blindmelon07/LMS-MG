import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    ChartColumn,
    ClipboardPen,
    Lock,
    Pencil,
    Send,
    Trash2,
    Undo2,
} from 'lucide-react';
import { useState } from 'react';
import { AssessmentStatusBadge } from '@/components/assessment-status-badge';
import { DataTable, EmptyRow, Td, Th } from '@/components/data-table';
import InputError from '@/components/input-error';
import { NativeSelect } from '@/components/native-select';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import assessmentRoutes from '@/routes/assessments';

type Item = { number: number; competency_id: number | null };

type Competency = {
    id: number;
    code: string;
    description: string;
    quarter: number;
};

type Props = {
    assessment: {
        id: number;
        title: string;
        description: string | null;
        type: string;
        section: string;
        learning_area: string;
        teacher: string;
        quarter: number;
        scheduled_on: string | null;
        total_items: number;
        records_item_responses: boolean;
        status: string;
        items: Item[];
    };
    competencies: Competency[];
    results: Array<{
        learner_id: number;
        learner: string;
        score: number;
        percentage: number;
    }>;
    summary: {
        enrolled: number;
        assessed: number;
        mean_score: number | null;
        mps: number | null;
        highest: number | null;
        lowest: number | null;
        untagged_items: number;
    };
    can: { update: boolean; close: boolean; reopen: boolean; delete: boolean };
};

function Stat({ label, value }: { label: string; value: string | number }) {
    return (
        <div className="rounded-xl border p-4">
            <p className="text-sm text-muted-foreground">{label}</p>
            <p className="mt-1 text-2xl font-semibold tabular-nums">{value}</p>
        </div>
    );
}

function ItemTagging({
    assessment,
    competencies,
    canUpdate,
}: {
    assessment: Props['assessment'];
    competencies: Competency[];
    canUpdate: boolean;
}) {
    const form = useForm<{ items: Item[] }>({ items: assessment.items });
    const [range, setRange] = useState({
        from: '1',
        to: String(assessment.total_items),
        competency: '',
    });

    function setCompetency(number: number, competencyId: string) {
        form.setData(
            'items',
            form.data.items.map((item) =>
                item.number === number
                    ? {
                          ...item,
                          competency_id: competencyId
                              ? Number(competencyId)
                              : null,
                      }
                    : item,
            ),
        );
    }

    function applyRange() {
        const from = Number(range.from);
        const to = Number(range.to);

        form.setData(
            'items',
            form.data.items.map((item) =>
                item.number >= from && item.number <= to
                    ? {
                          ...item,
                          competency_id: range.competency
                              ? Number(range.competency)
                              : null,
                      }
                    : item,
            ),
        );
    }

    function submit() {
        form.put(assessmentRoutes.items.update.url(assessment.id), {
            preserveScroll: true,
        });
    }

    const competencyLabel = (competency: Competency) =>
        `${competency.code} (Q${competency.quarter})`;

    return (
        <Card>
            <CardHeader>
                <CardTitle>Item to competency mapping</CardTitle>
                <CardDescription>
                    Tag each item with the competency it measures. This drives
                    the competency analysis and the detection of least-mastered
                    competencies.
                </CardDescription>
            </CardHeader>
            <CardContent className="grid gap-4">
                {competencies.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        No competencies exist yet for this learning area and
                        grade level. Add them under Learning Competencies.
                    </p>
                ) : (
                    <>
                        {canUpdate && (
                            <div className="flex flex-wrap items-end gap-2 rounded-md border bg-muted/30 p-3 text-sm">
                                <span className="self-center">Items</span>
                                <Input
                                    type="number"
                                    min={1}
                                    max={assessment.total_items}
                                    value={range.from}
                                    onChange={(event) =>
                                        setRange({
                                            ...range,
                                            from: event.target.value,
                                        })
                                    }
                                    className="w-20"
                                    aria-label="From item"
                                />
                                <span className="self-center">to</span>
                                <Input
                                    type="number"
                                    min={1}
                                    max={assessment.total_items}
                                    value={range.to}
                                    onChange={(event) =>
                                        setRange({
                                            ...range,
                                            to: event.target.value,
                                        })
                                    }
                                    className="w-20"
                                    aria-label="To item"
                                />
                                <NativeSelect
                                    value={range.competency}
                                    onChange={(event) =>
                                        setRange({
                                            ...range,
                                            competency: event.target.value,
                                        })
                                    }
                                    className="max-w-72"
                                    aria-label="Competency"
                                >
                                    <option value="">No competency</option>
                                    {competencies.map((competency) => (
                                        <option
                                            key={competency.id}
                                            value={competency.id}
                                        >
                                            {competencyLabel(competency)}
                                        </option>
                                    ))}
                                </NativeSelect>
                                <Button
                                    type="button"
                                    variant="secondary"
                                    onClick={applyRange}
                                >
                                    Apply to range
                                </Button>
                            </div>
                        )}

                        <div className="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                            {form.data.items.map((item) => (
                                <label
                                    key={item.number}
                                    className="flex items-center gap-2 text-sm"
                                >
                                    <span className="w-10 shrink-0 text-right font-mono text-muted-foreground">
                                        #{item.number}
                                    </span>
                                    <NativeSelect
                                        value={item.competency_id ?? ''}
                                        disabled={!canUpdate}
                                        onChange={(event) =>
                                            setCompetency(
                                                item.number,
                                                event.target.value,
                                            )
                                        }
                                    >
                                        <option value="">Not tagged</option>
                                        {competencies.map((competency) => (
                                            <option
                                                key={competency.id}
                                                value={competency.id}
                                                title={competency.description}
                                            >
                                                {competencyLabel(competency)}
                                            </option>
                                        ))}
                                    </NativeSelect>
                                </label>
                            ))}
                        </div>
                        <InputError message={Object.values(form.errors)[0]} />

                        {canUpdate && (
                            <Button
                                type="button"
                                className="w-fit"
                                onClick={submit}
                                disabled={form.processing || !form.isDirty}
                            >
                                {form.processing && <Spinner />}
                                Save competency tags
                            </Button>
                        )}
                    </>
                )}
            </CardContent>
        </Card>
    );
}

export default function AssessmentShow({
    assessment,
    competencies,
    results,
    summary,
    can,
}: Props) {
    function changeStatus(status: string, message: string) {
        if (confirm(message)) {
            router.patch(
                assessmentRoutes.status.update.url(assessment.id),
                { status },
                { preserveScroll: true },
            );
        }
    }

    function destroy() {
        if (confirm(`Delete "${assessment.title}"? This cannot be undone.`)) {
            router.delete(assessmentRoutes.destroy.url(assessment.id));
        }
    }

    return (
        <>
            <Head title={assessment.title} />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <PageHeader
                    title={assessment.title}
                    description={`${assessment.type} · ${assessment.section} · ${assessment.learning_area} · Quarter ${assessment.quarter}${assessment.scheduled_on ? ` · ${assessment.scheduled_on}` : ''} · ${assessment.teacher}`}
                    actions={
                        <>
                            <Button variant="outline" asChild>
                                <Link
                                    href={assessmentRoutes.analysis(
                                        assessment.id,
                                    )}
                                >
                                    <ChartColumn /> Analysis
                                </Link>
                            </Button>
                            {can.update && (
                                <Button asChild>
                                    <Link
                                        href={assessmentRoutes.scores.edit(
                                            assessment.id,
                                        )}
                                    >
                                        <ClipboardPen /> Encode scores
                                    </Link>
                                </Button>
                            )}
                            {can.update && (
                                <Button variant="outline" asChild>
                                    <Link
                                        href={assessmentRoutes.edit(
                                            assessment.id,
                                        )}
                                    >
                                        <Pencil /> Edit
                                    </Link>
                                </Button>
                            )}
                            {can.update && assessment.status === 'draft' && (
                                <Button
                                    variant="outline"
                                    onClick={() =>
                                        changeStatus(
                                            'published',
                                            'Publish this assessment? Its results will be included in the academic analytics.',
                                        )
                                    }
                                >
                                    <Send /> Publish
                                </Button>
                            )}
                            {can.close && assessment.status !== 'closed' && (
                                <Button
                                    variant="outline"
                                    onClick={() =>
                                        changeStatus(
                                            'closed',
                                            'Close this assessment? Results will be locked. Only an administrator can reopen it.',
                                        )
                                    }
                                >
                                    <Lock /> Close
                                </Button>
                            )}
                            {can.reopen && (
                                <Button
                                    variant="outline"
                                    onClick={() =>
                                        changeStatus(
                                            'published',
                                            'Reopen this assessment for editing?',
                                        )
                                    }
                                >
                                    <Undo2 /> Reopen
                                </Button>
                            )}
                            {can.delete && (
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    title="Delete"
                                    onClick={destroy}
                                >
                                    <Trash2 />
                                </Button>
                            )}
                        </>
                    }
                />

                <div className="flex items-center gap-2 text-sm">
                    Status: <AssessmentStatusBadge status={assessment.status} />
                    <span className="text-muted-foreground">
                        {assessment.records_item_responses
                            ? 'Item-level responses recorded'
                            : 'Total scores only'}
                    </span>
                </div>

                {assessment.description && (
                    <p className="max-w-3xl text-sm text-muted-foreground">
                        {assessment.description}
                    </p>
                )}

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <Stat
                        label="Learners assessed"
                        value={`${summary.assessed} / ${summary.enrolled}`}
                    />
                    <Stat
                        label="Mean score"
                        value={
                            summary.mean_score !== null
                                ? `${summary.mean_score} / ${assessment.total_items}`
                                : '—'
                        }
                    />
                    <Stat
                        label="Mean percentage score (MPS)"
                        value={
                            summary.mps !== null
                                ? `${summary.mps.toFixed(2)}%`
                                : '—'
                        }
                    />
                    <Stat
                        label="Highest / lowest"
                        value={
                            summary.highest !== null
                                ? `${summary.highest} / ${summary.lowest}`
                                : '—'
                        }
                    />
                </div>

                {summary.untagged_items > 0 && competencies.length > 0 && (
                    <p className="text-sm text-amber-700 dark:text-amber-400">
                        {summary.untagged_items} of {assessment.total_items}{' '}
                        items are not yet tagged with a competency.
                    </p>
                )}

                <ItemTagging
                    assessment={assessment}
                    competencies={competencies}
                    canUpdate={can.update}
                />

                <Card>
                    <CardHeader>
                        <CardTitle>Results</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <DataTable>
                            <thead>
                                <tr>
                                    <Th>Learner</Th>
                                    <Th className="text-right">Score</Th>
                                    <Th className="text-right">Percentage</Th>
                                </tr>
                            </thead>
                            <tbody>
                                {results.length === 0 && (
                                    <EmptyRow colSpan={3}>
                                        No scores recorded yet.
                                    </EmptyRow>
                                )}
                                {results.map((result) => (
                                    <tr key={result.learner_id}>
                                        <Td>{result.learner}</Td>
                                        <Td className="text-right tabular-nums">
                                            {result.score} /{' '}
                                            {assessment.total_items}
                                        </Td>
                                        <Td className="text-right tabular-nums">
                                            {result.percentage.toFixed(2)}%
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

AssessmentShow.layout = {
    breadcrumbs: [{ title: 'Assessments', href: assessmentRoutes.index() }],
};
