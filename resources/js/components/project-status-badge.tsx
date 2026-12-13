import StatusBadge from '@/components/status-badge';
import type { ProjectStatus } from '@/components/status-badge';
import type { ProjectStatusValue } from '@/types';

const badges: Record<
    ProjectStatusValue,
    { status: ProjectStatus; label?: string }
> = {
    active: { status: 'in-progress', label: 'Berjalan' },
    on_hold: { status: 'on-hold' },
    completed: { status: 'done', label: 'Selesai' },
    cancelled: { status: 'cancelled' },
};

/**
 * A project's status, plus *Terlambat* when it is past its target date
 * (PRJ-008, D-026). Always icon and words, never color alone.
 */
export default function ProjectStatusBadge({
    status,
    isLate,
}: {
    status: ProjectStatusValue;
    isLate: boolean;
}) {
    const badge = badges[status];

    return (
        <span className="flex flex-wrap gap-1.5">
            <StatusBadge status={badge.status} label={badge.label} />
            {isLate && <StatusBadge status="late" />}
        </span>
    );
}
