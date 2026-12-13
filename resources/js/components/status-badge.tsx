import {
    Check,
    Circle,
    Clock,
    CornerUpLeft,
    Dot,
    Hand,
    Pause,
    X,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { cn } from '@/lib/utils';

export type ProjectStatus =
    | 'not-started'
    | 'in-progress'
    | 'awaiting-approval'
    | 'revision-requested'
    | 'done'
    | 'late'
    | 'on-hold'
    | 'cancelled';

/** Status map from DESIGN.md section 3: color always paired with an icon and a label. */
const statuses: Record<
    ProjectStatus,
    { label: string; className: string; icon: LucideIcon }
> = {
    'not-started': {
        label: 'Belum mulai',
        className: 'border border-line bg-paper text-ink',
        icon: Circle,
    },
    'in-progress': {
        label: 'Dikerjakan',
        className: 'bg-progress-soft text-progress',
        icon: Dot,
    },
    'awaiting-approval': {
        label: 'Menunggu persetujuan',
        className: 'bg-waiting-soft text-waiting',
        icon: Hand,
    },
    'revision-requested': {
        label: 'Revisi diminta',
        className: 'bg-danger-soft text-danger',
        icon: CornerUpLeft,
    },
    done: {
        label: 'Selesai',
        className: 'bg-success-soft text-success',
        icon: Check,
    },
    late: {
        label: 'Terlambat',
        className: 'bg-danger-soft text-danger',
        icon: Clock,
    },
    'on-hold': {
        label: 'Ditunda',
        className: 'border border-line bg-paper text-ink',
        icon: Pause,
    },
    cancelled: {
        label: 'Dibatalkan',
        className: 'bg-paper text-ink-muted line-through',
        icon: X,
    },
};

type StatusBadgeProps = {
    status: ProjectStatus;
    /** Overrides the default label, e.g. "Disetujui" or "Lunas" for done. */
    label?: string;
    className?: string;
};

export default function StatusBadge({
    status,
    label,
    className,
}: StatusBadgeProps) {
    const {
        label: defaultLabel,
        className: tone,
        icon: Icon,
    } = statuses[status];

    return (
        <span
            className={cn(
                'inline-flex shrink-0 items-center gap-1 rounded-full px-2.5 py-1 text-small font-semibold whitespace-nowrap',
                tone,
                className,
            )}
        >
            <Icon aria-hidden="true" className="size-4" strokeWidth={2.5} />
            {label ?? defaultLabel}
        </span>
    );
}
