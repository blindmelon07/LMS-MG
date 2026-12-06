import { Badge } from '@/components/ui/badge';

const LABELS: Record<string, string> = {
    draft: 'Draft',
    published: 'Published',
    closed: 'Closed',
};

export function AssessmentStatusBadge({ status }: { status: string }) {
    return (
        <Badge
            variant={
                status === 'published'
                    ? 'default'
                    : status === 'closed'
                      ? 'secondary'
                      : 'outline'
            }
        >
            {LABELS[status] ?? status}
        </Badge>
    );
}
