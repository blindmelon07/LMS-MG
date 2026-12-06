import { Head, Link } from '@inertiajs/react';
import { ChartColumn, Pencil } from 'lucide-react';
import type { ReactNode } from 'react';
import { PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { titleCase } from '@/lib/format';
import analytics from '@/routes/analytics';
import learnerRoutes from '@/routes/learners';

type Props = {
    learner: {
        id: number;
        lrn: string;
        full_name: string;
        sex: string;
        status: string;
        birthdate: string | null;
        address: string | null;
        guardians: Array<{
            id: number;
            name: string;
            relationship: string;
            mobile_number: string | null;
            sms_consent: boolean;
            is_verified: boolean;
            is_primary: boolean;
        }>;
        enrollments: Array<{
            id: number;
            school_year: string;
            section: string;
        }>;
    };
    can: { update: boolean };
};

function Detail({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div>
            <dt className="text-sm text-muted-foreground">{label}</dt>
            <dd className="font-medium">{children}</dd>
        </div>
    );
}

export default function LearnerShow({ learner, can }: Props) {
    return (
        <>
            <Head title={learner.full_name} />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <PageHeader
                    title={learner.full_name}
                    description={`LRN ${learner.lrn}`}
                    actions={
                        <>
                            <Button variant="outline" asChild>
                                <Link
                                    href={analytics.learners.show(learner.id)}
                                >
                                    <ChartColumn /> Performance report
                                </Link>
                            </Button>
                            {can.update && (
                                <Button asChild>
                                    <Link href={learnerRoutes.edit(learner.id)}>
                                        <Pencil /> Edit profile
                                    </Link>
                                </Button>
                            )}
                        </>
                    }
                />

                <div className="grid gap-6 lg:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle>Profile</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <dl className="grid gap-4 sm:grid-cols-2">
                                <Detail label="Sex">
                                    {titleCase(learner.sex)}
                                </Detail>
                                <Detail label="Birthdate">
                                    {learner.birthdate ?? '—'}
                                </Detail>
                                <Detail label="Status">
                                    <Badge variant="secondary">
                                        {titleCase(learner.status)}
                                    </Badge>
                                </Detail>
                                <Detail label="Address">
                                    {learner.address ?? '—'}
                                </Detail>
                            </dl>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>Enrollment history</CardTitle>
                        </CardHeader>
                        <CardContent>
                            {learner.enrollments.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    Not enrolled in any section.
                                </p>
                            ) : (
                                <ul className="divide-y rounded-md border text-sm">
                                    {learner.enrollments.map((enrollment) => (
                                        <li
                                            key={enrollment.id}
                                            className="flex justify-between p-3"
                                        >
                                            <span className="text-muted-foreground">
                                                {enrollment.school_year}
                                            </span>
                                            <span className="font-medium">
                                                {enrollment.section}
                                            </span>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </CardContent>
                    </Card>

                    <Card className="lg:col-span-2">
                        <CardHeader>
                            <CardTitle>Parents / guardians</CardTitle>
                        </CardHeader>
                        <CardContent>
                            {learner.guardians.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    No guardian recorded.
                                </p>
                            ) : (
                                <ul className="grid gap-3 sm:grid-cols-2">
                                    {learner.guardians.map((guardian) => (
                                        <li
                                            key={guardian.id}
                                            className="rounded-md border p-3 text-sm"
                                        >
                                            <p className="font-medium">
                                                {guardian.name}{' '}
                                                <span className="text-muted-foreground">
                                                    ({guardian.relationship})
                                                </span>
                                            </p>
                                            <p className="text-muted-foreground">
                                                {guardian.mobile_number ??
                                                    'Contact number restricted'}
                                            </p>
                                            <div className="mt-2 flex flex-wrap gap-1">
                                                {guardian.is_primary && (
                                                    <Badge>Primary</Badge>
                                                )}
                                                <Badge
                                                    variant={
                                                        guardian.sms_consent
                                                            ? 'secondary'
                                                            : 'outline'
                                                    }
                                                >
                                                    {guardian.sms_consent
                                                        ? 'SMS consent given'
                                                        : 'No SMS consent'}
                                                </Badge>
                                                {guardian.is_verified && (
                                                    <Badge variant="secondary">
                                                        Verified number
                                                    </Badge>
                                                )}
                                            </div>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}

LearnerShow.layout = {
    breadcrumbs: [{ title: 'Learner Profiles', href: learnerRoutes.index() }],
};
