import { Form, Head } from '@inertiajs/react';
import { Download, Upload } from 'lucide-react';
import InputError from '@/components/input-error';
import { PageHeader } from '@/components/page-header';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import learnerRoutes from '@/routes/learners';

type ImportResult = {
    created: number;
    updated: number;
    errors: Array<{ row: number; messages: string[] }>;
};

type Props = {
    columns: string[];
    requiredColumns: string[];
    activeSchoolYear: string | null;
    result: ImportResult | null;
};

export default function LearnerImport({
    columns,
    requiredColumns,
    activeSchoolYear,
    result,
}: Props) {
    return (
        <>
            <Head title="Import / Export Learners" />
            <div className="flex max-w-4xl flex-1 flex-col gap-6 p-4">
                <PageHeader
                    title="Import / Export Learners"
                    description={`Import authorized learner records into the active school year (${activeSchoolYear ?? 'none set'}). Learners are matched by LRN, so re-importing updates existing records.`}
                    actions={
                        <Button variant="outline" asChild>
                            <a href={learnerRoutes.export.url()}>
                                <Download /> Export all learners
                            </a>
                        </Button>
                    }
                />

                {result && (
                    <Alert
                        variant={
                            result.errors.length > 0 ? 'destructive' : 'default'
                        }
                    >
                        <AlertTitle>
                            Import finished: {result.created} created,{' '}
                            {result.updated} updated
                            {result.errors.length > 0 &&
                                `, ${result.errors.length} rows skipped`}
                        </AlertTitle>
                        {result.errors.length > 0 && (
                            <AlertDescription>
                                <ul className="mt-2 max-h-64 list-inside list-disc overflow-y-auto">
                                    {result.errors.map((error) => (
                                        <li key={error.row}>
                                            Row {error.row}:{' '}
                                            {error.messages.join(' ')}
                                        </li>
                                    ))}
                                </ul>
                            </AlertDescription>
                        )}
                    </Alert>
                )}

                <Card>
                    <CardHeader>
                        <CardTitle>Upload CSV file</CardTitle>
                    </CardHeader>
                    <CardContent className="grid gap-4">
                        <Form
                            {...learnerRoutes.import.store.form()}
                            resetOnSuccess
                            className="flex flex-wrap items-start gap-2"
                        >
                            {({ processing, errors, progress }) => (
                                <>
                                    <div className="grid gap-2">
                                        <Input
                                            type="file"
                                            name="file"
                                            accept=".csv,text/csv"
                                            required
                                            className="max-w-sm"
                                        />
                                        <InputError message={errors.file} />
                                        {progress && (
                                            <progress
                                                value={progress.percentage}
                                                max="100"
                                            />
                                        )}
                                    </div>
                                    <Button
                                        type="submit"
                                        disabled={
                                            processing || !activeSchoolYear
                                        }
                                    >
                                        {processing ? <Spinner /> : <Upload />}
                                        Import
                                    </Button>
                                </>
                            )}
                        </Form>

                        <div className="text-sm text-muted-foreground">
                            <p>
                                Columns:{' '}
                                <code className="text-xs">
                                    {columns.join(', ')}
                                </code>
                            </p>
                            <p className="mt-1">
                                Required:{' '}
                                <code className="text-xs">
                                    {requiredColumns.join(', ')}
                                </code>
                                . <code>sex</code> is male/female,{' '}
                                <code>grade_level</code> is a number (7–12), and{' '}
                                <code>section</code> must match an existing
                                section name.
                            </p>
                        </div>

                        <Button variant="link" className="w-fit px-0" asChild>
                            <a href={learnerRoutes.import.template.url()}>
                                <Download /> Download CSV template
                            </a>
                        </Button>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

LearnerImport.layout = {
    breadcrumbs: [
        { title: 'Learner Profiles', href: learnerRoutes.index() },
        { title: 'Import / Export', href: learnerRoutes.import() },
    ],
};
