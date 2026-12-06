import { CircleCheck, TriangleAlert } from 'lucide-react';
import { Badge } from '@/components/ui/badge';

/**
 * A percentage with an icon and label telling whether it meets the mastery threshold.
 */
export function MasteryBadge({
    percentage,
    threshold,
}: {
    percentage: number;
    threshold: number;
}) {
    return percentage < threshold ? (
        <Badge variant="destructive">
            <TriangleAlert /> {percentage}% · Below
        </Badge>
    ) : (
        <Badge variant="secondary">
            <CircleCheck /> {percentage}% · Met
        </Badge>
    );
}
