import { Form, Head, Link } from '@inertiajs/react';
import { Download, Plus, Upload } from 'lucide-react';
import { DataTable, EmptyRow, Td, Th } from '@/components/data-table';
import { NativeSelect } from '@/components/native-select';
import { PageHeader } from '@/components/page-header';
import { Pagination } from '@/components/pagination';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { titleCase } from '@/lib/format';
import learnerRoutes from '@/routes/learners';
import type { Option, Paginated } from '@/types';

type LearnerRow = {
    id: number;
    lrn: string;
    full_name: string;
    sex: string;
    status: string;
    section: string | null;
};

type Filters = {
    search?: string;
    section_id?: string;
    status?: string;
};

type Props = {
    learners: Paginated<LearnerRow>;
    filters: Filters;
    sections: Option[];
    statuses: string[];
    can: { create: boolean; import: boolean };
};

export default function LearnersIndex({
    learners,
    filters,
    sections,
    statuses,
    can,
}: Props) {
    const exportQuery = Object.fromEntries(
        Object.entries(filters).filter(
            ([, value]) =>
                value !== null && value !== undefined && value !== '',
        ),
    );

    return (
        <>
            <Head title="Learner Profiles" />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <PageHeader
                    title="Learner Profiles"
                    description="Learner records for the active school year. LILA-HUB supplements, and does not replace, the official DepEd LIS."
                    actions={
                        <>
                            <Button variant="outline" asChild>
                                <a
                                    href={learnerRoutes.export.url({
                                        query: exportQuery,
                                    })}
                                >
                                    <Download /> Export CSV
                                </a>
                            </Button>
                            {can.import && (
                                <Button variant="outline" asChild>
                                    <Link href={learnerRoutes.import()}>
                                        <Upload /> Import
                                    </Link>
                                </Button>
                            )}
                            {can.create && (
                                <Button asChild>
                                    <Link href={learnerRoutes.create()}>
                                        <Plus /> New learner
                                    </Link>
                                </Button>
                            )}
                        </>
                    }
                />

                <Form
                    {...learnerRoutes.index.form()}
                    options={{ preserveState: true }}
                    className="flex flex-wrap gap-2"
                >
                    <Input
                        name="search"
                        defaultValue={filters.search ?? ''}
                        placeholder="Search LRN or name"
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
                        name="status"
                        defaultValue={filters.status ?? ''}
                        className="max-w-40"
                    >
                        <option value="">All statuses</option>
                        {statuses.map((status) => (
                            <option key={status} value={status}>
                                {titleCase(status)}
                            </option>
                        ))}
                    </NativeSelect>
                    <Button type="submit" variant="secondary">
                        Filter
                    </Button>
                </Form>

                <DataTable>
                    <thead>
                        <tr>
                            <Th>LRN</Th>
                            <Th>Name</Th>
                            <Th>Sex</Th>
                            <Th>Grade & section</Th>
                            <Th>Status</Th>
                        </tr>
                    </thead>
                    <tbody>
                        {learners.data.length === 0 && (
                            <EmptyRow colSpan={5}>No learners found.</EmptyRow>
                        )}
                        {learners.data.map((learner) => (
                            <tr key={learner.id} className="hover:bg-muted/30">
                                <Td className="font-mono text-xs">
                                    {learner.lrn}
                                </Td>
                                <Td>
                                    <Link
                                        href={learnerRoutes.show(learner.id)}
                                        className="font-medium hover:underline"
                                    >
                                        {learner.full_name}
                                    </Link>
                                </Td>
                                <Td>{titleCase(learner.sex)}</Td>
                                <Td>
                                    {learner.section ?? (
                                        <span className="text-muted-foreground">
                                            Not enrolled
                                        </span>
                                    )}
                                </Td>
                                <Td>
                                    <Badge
                                        variant={
                                            learner.status === 'active'
                                                ? 'secondary'
                                                : 'outline'
                                        }
                                    >
                                        {titleCase(learner.status)}
                                    </Badge>
                                </Td>
                            </tr>
                        ))}
                    </tbody>
                </DataTable>

                <Pagination paginator={learners} />
            </div>
        </>
    );
}

LearnersIndex.layout = {
    breadcrumbs: [{ title: 'Learner Profiles', href: learnerRoutes.index() }],
};
