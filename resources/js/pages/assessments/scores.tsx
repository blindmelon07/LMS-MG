import { Head, Link, useForm } from '@inertiajs/react';
import type { KeyboardEvent } from 'react';
import InputError from '@/components/input-error';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { cn } from '@/lib/utils';
import assessmentRoutes from '@/routes/assessments';

type Row = {
    learner_id: number;
    name: string;
    score: number | string | null;
    absent: boolean;
    correct_items: number[];
};

type Props = {
    assessment: {
        id: number;
        title: string;
        section: string;
        learning_area: string;
        total_items: number;
        records_item_responses: boolean;
    };
    rows: Row[];
};

/**
 * Move focus between grid cells with the arrow keys (and Enter, which moves down).
 */
function handleGridKeys(event: KeyboardEvent<HTMLInputElement>) {
    const target = event.currentTarget;
    const row = Number(target.dataset.row);
    const column = Number(target.dataset.column);
    const moves: Record<string, [number, number]> = {
        ArrowUp: [-1, 0],
        ArrowDown: [1, 0],
        Enter: [1, 0],
        ArrowLeft: [0, -1],
        ArrowRight: [0, 1],
    };
    const move = moves[event.key];

    if (
        !move ||
        (target.type === 'number' &&
            (event.key === 'ArrowLeft' || event.key === 'ArrowRight'))
    ) {
        return;
    }

    const next = document.querySelector<HTMLInputElement>(
        `[data-row="${row + move[0]}"][data-column="${column + move[1]}"]`,
    );

    if (next) {
        event.preventDefault();
        next.focus();
        next.select?.();
    }
}

export default function AssessmentScores({ assessment, rows }: Props) {
    const form = useForm<{ scores: Row[] }>({
        scores: rows.map((row) => ({
            ...row,
            score: row.score ?? '',
            absent: assessment.records_item_responses ? row.absent : false,
        })),
    });
    const items = Array.from(
        { length: assessment.total_items },
        (_, index) => index + 1,
    );

    function updateRow(learnerId: number, changes: Partial<Row>) {
        form.setData(
            'scores',
            form.data.scores.map((row) =>
                row.learner_id === learnerId ? { ...row, ...changes } : row,
            ),
        );
    }

    function toggleItem(row: Row, item: number) {
        const correct = row.correct_items.includes(item)
            ? row.correct_items.filter((number) => number !== item)
            : [...row.correct_items, item];

        updateRow(row.learner_id, { correct_items: correct, absent: false });
    }

    function submit() {
        form.transform((data) => ({
            scores: data.scores.map((row) => ({
                learner_id: row.learner_id,
                score: row.score === '' ? null : row.score,
                absent: row.absent,
                correct_items: row.correct_items,
            })),
        }));
        form.put(assessmentRoutes.scores.update.url(assessment.id));
    }

    const recorded = form.data.scores.filter((row) =>
        assessment.records_item_responses
            ? !row.absent
            : row.score !== '' && row.score !== null,
    ).length;

    return (
        <>
            <Head title={`Encode scores · ${assessment.title}`} />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <PageHeader
                    title={`Encode scores: ${assessment.title}`}
                    description={`${assessment.section} · ${assessment.learning_area} · ${assessment.total_items} items. ${
                        assessment.records_item_responses
                            ? 'Tick the items each learner answered correctly. Mark learners who did not take the test as absent.'
                            : 'Enter each learner’s raw score. Leave blank for learners who did not take the test.'
                    } Use the arrow keys or Enter to move between cells.`}
                    actions={
                        <>
                            <Button variant="ghost" asChild>
                                <Link
                                    href={assessmentRoutes.show(assessment.id)}
                                >
                                    Cancel
                                </Link>
                            </Button>
                            <Button onClick={submit} disabled={form.processing}>
                                {form.processing && <Spinner />}
                                Save scores
                            </Button>
                        </>
                    }
                />

                {form.hasErrors && (
                    <div className="rounded-md border border-destructive/50 p-3 text-sm text-destructive">
                        {Object.entries(form.errors)
                            .slice(0, 5)
                            .map(([key, message]) => {
                                const rowIndex = Number(key.split('.')[1]);
                                const learner =
                                    form.data.scores[rowIndex]?.name;

                                return (
                                    <p key={key}>
                                        {learner ? `${learner}: ` : ''}
                                        {message}
                                    </p>
                                );
                            })}
                    </div>
                )}

                <p className="text-sm text-muted-foreground">
                    {recorded} of {form.data.scores.length} learners have
                    scores.
                </p>

                {form.data.scores.length === 0 && (
                    <p className="text-sm text-muted-foreground">
                        No learners are enrolled in this section.
                    </p>
                )}

                <div className="overflow-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                    <table className="text-sm">
                        <thead className="sticky top-0 z-10 bg-muted">
                            <tr>
                                <th className="sticky left-0 z-20 min-w-56 bg-muted px-3 py-2 text-left font-medium">
                                    Learner
                                </th>
                                {assessment.records_item_responses ? (
                                    <>
                                        <th className="px-2 py-2 font-medium">
                                            Absent
                                        </th>
                                        {items.map((item) => (
                                            <th
                                                key={item}
                                                className="w-8 px-1 py-2 text-center font-mono text-xs font-medium"
                                            >
                                                {item}
                                            </th>
                                        ))}
                                        <th className="px-3 py-2 text-right font-medium">
                                            Score
                                        </th>
                                    </>
                                ) : (
                                    <th className="px-3 py-2 text-left font-medium">
                                        Score (out of {assessment.total_items})
                                    </th>
                                )}
                            </tr>
                        </thead>
                        <tbody>
                            {form.data.scores.map((row, rowIndex) => (
                                <tr
                                    key={row.learner_id}
                                    className={cn(
                                        'border-t',
                                        row.absent && 'text-muted-foreground',
                                    )}
                                >
                                    <td className="sticky left-0 bg-background px-3 py-1.5 whitespace-nowrap">
                                        {row.name}
                                    </td>
                                    {assessment.records_item_responses ? (
                                        <>
                                            <td className="px-2 text-center">
                                                <input
                                                    type="checkbox"
                                                    checked={row.absent}
                                                    aria-label={`${row.name} absent`}
                                                    onChange={(event) =>
                                                        updateRow(
                                                            row.learner_id,
                                                            {
                                                                absent: event
                                                                    .target
                                                                    .checked,
                                                                correct_items:
                                                                    event.target
                                                                        .checked
                                                                        ? []
                                                                        : row.correct_items,
                                                            },
                                                        )
                                                    }
                                                />
                                            </td>
                                            {items.map((item) => (
                                                <td
                                                    key={item}
                                                    className="px-1 text-center"
                                                >
                                                    <input
                                                        type="checkbox"
                                                        data-row={rowIndex}
                                                        data-column={item}
                                                        aria-label={`${row.name} item ${item}`}
                                                        checked={row.correct_items.includes(
                                                            item,
                                                        )}
                                                        onChange={() =>
                                                            toggleItem(
                                                                row,
                                                                item,
                                                            )
                                                        }
                                                        onKeyDown={
                                                            handleGridKeys
                                                        }
                                                    />
                                                </td>
                                            ))}
                                            <td className="px-3 text-right font-medium tabular-nums">
                                                {row.absent
                                                    ? '—'
                                                    : row.correct_items.length}
                                            </td>
                                        </>
                                    ) : (
                                        <td className="px-3 py-1">
                                            <input
                                                type="number"
                                                min={0}
                                                max={assessment.total_items}
                                                step="0.5"
                                                data-row={rowIndex}
                                                data-column={0}
                                                aria-label={`${row.name} score`}
                                                value={row.score ?? ''}
                                                onChange={(event) =>
                                                    updateRow(row.learner_id, {
                                                        score: event.target
                                                            .value,
                                                    })
                                                }
                                                onKeyDown={handleGridKeys}
                                                className="h-8 w-24 rounded-md border border-input bg-transparent px-2 text-right tabular-nums outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                            />
                                        </td>
                                    )}
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>

                <InputError message={form.errors.scores} />

                <div>
                    <Button onClick={submit} disabled={form.processing}>
                        {form.processing && <Spinner />}
                        Save scores
                    </Button>
                </div>
            </div>
        </>
    );
}

AssessmentScores.layout = {
    breadcrumbs: [{ title: 'Assessments', href: assessmentRoutes.index() }],
};
