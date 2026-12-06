import { Form } from '@inertiajs/react';
import type { FormComponentSlotProps } from '@inertiajs/core';
import type * as React from 'react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import type { RouteFormDefinition } from '@/wayfinder';

/**
 * A dialog wrapping an Inertia <Form> that closes itself on success.
 */
export function FormDialog({
    trigger,
    title,
    description,
    form,
    submitLabel = 'Save',
    children,
}: {
    trigger: React.ReactNode;
    title: string;
    description?: string;
    form: RouteFormDefinition<'post' | 'put' | 'patch'>;
    submitLabel?: string;
    children: (slot: FormComponentSlotProps) => React.ReactNode;
}) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>{trigger}</DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{title}</DialogTitle>
                    {description && (
                        <DialogDescription>{description}</DialogDescription>
                    )}
                </DialogHeader>
                <Form
                    {...form}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                    className="grid gap-4"
                >
                    {(slot) => (
                        <>
                            {children(slot)}
                            <DialogFooter>
                                <Button
                                    type="submit"
                                    disabled={slot.processing}
                                >
                                    {slot.processing && <Spinner />}
                                    {submitLabel}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
