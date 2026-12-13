import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { Check, ChevronDown, Circle, Dot, Hand } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { FormEvent, ReactNode } from 'react';
import { useState } from 'react';
import ActivityTimeline from '@/components/activity-timeline';
import ConfirmDialog from '@/components/confirm-dialog';
import InputError from '@/components/input-error';
import ProjectStatusBadge from '@/components/project-status-badge';
import ReasonDialog from '@/components/reason-dialog';
import ReefMeter from '@/components/reef-meter';
import RupiahInput from '@/components/rupiah-input';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Spinner } from '@/components/ui/spinner';
import { formatDate, formatRupiah } from '@/lib/format';
import { reefButton } from '@/lib/reef-button';
import { reefInput } from '@/lib/reef-input';
import { cn } from '@/lib/utils';
import {
    cancel,
    hold,
    index,
    resume,
    rotateCode,
    targetDate,
    update,
    value as changeValue,
} from '@/routes/projects';
import type {
    Option,
    Paginated,
    ProjectDetail,
    ProjectStage,
    StageStatusValue,
    TimelineItem,
} from '@/types';

type Props = {
    project: ProjectDetail;
    stages: ProjectStage[];
    history: Paginated<TimelineItem>;
    historyCategories: Option[];
    historyCategory: string | null;
    types: Option[];
    can: { update: boolean; cancel: boolean };
};

type DialogName =
    | 'details'
    | 'target'
    | 'value'
    | 'hold'
    | 'resume'
    | 'cancel'
    | 'code'
    | null;

/**
 * A project for the studio (PRJ-017): where it is and what is next first,
 * then its stages and its history. Design, payments, costs and site updates
 * join as their steps are built.
 */
export default function ProjectShow({
    project,
    stages,
    history,
    historyCategories,
    historyCategory,
    types,
    can,
}: Props) {
    const { currentTeam } = usePage().props;
    const route = {
        current_team: currentTeam?.slug ?? '',
        project: project.id,
    };
    const [dialog, setDialog] = useState<DialogName>(null);
    const close = (open: boolean) => !open && setDialog(null);

    const currentStage = stages.find((stage) => stage.status !== 'completed');

    return (
        <>
            <Head title={project.title} />

            <Link
                href={index({ current_team: route.current_team })}
                className="text-small font-semibold text-ink-muted underline decoration-line-strong underline-offset-4 hover:text-ink"
            >
                Semua proyek
            </Link>

            <header className="mt-4 flex flex-wrap items-start justify-between gap-4 border-b border-line pb-6">
                <div className="min-w-0">
                    <h1 className="text-heading font-bold md:text-title">
                        {project.title}
                    </h1>
                    <p className="mt-2 flex flex-wrap items-center gap-3">
                        <span className="text-small font-semibold tracking-[0.08em] tabular-nums">
                            {project.code}
                        </span>
                        <ProjectStatusBadge
                            status={project.status}
                            isLate={project.isLate}
                        />
                    </p>
                </div>

                {can.update && (
                    <DropdownMenu>
                        <DropdownMenuTrigger
                            className={reefButton({ variant: 'outline' })}
                        >
                            Ubah proyek
                            <ChevronDown aria-hidden="true" />
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end" className="w-60">
                            <MenuItem onSelect={() => setDialog('details')}>
                                Ubah detail
                            </MenuItem>
                            <MenuItem onSelect={() => setDialog('target')}>
                                Ubah target selesai
                            </MenuItem>
                            <MenuItem onSelect={() => setDialog('value')}>
                                Ubah nilai proyek
                            </MenuItem>
                            <MenuItem onSelect={() => setDialog('code')}>
                                Ganti kode proyek
                            </MenuItem>
                            <DropdownMenuSeparator className="bg-line" />
                            {project.status === 'on_hold' ? (
                                <MenuItem onSelect={() => setDialog('resume')}>
                                    Lanjutkan proyek
                                </MenuItem>
                            ) : (
                                <MenuItem onSelect={() => setDialog('hold')}>
                                    Tunda proyek
                                </MenuItem>
                            )}
                            {can.cancel && (
                                <MenuItem
                                    onSelect={() => setDialog('cancel')}
                                    danger
                                >
                                    Batalkan proyek
                                </MenuItem>
                            )}
                        </DropdownMenuContent>
                    </DropdownMenu>
                )}
            </header>

            <StatusBanner project={project} />

            <section aria-label="Kemajuan" className="mt-8 grid gap-3">
                <ReefMeter
                    done={project.progress.done}
                    total={project.progress.total}
                />
                {currentStage && project.status === 'active' && (
                    <p className="text-ink-muted">
                        Tahap {currentStage.position} dari {stages.length}:{' '}
                        <span className="font-semibold text-ink">
                            {currentStage.name}
                        </span>
                        , {currentStage.statusLabel.toLowerCase()}
                    </p>
                )}
            </section>

            <dl className="mt-8 grid gap-px overflow-hidden rounded-panel border border-line bg-line sm:grid-cols-2 lg:grid-cols-4">
                <Cell label="Klien">
                    {project.clientName}
                    <span className="block text-small font-normal text-ink-muted tabular-nums">
                        {project.clientWhatsapp}
                    </span>
                </Cell>
                <Cell label="Lokasi">
                    {project.address}
                    <span className="block text-small font-normal text-ink-muted">
                        {project.city}, {project.typeLabel}
                    </span>
                </Cell>
                <Cell label="Nilai proyek">
                    <span className="tabular-nums">
                        {formatRupiah(project.value)}
                    </span>
                </Cell>
                <Cell label="Jadwal">
                    <span className="tabular-nums">
                        {formatDate(project.startDate)} sampai{' '}
                        {formatDate(project.targetDate)}
                    </span>
                </Cell>
            </dl>

            <section aria-labelledby="stages-heading" className="mt-12">
                <h2 id="stages-heading" className="text-heading font-bold">
                    Tahap
                </h2>
                <ol className="mt-6 grid">
                    {stages.map((stage, position) => (
                        <StageStep
                            key={stage.id}
                            stage={stage}
                            last={position === stages.length - 1}
                            nextDone={
                                stages[position + 1]?.status === 'completed'
                            }
                        />
                    ))}
                </ol>
            </section>

            <section aria-labelledby="history-heading" className="mt-12">
                <h2
                    id="history-heading"
                    className="mb-6 text-heading font-bold"
                >
                    Riwayat
                </h2>
                <ActivityTimeline
                    history={history}
                    categories={historyCategories}
                    activeCategory={historyCategory}
                />
            </section>

            {can.update && (
                <>
                    <DetailsDialog
                        open={dialog === 'details'}
                        onOpenChange={close}
                        project={project}
                        types={types}
                        action={update(route)}
                    />
                    <ReasonDialog
                        open={dialog === 'target'}
                        onOpenChange={close}
                        title="Ubah target selesai"
                        description="Perubahan target tercatat di riwayat dan terlihat oleh klien."
                        confirmLabel="Simpan target baru"
                        action={targetDate(route)}
                        initial={{ target_date: project.targetDate }}
                        renderFields={({ data, setData, errors }) => (
                            <FieldBlock
                                id="new-target-date"
                                label="Target selesai baru"
                                error={errors.target_date}
                            >
                                <input
                                    id="new-target-date"
                                    type="date"
                                    min={project.startDate}
                                    value={String(data.target_date ?? '')}
                                    onChange={(event) =>
                                        setData(
                                            'target_date',
                                            event.target.value,
                                        )
                                    }
                                    required
                                    className={reefInput}
                                />
                            </FieldBlock>
                        )}
                    />
                    <ReasonDialog
                        open={dialog === 'value'}
                        onOpenChange={close}
                        title="Ubah nilai proyek"
                        description="Perubahan nilai tercatat di riwayat dan terlihat oleh klien."
                        confirmLabel="Simpan nilai baru"
                        action={changeValue(route)}
                        initial={{ value: project.value }}
                        renderFields={({ data, setData, errors }) => (
                            <FieldBlock
                                id="new-value"
                                label="Nilai proyek baru"
                                error={errors.value}
                            >
                                <RupiahInput
                                    id="new-value"
                                    value={
                                        data.value === null
                                            ? null
                                            : Number(data.value)
                                    }
                                    onChange={(amount) =>
                                        setData('value', amount)
                                    }
                                    invalid={Boolean(errors.value)}
                                />
                            </FieldBlock>
                        )}
                    />
                    <ReasonDialog
                        open={dialog === 'hold'}
                        onOpenChange={close}
                        title="Tunda proyek"
                        description="Selama ditunda, tahap tidak bisa dimulai. Target selesai tetap berjalan, jadi proyek bisa tercatat terlambat."
                        confirmLabel="Tunda proyek"
                        action={hold(route)}
                    />
                    <ConfirmDialog
                        open={dialog === 'resume'}
                        onOpenChange={close}
                        title="Lanjutkan proyek?"
                        description="Tahap bisa dimulai lagi dan klien melihat proyek berjalan kembali."
                        confirmLabel="Lanjutkan proyek"
                        action={resume(route)}
                    />
                    <ConfirmDialog
                        open={dialog === 'code'}
                        onOpenChange={close}
                        title="Ganti kode proyek?"
                        description={`Kode ${project.code} berhenti berlaku. Kirim kode baru ke klien supaya mereka bisa membuka proyeknya lagi.`}
                        confirmLabel="Ganti kode"
                        action={rotateCode(route)}
                    />
                </>
            )}

            {can.cancel && (
                <ReasonDialog
                    open={dialog === 'cancel'}
                    onOpenChange={close}
                    title="Batalkan proyek?"
                    description="Proyek yang dibatalkan tidak bisa diubah lagi. Riwayat, persetujuan dan pembayarannya tetap tersimpan."
                    confirmLabel="Batalkan proyek"
                    action={cancel(route)}
                    danger
                />
            )}
        </>
    );
}

function MenuItem({
    onSelect,
    danger = false,
    children,
}: {
    onSelect: () => void;
    danger?: boolean;
    children: ReactNode;
}) {
    return (
        <DropdownMenuItem
            onSelect={onSelect}
            className={cn(
                'min-h-11 cursor-pointer rounded-control',
                danger && 'text-danger focus:text-danger',
            )}
        >
            {children}
        </DropdownMenuItem>
    );
}

function StatusBanner({ project }: { project: ProjectDetail }) {
    const banner = {
        active: null,
        on_hold: `Proyek ditunda${project.statusReason ? `: ${project.statusReason}` : ''}`,
        completed: 'Proyek selesai',
        cancelled: `Proyek dibatalkan${project.statusReason ? `: ${project.statusReason}` : ''}`,
    }[project.status];

    if (!banner) {
        return null;
    }

    return (
        <p
            role="status"
            className={cn(
                'mt-6 rounded-panel border px-4 py-3 font-semibold',
                project.status === 'completed'
                    ? 'border-transparent bg-success-soft text-success'
                    : 'border-line bg-paper text-ink',
            )}
        >
            {banner}
        </p>
    );
}

function Cell({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div className="bg-white p-5">
            <dt className="text-small text-ink-muted">{label}</dt>
            <dd className="mt-1 font-semibold">{children}</dd>
        </div>
    );
}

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

/** A timeline step (DESIGN.md §8): status marker, connector, name, status. */
function StageStep({
    stage,
    last,
    nextDone,
}: {
    stage: ProjectStage;
    last: boolean;
    nextDone: boolean;
}) {
    const marker = markers[stage.status];
    const Icon = marker.icon;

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
            <div className={cn('min-w-0', !last && 'pb-6')}>
                <p className="font-semibold">
                    {stage.position}. {stage.name}
                </p>
                <p className="text-small text-ink-muted">
                    {stage.statusLabel}, {stage.kindLabel.toLowerCase()}
                    {stage.requiresApproval && ', perlu persetujuan klien'}
                    {stage.dueDate && `, tenggat ${formatDate(stage.dueDate)}`}
                </p>
            </div>
        </li>
    );
}

function FieldBlock({
    id,
    label,
    error,
    children,
}: {
    id: string;
    label: string;
    error?: string;
    children: ReactNode;
}) {
    return (
        <div className="grid gap-2">
            <label htmlFor={id} className="text-small font-semibold">
                {label}
            </label>
            {children}
            <InputError message={error} />
        </div>
    );
}

function DetailsDialog({
    open,
    onOpenChange,
    project,
    types,
    action,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    project: ProjectDetail;
    types: Option[];
    action: ReturnType<typeof update>;
}) {
    const form = useForm({
        title: project.title,
        type: project.type,
        address: project.address,
        city: project.city,
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.submit(action, {
            preserveScroll: true,
            onSuccess: () => onOpenChange(false),
        });
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <form onSubmit={submit} className="grid gap-6">
                    <DialogHeader>
                        <DialogTitle className="text-heading font-bold">
                            Ubah detail proyek
                        </DialogTitle>
                    </DialogHeader>

                    <FieldBlock
                        id="edit-title"
                        label="Nama proyek"
                        error={form.errors.title}
                    >
                        <input
                            id="edit-title"
                            value={form.data.title}
                            onChange={(event) =>
                                form.setData('title', event.target.value)
                            }
                            required
                            className={reefInput}
                        />
                    </FieldBlock>
                    <FieldBlock
                        id="edit-type"
                        label="Jenis pekerjaan"
                        error={form.errors.type}
                    >
                        <select
                            id="edit-type"
                            value={form.data.type}
                            onChange={(event) =>
                                form.setData('type', event.target.value)
                            }
                            className={reefInput}
                        >
                            {types.map((type) => (
                                <option key={type.value} value={type.value}>
                                    {type.label}
                                </option>
                            ))}
                        </select>
                    </FieldBlock>
                    <FieldBlock
                        id="edit-address"
                        label="Alamat lokasi"
                        error={form.errors.address}
                    >
                        <input
                            id="edit-address"
                            value={form.data.address}
                            onChange={(event) =>
                                form.setData('address', event.target.value)
                            }
                            required
                            className={reefInput}
                        />
                    </FieldBlock>
                    <FieldBlock
                        id="edit-city"
                        label="Kota"
                        error={form.errors.city}
                    >
                        <input
                            id="edit-city"
                            value={form.data.city}
                            onChange={(event) =>
                                form.setData('city', event.target.value)
                            }
                            required
                            className={reefInput}
                        />
                    </FieldBlock>

                    <DialogFooter className="gap-2">
                        <DialogClose asChild>
                            <button
                                type="button"
                                className={reefButton({ variant: 'outline' })}
                            >
                                Batal
                            </button>
                        </DialogClose>
                        <button
                            type="submit"
                            className={reefButton()}
                            disabled={form.processing}
                        >
                            {form.processing && <Spinner />}
                            Simpan proyek
                        </button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
