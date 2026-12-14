import { Head, Link, useForm, usePage } from '@inertiajs/react';
import {
    Box,
    Calculator,
    ChevronDown,
    ListOrdered,
    MessageSquarePlus,
    Wallet,
} from 'lucide-react';
import type { FormEvent, ReactNode } from 'react';
import { useState } from 'react';
import ActivityTimeline from '@/components/activity-timeline';
import ConfirmDialog from '@/components/confirm-dialog';
import InputError from '@/components/input-error';
import ProjectStatusBadge from '@/components/project-status-badge';
import ReasonDialog from '@/components/reason-dialog';
import ReefMeter from '@/components/reef-meter';
import RupiahInput from '@/components/rupiah-input';
import InstalmentList from '@/components/instalment-list';
import RecordPaymentDialog from '@/components/record-payment-dialog';
import ShareButton from '@/components/share-dialog';
import StageTimeline from '@/components/stage-timeline';
import EditUpdateDialog from '@/components/edit-update-dialog';
import StageUpdateDialog from '@/components/stage-update-dialog';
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
import { formatDate, formatRupiah, formatTimeAgo } from '@/lib/format';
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
import { edit as editCosts } from '@/routes/projects/costs';
import { edit as editPlan } from '@/routes/projects/payment-plan';
import { edit as editStages } from '@/routes/projects/stages';
import { cancel as cancelInstalment } from '@/routes/instalments';
import {
    store as storePayment,
    voidMethod as voidPayment,
} from '@/routes/payments';
import { complete, design, start, submit } from '@/routes/stages';
import {
    hide as hideUpdate,
    store as storeUpdate,
    update as updateUpdate,
} from '@/routes/stages/updates';
import { store as storeUpdatePhoto } from '@/routes/stages/updates/photos';
import type {
    Option,
    Paginated,
    ProjectDetail,
    InstalmentRow,
    PaymentSummary,
    ProjectStage,
    ShareMessage,
    StageUpdateItem,
    TimelineItem,
} from '@/types';

type Props = {
    project: ProjectDetail;
    stages: ProjectStage[];
    history: Paginated<TimelineItem>;
    historyCategories: Option[];
    historyCategory: string | null;
    types: Option[];
    can: {
        update: boolean;
        cancel: boolean;
        workOnStages: boolean;
        managePayments: boolean;
        recordPayments: boolean;
        moderateSiteUpdates: boolean;
    };
    maxPhotos: number;
    share: { number: string; messages: ShareMessage[] };
    payments: PaymentSummary;
    costs: {
        estimatedTotal: number;
        itemCount: number;
        visibilityLabel: string;
    };
    paymentMethods: Option[];
    today: string;
};

type StageAction = 'start' | 'complete' | 'submit';

const stageActions: Record<
    StageAction,
    {
        label: string;
        title: (stage: ProjectStage) => string;
        description: string;
        route: typeof start;
    }
> = {
    start: {
        label: 'Mulai tahap',
        title: (stage) => `Mulai tahap ${stage.name}?`,
        description:
            'Klien melihat tahap ini sedang dikerjakan, dan tercatat di riwayat proyek.',
        route: start,
    },
    complete: {
        label: 'Tandai selesai',
        title: (stage) => `Tandai ${stage.name} selesai?`,
        description:
            'Tahap yang sudah selesai tidak bisa dibuka lagi. Klien melihatnya di riwayat proyek.',
        route: complete,
    },
    submit: {
        label: 'Minta persetujuan klien',
        title: (stage) => `Minta persetujuan untuk ${stage.name}?`,
        description:
            'Klien menyetujui atau meminta revisi dari halaman proyeknya. Tahap berikutnya yang perlu persetujuan menunggu sampai tahap ini disetujui.',
        route: submit,
    },
};

/** The one thing the studio can move a stage on with, if any (STG-007). */
function nextActionFor(stage: ProjectStage): StageAction | null {
    if (stage.status === 'pending') {
        return stage.blockedBy ? null : 'start';
    }

    if (stage.status === 'in_progress') {
        if (!stage.requiresApproval) {
            return 'complete';
        }

        return stage.kind === 'design' ? null : 'submit';
    }

    return null;
}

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
    maxPhotos,
    share,
    payments,
    costs,
    paymentMethods,
    today,
}: Props) {
    const { currentTeam } = usePage().props;
    const route = {
        current_team: currentTeam?.slug ?? '',
        project: project.id,
    };
    const [dialog, setDialog] = useState<DialogName>(null);
    const close = (open: boolean) => !open && setDialog(null);

    const [stageDialog, setStageDialog] = useState<{
        stage: ProjectStage;
        action: StageAction;
    } | null>(null);
    const [updateStage, setUpdateStage] = useState<ProjectStage | null>(null);
    const [cancellingInstalment, setCancellingInstalment] = useState<
        number | null
    >(null);
    const [editingUpdate, setEditingUpdate] = useState<{
        stage: number;
        update: StageUpdateItem;
    } | null>(null);
    const [hidingUpdate, setHidingUpdate] = useState<{
        stage: number;
        update: number;
    } | null>(null);
    const [recording, setRecording] = useState<InstalmentRow | null>(null);
    const [voiding, setVoiding] = useState<{
        instalment: number;
        payment: number;
    } | null>(null);

    const currentStage = stages.find((stage) => stage.status !== 'completed');
    const running = project.status === 'active';
    const firstWithAction = running
        ? stages.find((stage) => nextActionFor(stage) !== null)
        : undefined;

    const renderStageActions = (stage: ProjectStage) => {
        if (!can.workOnStages) {
            return null;
        }

        const action = running ? nextActionFor(stage) : null;
        const hint =
            stage.status === 'awaiting_approval'
                ? 'Menunggu klien menyetujui dari halaman proyeknya.'
                : stage.status === 'in_progress' &&
                    stage.requiresApproval &&
                    stage.kind === 'design'
                  ? 'Kirim desain ke klien dari halaman desain tahap ini.'
                  : null;

        const siteNotStarted =
            stage.kind === 'construction' && stage.status === 'pending';
        const stageShares = share.messages.filter(
            (message) => message.stageId === stage.id,
        );

        return (
            <div className="grid gap-3">
                {hint && <p className="text-small text-ink-muted">{hint}</p>}
                {siteNotStarted && (
                    <p className="text-small text-ink-muted">
                        Mulai tahap ini dulu untuk menambah kabar lapangan.
                    </p>
                )}
                <div className="flex flex-wrap gap-2">
                    {action && (
                        <button
                            type="button"
                            onClick={() => setStageDialog({ stage, action })}
                            className={reefButton({
                                variant:
                                    stage.id === firstWithAction?.id
                                        ? 'primary'
                                        : 'outline',
                                size: 'sm',
                            })}
                        >
                            {stageActions[action].label}
                        </button>
                    )}
                    <button
                        type="button"
                        onClick={() => setUpdateStage(stage)}
                        disabled={siteNotStarted}
                        className={reefButton({
                            variant: 'outline',
                            size: 'sm',
                        })}
                    >
                        <MessageSquarePlus aria-hidden="true" />
                        Tambah kabar
                    </button>
                    {stage.kind === 'design' && (
                        <Link
                            href={design({ ...route, stage: stage.id })}
                            className={reefButton({
                                variant: 'outline',
                                size: 'sm',
                            })}
                        >
                            <Box aria-hidden="true" />
                            Buka desain
                        </Link>
                    )}
                    {stageShares.map((message) => (
                        <ShareButton
                            key={message.key}
                            message={message}
                            number={share.number}
                            route={route}
                        />
                    ))}
                </div>
            </div>
        );
    };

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
                    <p className="mt-2 text-small text-ink-muted">
                        {project.clientLastSeenAt
                            ? `Dilihat klien ${formatTimeAgo(project.clientLastSeenAt)}`
                            : 'Klien belum membuka proyek ini'}
                    </p>
                </div>

                <div className="flex flex-wrap items-center gap-2">
                    {share.messages
                        .filter(
                            (message) =>
                                message.stageId === null &&
                                message.instalmentId === undefined,
                        )
                        .map((message) => (
                            <ShareButton
                                key={message.key}
                                message={message}
                                number={share.number}
                                route={route}
                            />
                        ))}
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
                                    <MenuItem
                                        onSelect={() => setDialog('resume')}
                                    >
                                        Lanjutkan proyek
                                    </MenuItem>
                                ) : (
                                    <MenuItem
                                        onSelect={() => setDialog('hold')}
                                    >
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
                </div>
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
                <div className="mb-6 flex flex-wrap items-center justify-between gap-3">
                    <h2 id="stages-heading" className="text-heading font-bold">
                        Tahap
                    </h2>
                    {can.update && running && (
                        <Link
                            href={editStages(route)}
                            className={reefButton({
                                variant: 'outline',
                                size: 'sm',
                            })}
                        >
                            <ListOrdered aria-hidden="true" />
                            Atur tahap
                        </Link>
                    )}
                </div>
                <StageTimeline
                    stages={stages}
                    actions={renderStageActions}
                    updateActions={(stage, update) =>
                        update.canEdit ||
                        (can.moderateSiteUpdates && !update.hidden) ? (
                            <div className="flex flex-wrap gap-2">
                                {update.canEdit && (
                                    <button
                                        type="button"
                                        onClick={() =>
                                            setEditingUpdate({
                                                stage: stage.id,
                                                update,
                                            })
                                        }
                                        className={reefButton({
                                            variant: 'outline',
                                            size: 'sm',
                                        })}
                                    >
                                        Ubah
                                    </button>
                                )}
                                {can.moderateSiteUpdates && !update.hidden && (
                                    <button
                                        type="button"
                                        onClick={() =>
                                            setHidingUpdate({
                                                stage: stage.id,
                                                update: update.id,
                                            })
                                        }
                                        className={reefButton({
                                            variant: 'outline',
                                            size: 'sm',
                                        })}
                                    >
                                        Sembunyikan
                                    </button>
                                )}
                            </div>
                        ) : null
                    }
                />
            </section>

            <section aria-labelledby="payments-heading" className="mt-12">
                <div className="mb-6 flex flex-wrap items-center justify-between gap-3">
                    <h2
                        id="payments-heading"
                        className="text-heading font-bold"
                    >
                        Pembayaran
                    </h2>
                    {can.managePayments && (
                        <Link
                            href={editPlan(route)}
                            className={reefButton({
                                variant: 'outline',
                                size: 'sm',
                            })}
                        >
                            <Wallet aria-hidden="true" />
                            {payments.instalments.length === 0
                                ? 'Buat rencana pembayaran'
                                : 'Atur rencana'}
                        </Link>
                    )}
                </div>

                {payments.instalments.length === 0 ? (
                    <p className="rounded-panel border border-line bg-paper px-4 py-6 text-center text-ink-muted">
                        Belum ada rencana pembayaran. Bagi nilai proyek menjadi
                        termin yang terhubung ke tahap yang disetujui klien.
                    </p>
                ) : (
                    <div className="grid gap-4">
                        {payments.shortfall !== 0 && (
                            <p
                                role="status"
                                className="rounded-panel bg-waiting-soft px-4 py-3 font-semibold text-waiting"
                            >
                                Rencana belum seimbang:{' '}
                                {payments.shortfall > 0
                                    ? `kurang ${formatRupiah(payments.shortfall)}`
                                    : `lebih ${formatRupiah(-payments.shortfall)}`}{' '}
                                dari nilai proyek.
                            </p>
                        )}
                        <dl className="grid gap-px overflow-hidden rounded-panel border border-line bg-line sm:grid-cols-5">
                            {[
                                ['Nilai proyek', payments.value],
                                ['Total rencana', payments.planTotal],
                                ['Dibayar', payments.paid],
                                ['Jatuh tempo', payments.dueNow],
                                ['Sisa', payments.remaining],
                            ].map(([label, amount]) => (
                                <div key={label} className="bg-white p-4">
                                    <dt className="text-small text-ink-muted">
                                        {label}
                                    </dt>
                                    <dd className="mt-1 font-semibold tabular-nums">
                                        {formatRupiah(Number(amount))}
                                    </dd>
                                </div>
                            ))}
                        </dl>
                        <InstalmentList
                            instalments={payments.instalments}
                            actions={(instalment) => {
                                const reminder = share.messages.find(
                                    (message) =>
                                        message.instalmentId === instalment.id,
                                );
                                const canCancel =
                                    can.managePayments &&
                                    instalment.status !== 'cancelled' &&
                                    instalment.status !== 'paid' &&
                                    instalment.paid === 0;
                                const canRecord =
                                    can.recordPayments &&
                                    instalment.status !== 'cancelled' &&
                                    instalment.unpaid > 0;

                                return reminder || canCancel || canRecord ? (
                                    <div className="flex flex-wrap gap-2">
                                        {canRecord && (
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    setRecording(instalment)
                                                }
                                                className={reefButton({
                                                    size: 'sm',
                                                })}
                                            >
                                                Catat pembayaran
                                            </button>
                                        )}
                                        {reminder && (
                                            <ShareButton
                                                message={reminder}
                                                number={share.number}
                                                route={route}
                                            />
                                        )}
                                        {canCancel && (
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    setCancellingInstalment(
                                                        instalment.id,
                                                    )
                                                }
                                                className={reefButton({
                                                    variant: 'outline',
                                                    size: 'sm',
                                                })}
                                            >
                                                Batalkan termin
                                            </button>
                                        )}
                                    </div>
                                ) : null;
                            }}
                            paymentActions={(instalment, payment) =>
                                can.recordPayments &&
                                payment.voidedAt === null ? (
                                    <button
                                        type="button"
                                        onClick={() =>
                                            setVoiding({
                                                instalment: instalment.id,
                                                payment: payment.id,
                                            })
                                        }
                                        className="min-h-11 text-small font-semibold text-danger underline underline-offset-4"
                                    >
                                        Batalkan pembayaran
                                    </button>
                                ) : null
                            }
                        />
                    </div>
                )}
                <p className="mt-4 text-small text-ink-muted">
                    Terumbu hanya mencatat pembayaran. Uang tidak diproses di
                    aplikasi ini.
                </p>
            </section>

            <section aria-labelledby="costs-heading" className="mt-12">
                <div className="mb-6 flex flex-wrap items-center justify-between gap-3">
                    <h2 id="costs-heading" className="text-heading font-bold">
                        Biaya
                    </h2>
                    <Link
                        href={editCosts(route)}
                        className={reefButton({
                            variant: 'outline',
                            size: 'sm',
                        })}
                    >
                        <Calculator aria-hidden="true" />
                        {can.managePayments ? 'Atur biaya' : 'Lihat biaya'}
                    </Link>
                </div>
                <p className="rounded-panel border border-line bg-paper px-4 py-4">
                    {costs.itemCount === 0
                        ? 'Belum ada rincian biaya.'
                        : `${costs.itemCount} pekerjaan, total estimasi ${formatRupiah(costs.estimatedTotal)}. Klien melihat: ${costs.visibilityLabel.toLowerCase()}.`}
                </p>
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

            {recording && (
                <RecordPaymentDialog
                    label={recording.label}
                    unpaid={recording.unpaid}
                    today={today}
                    methods={paymentMethods}
                    action={storePayment({
                        ...route,
                        instalment: recording.id,
                    })}
                    onClose={() => setRecording(null)}
                />
            )}

            {voiding && (
                <ReasonDialog
                    open
                    onOpenChange={(open) => !open && setVoiding(null)}
                    title="Batalkan pembayaran ini?"
                    description="Pembayaran tetap terlihat, dicoret, dengan alasannya. Total dibayar berkurang sebesar jumlahnya."
                    confirmLabel="Batalkan pembayaran"
                    action={voidPayment({
                        ...route,
                        instalment: voiding.instalment,
                        payment: voiding.payment,
                    })}
                    danger
                />
            )}

            {cancellingInstalment !== null && (
                <ReasonDialog
                    open
                    onOpenChange={(open) =>
                        !open && setCancellingInstalment(null)
                    }
                    title="Batalkan termin ini?"
                    description="Klien membaca alasannya di riwayat. Setelah itu seimbangkan rencana supaya totalnya sama dengan nilai proyek."
                    confirmLabel="Batalkan termin"
                    action={cancelInstalment({
                        ...route,
                        instalment: cancellingInstalment,
                    })}
                    danger
                />
            )}

            {stageDialog && (
                <ConfirmDialog
                    open
                    onOpenChange={(open) => !open && setStageDialog(null)}
                    title={stageActions[stageDialog.action].title(
                        stageDialog.stage,
                    )}
                    description={stageActions[stageDialog.action].description}
                    confirmLabel={stageActions[stageDialog.action].label}
                    action={stageActions[stageDialog.action].route({
                        ...route,
                        stage: stageDialog.stage.id,
                    })}
                />
            )}

            {can.workOnStages && updateStage && (
                <StageUpdateDialog
                    stageName={updateStage.name}
                    isSite={updateStage.kind === 'construction'}
                    maxPhotos={maxPhotos}
                    today={today}
                    createUrl={
                        storeUpdate({ ...route, stage: updateStage.id }).url
                    }
                    photoUrl={(id) =>
                        storeUpdatePhoto({
                            ...route,
                            stage: updateStage.id,
                            update: id,
                        }).url
                    }
                    onClose={() => setUpdateStage(null)}
                />
            )}

            {editingUpdate && (
                <EditUpdateDialog
                    update={editingUpdate.update}
                    today={today}
                    action={updateUpdate({
                        ...route,
                        stage: editingUpdate.stage,
                        update: editingUpdate.update.id,
                    })}
                    onClose={() => setEditingUpdate(null)}
                />
            )}

            {hidingUpdate && (
                <ReasonDialog
                    open
                    onOpenChange={(open) => !open && setHidingUpdate(null)}
                    title="Sembunyikan kabar ini dari klien?"
                    description="Kabar hilang dari halaman klien, tetapi tetap ada di tampilan studio beserta alasannya."
                    confirmLabel="Sembunyikan kabar"
                    action={hideUpdate({
                        ...route,
                        stage: hidingUpdate.stage,
                        update: hidingUpdate.update,
                    })}
                    danger
                />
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
