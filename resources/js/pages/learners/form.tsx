import { Form, Head, Link } from '@inertiajs/react';
import { Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { NativeSelect } from '@/components/native-select';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { titleCase } from '@/lib/format';
import learnerRoutes from '@/routes/learners';
import type { Option } from '@/types';

type Guardian = {
    id?: number;
    key: string;
    name: string;
    relationship: string;
    mobile_number: string | null;
    sms_consent: boolean;
    is_verified: boolean;
};

type EditableLearner = {
    id: number;
    lrn: string;
    last_name: string;
    first_name: string;
    middle_name: string | null;
    extension_name: string | null;
    sex: string;
    birthdate: string | null;
    address: string | null;
    status: string;
    section_id: number | null;
    guardians: Omit<Guardian, 'key'>[];
};

type Props = {
    learner: EditableLearner | null;
    sections: Option[];
    statuses: string[];
    sexes: string[];
};

let guardianKey = 0;

function newGuardian(): Guardian {
    return {
        key: `new-${guardianKey++}`,
        name: '',
        relationship: 'Mother',
        mobile_number: '',
        sms_consent: true,
        is_verified: false,
    };
}

export default function LearnerForm({
    learner,
    sections,
    statuses,
    sexes,
}: Props) {
    const isEditing = learner !== null;
    const form = isEditing
        ? learnerRoutes.update.form(learner.id)
        : learnerRoutes.store.form();

    const [guardians, setGuardians] = useState<Guardian[]>(() =>
        learner && learner.guardians.length > 0
            ? learner.guardians.map((guardian) => ({
                  ...guardian,
                  key: `existing-${guardian.id}`,
              }))
            : [newGuardian()],
    );

    return (
        <>
            <Head title={isEditing ? 'Edit learner' : 'New learner'} />
            <div className="flex max-w-4xl flex-1 flex-col gap-6 p-4">
                <PageHeader
                    title={
                        isEditing
                            ? 'Edit learner profile'
                            : 'New learner profile'
                    }
                    description="Encode only information from authorized school records."
                />

                <Form {...form} className="grid gap-6">
                    {({ processing, errors }) => (
                        <>
                            <Card>
                                <CardHeader>
                                    <CardTitle>Learner information</CardTitle>
                                </CardHeader>
                                <CardContent className="grid gap-4 sm:grid-cols-2">
                                    <div className="grid gap-2">
                                        <Label htmlFor="lrn">
                                            Learner Reference Number (LRN)
                                        </Label>
                                        <Input
                                            id="lrn"
                                            name="lrn"
                                            inputMode="numeric"
                                            maxLength={12}
                                            defaultValue={learner?.lrn}
                                            required
                                        />
                                        <InputError message={errors.lrn} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="section_id">
                                            Grade & section
                                        </Label>
                                        <NativeSelect
                                            id="section_id"
                                            name="section_id"
                                            defaultValue={
                                                learner?.section_id ?? ''
                                            }
                                            required={!isEditing}
                                        >
                                            <option value="">
                                                {isEditing
                                                    ? 'Keep current section'
                                                    : 'Select section'}
                                            </option>
                                            {sections.map((section) => (
                                                <option
                                                    key={section.id}
                                                    value={section.id}
                                                >
                                                    {section.name}
                                                </option>
                                            ))}
                                        </NativeSelect>
                                        <InputError
                                            message={errors.section_id}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="last_name">
                                            Last name
                                        </Label>
                                        <Input
                                            id="last_name"
                                            name="last_name"
                                            defaultValue={learner?.last_name}
                                            required
                                        />
                                        <InputError
                                            message={errors.last_name}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="first_name">
                                            First name
                                        </Label>
                                        <Input
                                            id="first_name"
                                            name="first_name"
                                            defaultValue={learner?.first_name}
                                            required
                                        />
                                        <InputError
                                            message={errors.first_name}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="middle_name">
                                            Middle name
                                        </Label>
                                        <Input
                                            id="middle_name"
                                            name="middle_name"
                                            defaultValue={
                                                learner?.middle_name ?? ''
                                            }
                                        />
                                        <InputError
                                            message={errors.middle_name}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="extension_name">
                                            Extension (Jr., III)
                                        </Label>
                                        <Input
                                            id="extension_name"
                                            name="extension_name"
                                            defaultValue={
                                                learner?.extension_name ?? ''
                                            }
                                        />
                                        <InputError
                                            message={errors.extension_name}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="sex">Sex</Label>
                                        <NativeSelect
                                            id="sex"
                                            name="sex"
                                            defaultValue={learner?.sex ?? ''}
                                            required
                                        >
                                            <option value="" disabled>
                                                Select
                                            </option>
                                            {sexes.map((sex) => (
                                                <option key={sex} value={sex}>
                                                    {titleCase(sex)}
                                                </option>
                                            ))}
                                        </NativeSelect>
                                        <InputError message={errors.sex} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="birthdate">
                                            Birthdate
                                        </Label>
                                        <Input
                                            id="birthdate"
                                            name="birthdate"
                                            type="date"
                                            defaultValue={
                                                learner?.birthdate ?? ''
                                            }
                                        />
                                        <InputError
                                            message={errors.birthdate}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="status">Status</Label>
                                        <NativeSelect
                                            id="status"
                                            name="status"
                                            defaultValue={
                                                learner?.status ?? 'active'
                                            }
                                        >
                                            {statuses.map((status) => (
                                                <option
                                                    key={status}
                                                    value={status}
                                                >
                                                    {titleCase(status)}
                                                </option>
                                            ))}
                                        </NativeSelect>
                                        <InputError message={errors.status} />
                                    </div>
                                    <div className="grid gap-2 sm:col-span-2">
                                        <Label htmlFor="address">Address</Label>
                                        <Input
                                            id="address"
                                            name="address"
                                            defaultValue={
                                                learner?.address ?? ''
                                            }
                                        />
                                        <InputError message={errors.address} />
                                    </div>
                                </CardContent>
                            </Card>

                            <Card>
                                <CardHeader className="flex flex-row items-center justify-between">
                                    <CardTitle>Parents / guardians</CardTitle>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        disabled={guardians.length >= 3}
                                        onClick={() =>
                                            setGuardians([
                                                ...guardians,
                                                newGuardian(),
                                            ])
                                        }
                                    >
                                        <Plus /> Add guardian
                                    </Button>
                                </CardHeader>
                                <CardContent className="grid gap-4">
                                    <p className="text-sm text-muted-foreground">
                                        Parent notifications are sent only to
                                        numbers with recorded SMS consent. The
                                        first guardian is the primary contact.
                                    </p>
                                    {guardians.map((guardian, index) => (
                                        <fieldset
                                            key={guardian.key}
                                            className="grid gap-4 rounded-md border p-4 sm:grid-cols-3"
                                        >
                                            {guardian.id && (
                                                <input
                                                    type="hidden"
                                                    name={`guardians[${index}][id]`}
                                                    value={guardian.id}
                                                />
                                            )}
                                            <div className="grid gap-2">
                                                <Label>Name</Label>
                                                <Input
                                                    name={`guardians[${index}][name]`}
                                                    defaultValue={guardian.name}
                                                    required
                                                />
                                                <InputError
                                                    message={
                                                        errors[
                                                            `guardians.${index}.name`
                                                        ]
                                                    }
                                                />
                                            </div>
                                            <div className="grid gap-2">
                                                <Label>Relationship</Label>
                                                <Input
                                                    name={`guardians[${index}][relationship]`}
                                                    defaultValue={
                                                        guardian.relationship
                                                    }
                                                    required
                                                />
                                                <InputError
                                                    message={
                                                        errors[
                                                            `guardians.${index}.relationship`
                                                        ]
                                                    }
                                                />
                                            </div>
                                            <div className="grid gap-2">
                                                <Label>Mobile number</Label>
                                                <Input
                                                    name={`guardians[${index}][mobile_number]`}
                                                    type="tel"
                                                    defaultValue={
                                                        guardian.mobile_number ??
                                                        ''
                                                    }
                                                    placeholder="09171234567"
                                                />
                                                <InputError
                                                    message={
                                                        errors[
                                                            `guardians.${index}.mobile_number`
                                                        ]
                                                    }
                                                />
                                            </div>
                                            <div className="flex flex-wrap items-center gap-4 sm:col-span-3">
                                                <label className="flex items-center gap-2 text-sm">
                                                    <input
                                                        type="checkbox"
                                                        name={`guardians[${index}][sms_consent]`}
                                                        value="1"
                                                        defaultChecked={
                                                            guardian.sms_consent
                                                        }
                                                    />
                                                    Consents to school SMS
                                                    notifications
                                                </label>
                                                <label className="flex items-center gap-2 text-sm">
                                                    <input
                                                        type="checkbox"
                                                        name={`guardians[${index}][is_verified]`}
                                                        value="1"
                                                        defaultChecked={
                                                            guardian.is_verified
                                                        }
                                                    />
                                                    Number verified
                                                </label>
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="sm"
                                                    className="ml-auto"
                                                    onClick={() =>
                                                        setGuardians(
                                                            guardians.filter(
                                                                (item) =>
                                                                    item.key !==
                                                                    guardian.key,
                                                            ),
                                                        )
                                                    }
                                                >
                                                    <Trash2 /> Remove
                                                </Button>
                                            </div>
                                        </fieldset>
                                    ))}
                                    <InputError message={errors.guardians} />
                                </CardContent>
                            </Card>

                            <div className="flex gap-2">
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    Save learner
                                </Button>
                                <Button variant="ghost" asChild>
                                    <Link
                                        href={
                                            isEditing
                                                ? learnerRoutes.show(learner.id)
                                                : learnerRoutes.index()
                                        }
                                    >
                                        Cancel
                                    </Link>
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

LearnerForm.layout = {
    breadcrumbs: [{ title: 'Learner Profiles', href: learnerRoutes.index() }],
};
