import { Form, Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { NativeSelect } from '@/components/native-select';
import { PageHeader } from '@/components/page-header';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import assessmentRoutes from '@/routes/assessments';
import type { ValueOption } from '@/types';

type ClassOption = {
    section_id: number;
    learning_area_id: number;
    label: string;
};

type EditableAssessment = {
    id: number;
    section_id: number;
    learning_area_id: number;
    quarter: number;
    type: string;
    title: string;
    description: string | null;
    scheduled_on: string | null;
    total_items: number;
    records_item_responses: boolean;
    has_results: boolean;
};

type Props = {
    assessment: EditableAssessment | null;
    classes: ClassOption[];
    types: ValueOption[];
};

export default function AssessmentForm({ assessment, classes, types }: Props) {
    const isEditing = assessment !== null;
    const locked = assessment?.has_results ?? false;
    const form = isEditing
        ? assessmentRoutes.update.form(assessment.id)
        : assessmentRoutes.store.form();

    const initialClass = assessment
        ? `${assessment.section_id}:${assessment.learning_area_id}`
        : classes[0]
          ? `${classes[0].section_id}:${classes[0].learning_area_id}`
          : '';
    const [selectedClass, setSelectedClass] = useState(initialClass);
    const [sectionId, learningAreaId] = selectedClass.split(':');

    const classMissing =
        assessment &&
        !classes.some(
            (option) =>
                `${option.section_id}:${option.learning_area_id}` ===
                initialClass,
        );

    return (
        <>
            <Head title={isEditing ? 'Edit assessment' : 'New assessment'} />
            <div className="flex max-w-3xl flex-1 flex-col gap-6 p-4">
                <PageHeader
                    title={isEditing ? 'Edit assessment' : 'New assessment'}
                    description="Set up a summative assessment or examination for one of your classes."
                />

                {classes.length === 0 && !isEditing && (
                    <Alert>
                        <AlertDescription>
                            You have no teaching assignments in the active
                            school year. Ask the administrator to assign you to
                            a section and learning area.
                        </AlertDescription>
                    </Alert>
                )}

                <Card>
                    <CardContent>
                        <Form {...form} className="grid gap-6">
                            {({ processing, errors }) => (
                                <>
                                    <input
                                        type="hidden"
                                        name="section_id"
                                        value={sectionId ?? ''}
                                    />
                                    <input
                                        type="hidden"
                                        name="learning_area_id"
                                        value={learningAreaId ?? ''}
                                    />

                                    <div className="grid gap-2">
                                        <Label htmlFor="class">
                                            Class (section and learning area)
                                        </Label>
                                        <NativeSelect
                                            id="class"
                                            value={selectedClass}
                                            disabled={locked}
                                            onChange={(event) =>
                                                setSelectedClass(
                                                    event.target.value,
                                                )
                                            }
                                            required
                                        >
                                            {classMissing && (
                                                <option value={initialClass}>
                                                    Current class
                                                </option>
                                            )}
                                            {classes.map((option) => (
                                                <option
                                                    key={`${option.section_id}:${option.learning_area_id}`}
                                                    value={`${option.section_id}:${option.learning_area_id}`}
                                                >
                                                    {option.label}
                                                </option>
                                            ))}
                                        </NativeSelect>
                                        <InputError
                                            message={
                                                errors.section_id ??
                                                errors.learning_area_id
                                            }
                                        />
                                    </div>

                                    <div className="grid gap-4 sm:grid-cols-3">
                                        <div className="grid gap-2">
                                            <Label htmlFor="type">Type</Label>
                                            <NativeSelect
                                                id="type"
                                                name="type"
                                                defaultValue={
                                                    assessment?.type ??
                                                    types[0]?.value
                                                }
                                            >
                                                {types.map((type) => (
                                                    <option
                                                        key={type.value}
                                                        value={type.value}
                                                    >
                                                        {type.label}
                                                    </option>
                                                ))}
                                            </NativeSelect>
                                            <InputError message={errors.type} />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="quarter">
                                                Quarter
                                            </Label>
                                            <NativeSelect
                                                id="quarter"
                                                name="quarter"
                                                defaultValue={
                                                    assessment?.quarter ?? 1
                                                }
                                            >
                                                {[1, 2, 3, 4].map((quarter) => (
                                                    <option
                                                        key={quarter}
                                                        value={quarter}
                                                    >
                                                        Quarter {quarter}
                                                    </option>
                                                ))}
                                            </NativeSelect>
                                            <InputError
                                                message={errors.quarter}
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="scheduled_on">
                                                Date
                                            </Label>
                                            <Input
                                                id="scheduled_on"
                                                name="scheduled_on"
                                                type="date"
                                                defaultValue={
                                                    assessment?.scheduled_on ??
                                                    ''
                                                }
                                            />
                                            <InputError
                                                message={errors.scheduled_on}
                                            />
                                        </div>
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="title">Title</Label>
                                        <Input
                                            id="title"
                                            name="title"
                                            defaultValue={assessment?.title}
                                            placeholder="e.g. Summative Test No. 1"
                                            required
                                        />
                                        <InputError message={errors.title} />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="description">
                                            Description (optional)
                                        </Label>
                                        <textarea
                                            id="description"
                                            name="description"
                                            defaultValue={
                                                assessment?.description ?? ''
                                            }
                                            rows={3}
                                            className="rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                        />
                                        <InputError
                                            message={errors.description}
                                        />
                                    </div>

                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <div className="grid gap-2">
                                            <Label htmlFor="total_items">
                                                Number of items
                                            </Label>
                                            <Input
                                                id="total_items"
                                                name="total_items"
                                                type="number"
                                                min={1}
                                                max={200}
                                                defaultValue={
                                                    assessment?.total_items ??
                                                    20
                                                }
                                                readOnly={locked}
                                                required
                                            />
                                            <InputError
                                                message={errors.total_items}
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label>Score recording</Label>
                                            <label className="flex items-start gap-2 text-sm">
                                                {locked && (
                                                    <input
                                                        type="hidden"
                                                        name="records_item_responses"
                                                        value={
                                                            assessment?.records_item_responses
                                                                ? '1'
                                                                : '0'
                                                        }
                                                    />
                                                )}
                                                <input
                                                    type="checkbox"
                                                    name={
                                                        locked
                                                            ? undefined
                                                            : 'records_item_responses'
                                                    }
                                                    value="1"
                                                    disabled={locked}
                                                    defaultChecked={
                                                        assessment?.records_item_responses ??
                                                        true
                                                    }
                                                    className="mt-0.5"
                                                />
                                                <span>
                                                    Record each learner's answer
                                                    per item
                                                    <span className="block text-muted-foreground">
                                                        Enables item analysis
                                                        and competency mastery.
                                                        Otherwise only total
                                                        scores are recorded.
                                                    </span>
                                                </span>
                                            </label>
                                            <InputError
                                                message={
                                                    errors.records_item_responses
                                                }
                                            />
                                        </div>
                                    </div>

                                    {locked && (
                                        <p className="text-sm text-muted-foreground">
                                            Scores have been recorded, so the
                                            class, number of items and recording
                                            mode can no longer be changed.
                                        </p>
                                    )}

                                    <div className="flex gap-2">
                                        <Button
                                            type="submit"
                                            disabled={
                                                processing ||
                                                (!isEditing &&
                                                    classes.length === 0)
                                            }
                                        >
                                            {processing && <Spinner />}
                                            {isEditing
                                                ? 'Save changes'
                                                : 'Create assessment'}
                                        </Button>
                                        <Button variant="ghost" asChild>
                                            <Link
                                                href={
                                                    isEditing
                                                        ? assessmentRoutes.show(
                                                              assessment.id,
                                                          )
                                                        : assessmentRoutes.index()
                                                }
                                            >
                                                Cancel
                                            </Link>
                                        </Button>
                                    </div>
                                </>
                            )}
                        </Form>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

AssessmentForm.layout = {
    breadcrumbs: [{ title: 'Assessments', href: assessmentRoutes.index() }],
};
