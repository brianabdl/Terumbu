import { Check, Circle, Dot, EyeOff, Hand, Lock } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import { useState } from 'react';
import PhotoViewer from '@/components/photo-viewer';
import StatusBadge from '@/components/status-badge';
import type { ProjectStatus } from '@/components/status-badge';
import { formatDate, formatDateTime } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { ProjectStage, StageStatusValue, StageUpdateItem } from '@/types';

const markers: Record<
    StageStatusValue,
    { icon: LucideIcon; className: string }
> = {
    pending: {
        icon: Circle,
        className: 'border border-line bg-paper text-ink',
    },
    in_progress: { icon: Dot, className: 'bg-progress-soft text-progress' },
    awaiting_approval: {
        icon: Hand,
        className: 'bg-waiting-soft text-waiting',
    },
    completed: { icon: Check, className: 'bg-success-soft text-success' },
};

const UPDATES_SHOWN = 2;

type StageTimelineProps = {
    stages: ProjectStage[];
    /** What the viewer can do on a stage, shown under its details. */
    actions?: (stage: ProjectStage) => ReactNode;
    /** Whether a stage lists its updates here; the tracker lists site updates apart. */
    showUpdates?: (stage: ProjectStage) => boolean;
    /** Studio buttons under one update: edit and hide (SIT-004, SIT-005). */
    updateActions?: (stage: ProjectStage, update: StageUpdateItem) => ReactNode;
};

/**
 * A project's stages as timeline steps (DESIGN.md §8): a status marker and
 * connector, the stage, its dates, what holds it back, and the notes and
 * photos posted on it. The studio passes its actions; the tracker will pass
 * the client's.
 */
export default function StageTimeline({
    stages,
    actions,
    showUpdates,
    updateActions,
}: StageTimelineProps) {
    return (
        <ol className="grid">
            {stages.map((stage, position) => (
                <StageStep
                    key={stage.id}
                    stage={stage}
                    last={position === stages.length - 1}
                    nextDone={stages[position + 1]?.status === 'completed'}
                    actions={actions?.(stage)}
                    showUpdates={showUpdates?.(stage) ?? true}
                    updateActions={updateActions}
                />
            ))}
        </ol>
    );
}

function badgeFor(stage: ProjectStage): {
    status: ProjectStatus;
    label?: string;
} {
    if (stage.status === 'completed') {
        return {
            status: 'done',
            label: stage.requiresApproval ? 'Disetujui klien' : 'Selesai',
        };
    }

    if (stage.status === 'in_progress' && stage.revisionNote) {
        return { status: 'revision-requested' };
    }

    return {
        pending: { status: 'not-started' as const },
        in_progress: { status: 'in-progress' as const },
        awaiting_approval: { status: 'awaiting-approval' as const },
    }[stage.status];
}

function StageStep({
    stage,
    last,
    nextDone,
    actions,
    showUpdates,
    updateActions,
}: {
    stage: ProjectStage;
    last: boolean;
    nextDone: boolean;
    actions: ReactNode;
    showUpdates: boolean;
    updateActions?: (stage: ProjectStage, update: StageUpdateItem) => ReactNode;
}) {
    const marker = markers[stage.status];
    const Icon = marker.icon;
    const badge = badgeFor(stage);

    const dates = [
        stage.dueDate &&
            stage.status !== 'completed' &&
            `Tenggat ${formatDate(stage.dueDate)}`,
        stage.latestUpdateOn &&
            `Kabar terakhir ${formatDate(stage.latestUpdateOn)}`,
        stage.startedAt && `Mulai ${formatDate(stage.startedAt)}`,
        stage.completedAt &&
            `${stage.requiresApproval ? 'Disetujui' : 'Selesai'} ${formatDate(stage.completedAt)}`,
    ].filter(Boolean);

    return (
        <li className="grid grid-cols-[2rem_minmax(0,1fr)] gap-4">
            <div className="flex flex-col items-center">
                <span
                    aria-hidden="true"
                    className={cn(
                        'flex size-8 shrink-0 items-center justify-center rounded-full',
                        marker.className,
                    )}
                >
                    <Icon className="size-4" />
                </span>
                {!last && (
                    <span
                        aria-hidden="true"
                        className={cn(
                            'w-0.5 flex-1',
                            stage.status === 'completed' && nextDone
                                ? 'bg-success'
                                : 'bg-line',
                        )}
                    />
                )}
            </div>

            <div
                className={cn(
                    'grid min-w-0 content-start gap-3',
                    !last && 'pb-10',
                )}
            >
                <div className="flex flex-wrap items-start justify-between gap-x-4 gap-y-2">
                    <div className="min-w-0">
                        <h3 className="font-semibold">
                            {stage.position}. {stage.name}
                        </h3>
                        <p className="text-small text-ink-muted">
                            {stage.kindLabel}
                            {stage.requiresApproval &&
                                ', perlu persetujuan klien'}
                        </p>
                    </div>
                    <span className="flex flex-wrap gap-1.5">
                        <StatusBadge
                            status={badge.status}
                            label={badge.label}
                        />
                        {stage.isOverdue && (
                            <StatusBadge status="late" label="Lewat tenggat" />
                        )}
                    </span>
                </div>

                {dates.length > 0 && (
                    <p className="text-small text-ink-muted tabular-nums">
                        {dates.join(', ')}
                    </p>
                )}

                {stage.blockedBy && (
                    <p className="flex items-start gap-2 text-small text-ink-muted">
                        <Lock
                            aria-hidden="true"
                            className="mt-0.5 size-4 shrink-0"
                        />
                        Bisa dimulai setelah &ldquo;{stage.blockedBy}&rdquo;
                        disetujui klien.
                    </p>
                )}

                {stage.revisionNote && (
                    <blockquote className="rounded-panel bg-danger-soft px-4 py-3 text-danger">
                        <p className="text-small font-semibold">
                            Klien minta revisi
                        </p>
                        <p className="mt-1 whitespace-pre-line text-ink">
                            {stage.revisionNote}
                        </p>
                    </blockquote>
                )}

                {actions}

                {showUpdates && stage.updates.length > 0 && (
                    <StageUpdates stage={stage} actions={updateActions} />
                )}
            </div>
        </li>
    );
}

export function StageUpdates({
    stage,
    actions,
    limit = UPDATES_SHOWN,
}: {
    stage: ProjectStage;
    actions?: (stage: ProjectStage, update: StageUpdateItem) => ReactNode;
    limit?: number;
}) {
    const [showAll, setShowAll] = useState(false);
    const shown = showAll ? stage.updates : stage.updates.slice(0, limit);
    const hidden = stage.updates.length - shown.length;

    return (
        <div className="grid gap-3">
            <ul className="grid gap-3">
                {shown.map((update) => (
                    <UpdateEntry
                        key={update.id}
                        update={update}
                        stageName={stage.name}
                        actions={actions?.(stage, update)}
                    />
                ))}
            </ul>
            {(hidden > 0 || showAll) && stage.updates.length > limit && (
                <button
                    type="button"
                    onClick={() => setShowAll(!showAll)}
                    className="w-fit text-small font-semibold text-ink-muted underline decoration-line-strong underline-offset-4 hover:text-ink"
                >
                    {showAll
                        ? 'Tampilkan kabar terbaru saja'
                        : `Lihat semua kabar (${stage.updates.length})`}
                </button>
            )}
        </div>
    );
}

function UpdateEntry({
    update,
    stageName,
    actions,
}: {
    update: StageUpdateItem;
    stageName: string;
    actions?: ReactNode;
}) {
    const [open, setOpen] = useState<number | null>(null);
    const [history, setHistory] = useState(false);
    const alt = update.note
        ? update.note.slice(0, 120)
        : `Foto kabar tahap ${stageName}`;

    return (
        <li
            className={cn(
                'grid gap-3 rounded-panel border border-line p-4',
                update.hidden ? 'bg-paper' : 'bg-white',
            )}
        >
            <p className="text-small text-ink-muted">
                <span className="font-semibold text-ink">
                    {update.authorName}
                </span>
                , {formatDate(update.happenedOn)}
                {update.editedAt && (
                    <span className="ml-2 rounded-full bg-paper px-2 py-0.5 font-semibold text-ink-muted ring-1 ring-line">
                        Diubah
                    </span>
                )}
            </p>
            {update.hidden && (
                <p className="flex items-start gap-2 text-small font-semibold text-ink-muted">
                    <EyeOff
                        aria-hidden="true"
                        className="mt-0.5 size-4 shrink-0"
                    />
                    Disembunyikan dari klien
                    {update.hidden.by && ` oleh ${update.hidden.by}`}
                    {update.hidden.reason && `: ${update.hidden.reason}`}
                </p>
            )}
            {update.note && (
                <p className="whitespace-pre-line">{update.note}</p>
            )}
            {update.photos.length > 0 && (
                <ul className="flex flex-wrap gap-2">
                    {update.photos.map((photo, index) => (
                        <li key={photo.id}>
                            <button
                                type="button"
                                onClick={() => setOpen(index)}
                                aria-label={`Buka foto ${index + 1} dari ${update.photos.length}`}
                                className="block overflow-hidden rounded-control focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-focus"
                            >
                                <img
                                    src={photo.thumbnailUrl}
                                    alt={alt}
                                    loading="lazy"
                                    className="size-18 bg-paper object-cover sm:size-20"
                                />
                            </button>
                        </li>
                    ))}
                </ul>
            )}
            {update.edits && update.edits.length > 0 && (
                <div className="grid gap-2">
                    <button
                        type="button"
                        onClick={() => setHistory(!history)}
                        aria-expanded={history}
                        className="w-fit text-small font-semibold text-ink-muted underline decoration-line-strong underline-offset-4"
                    >
                        Riwayat perubahan ({update.edits.length})
                    </button>
                    {history && (
                        <ul className="grid gap-2 text-small text-ink-muted">
                            {update.edits.map((edit) => (
                                <li
                                    key={edit.at}
                                    className="rounded-control bg-paper px-3 py-2"
                                >
                                    <span className="font-semibold text-ink">
                                        {edit.editor}
                                    </span>
                                    , {formatDateTime(edit.at)}
                                    {edit.previousNote && (
                                        <>
                                            {' '}
                                            Sebelumnya: &ldquo;
                                            {edit.previousNote}&rdquo;
                                        </>
                                    )}
                                    {edit.photosRemoved > 0 && (
                                        <> {edit.photosRemoved} foto dihapus.</>
                                    )}
                                </li>
                            ))}
                        </ul>
                    )}
                </div>
            )}
            {actions}
            <PhotoViewer
                photos={update.photos}
                index={open}
                onIndexChange={setOpen}
                alt={alt}
                title={`Kabar tahap ${stageName}, ${formatDate(update.happenedOn)}`}
            />
        </li>
    );
}
