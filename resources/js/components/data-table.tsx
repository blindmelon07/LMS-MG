import type * as React from 'react';
import { cn } from '@/lib/utils';

/**
 * Minimal table primitives shared by LILA-HUB list pages.
 */
export function DataTable({
    className,
    children,
}: {
    className?: string;
    children: React.ReactNode;
}) {
    return (
        <div
            className={cn(
                'overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border',
                className,
            )}
        >
            <table className="w-full text-left text-sm">{children}</table>
        </div>
    );
}

export function Th({ className, ...props }: React.ComponentProps<'th'>) {
    return (
        <th
            className={cn(
                'border-b bg-muted/50 px-4 py-2.5 text-xs font-medium tracking-wide text-muted-foreground uppercase',
                className,
            )}
            {...props}
        />
    );
}

export function Td({ className, ...props }: React.ComponentProps<'td'>) {
    return (
        <td
            className={cn('border-b px-4 py-2.5 align-middle', className)}
            {...props}
        />
    );
}

export function EmptyRow({
    colSpan,
    children,
}: {
    colSpan: number;
    children: React.ReactNode;
}) {
    return (
        <tr>
            <td
                colSpan={colSpan}
                className="px-4 py-10 text-center text-sm text-muted-foreground"
            >
                {children}
            </td>
        </tr>
    );
}
