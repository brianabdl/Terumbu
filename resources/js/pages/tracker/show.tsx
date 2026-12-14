import { Head, Link } from '@inertiajs/react';
import { Box, Hand, LogOut, MessageCircle } from 'lucide-react';
import { useState } from 'react';
import ActivityTimeline from '@/components/activity-timeline';
import CostTable from '@/components/cost-table';
import InstalmentList from '@/components/instalment-list';
import DeviceProjectList from '@/components/device-project-list';
import type { DeviceProject } from '@/components/device-project-list';
import ReefMeter from '@/components/reef-meter';
import StageDecisionSheet from '@/components/stage-decision-sheet';
import StageTimeline, { StageUpdates } from '@/components/stage-timeline';
import StatusBadge from '@/components/status-badge';
import StudioMark from '@/components/studio-mark';
import { formatDate, formatRupiah } from '@/lib/format';
import { reefButton } from '@/lib/reef-button';
import { cn } from '@/lib/utils';
import { design, leave } from '@/routes/tracker';
import { approve, revision } from '@/routes/tracker/stages';
import type {
    Option,
    CostSummary,
    Paginated,
    PaymentSummary,
    ProjectStage,
    ProjectStatusValue,
    TimelineItem,
} from '@/types';

type NextAction =
    | { type: 'stage_approval'; stageId: number }
    | {
          type: 'instalment';
          status: 'due' | 'overdue';
          title: string;
          amount: string;
          dueDate: string | null;
      }
    | {
          type: 'design_review';
          stageId: number;
          title: string;
          posterUrl: string | null;
          rounds: string;
      };

type Props = {
    studio: { name: string; logoUrl: string | null; chatUrl: string | null };
    project: {
        code: string;
        title: string;
        status: ProjectStatusValue;
        statusReason: string | null;
        isLate: boolean;
        targetDate: string;
        progress: { done: number; total: number };
        statusLine: string;
    };
    client: { name: string; whatsapp: string };
    stages: ProjectStage[];
    payments: PaymentSummary;
    costs: CostSummary | null;
    nextAction: NextAction | null;
    history: Paginated<TimelineItem>;
    historyCategories: Option[];
    historyCategory: string | null;
    deviceProjects: DeviceProject[];
};

type Decision = { mode: 'approve' | 'revision'; stage: ProjectStage };

/**
 * The client's project (TRK-007, DESIGN.md §7): the studio leads, then where
 * the project is in one line, the one thing to do, the title block, the
 * stages and the history. Designed at 360px first; from 1024px the title
 * block, chat and session move to a right rail beside the work.
 */
export default function TrackerShow({
    studio,
    project,
    client,
    stages,
    payments,
    costs,
    nextAction,
    history,
    historyCategories,
    historyCategory,
    deviceProjects,
}: Props) {
    const [decision, setDecision] = useState<Decision | null>(null);
    const running = project.status === 'active';
    const siteStages = stages.filter(
        (stage) => stage.kind === 'construction' && stage.updates.length > 0,
    );
    const nextStage =
        nextAction?.type === 'stage_approval'
            ? stages.find((stage) => stage.id === nextAction.stageId)
            : undefined;

    const banner = {
        active: null,
        on_hold: `Proyek ditunda${project.statusReason ? `: ${project.statusReason}` : ''}`,
        completed: 'Proyek selesai',
        cancelled: `Proyek dibatalkan${project.statusReason ? `: ${project.statusReason}` : ''}`,
    }[project.status];

    const decide = (mode: Decision['mode'], stage: ProjectStage) =>
        setDecision({ mode, stage });

    // The next-action card already carries the first stage's buttons.
    const stageActions = (stage: ProjectStage) => {
        if (stage.kind === 'design' && stage.publishedVersions > 0) {
            return (
                <Link
                    href={design({ code: project.code, stage: stage.id })}
                    className={cn(
                        reefButton({ variant: 'outline', size: 'sm' }),
                        'w-fit',
                    )}
                >
                    <Box aria-hidden="true" />
                    Lihat desain
                </Link>
            );
        }

        return running &&
            stage.id !== nextStage?.id &&
            stage.status === 'awaiting_approval' &&
            stage.kind !== 'design' &&
            stage.approvalStatement ? (
            <DecisionButtons stage={stage} onDecide={decide} />
        ) : null;
    };

    return (
        <>
            <Head title={project.title} />

            <main className="mx-auto grid max-w-[480px] gap-4 px-3 pt-3 sm:px-5 sm:pt-10 md:max-w-[640px] lg:max-w-[1100px] lg:grid-cols-[minmax(0,1fr)_380px] lg:grid-rows-[auto_1fr] lg:items-start lg:gap-6">
                <article className="rounded-sheet border border-line bg-white p-5 sm:p-8 lg:col-start-2 lg:row-start-1 lg:p-6">
                    <header className="flex items-center gap-3 border-b border-line pb-5">
                        <StudioMark
                            name={studio.name}
                            logoUrl={studio.logoUrl}
                        />
                        <p className="min-w-0 truncate font-semibold">
                            {studio.name}
                        </p>
                    </header>

                    <h1 className="mt-6 text-heading font-bold">
                        {project.title}
                    </h1>
                    <p className="mt-1 text-small font-semibold tracking-[0.08em] tabular-nums">
                        {project.code}
                    </p>

                    <ReefMeter
                        done={project.progress.done}
                        total={project.progress.total}
                        className="mt-6"
                    />

                    <p className="mt-5 text-center font-semibold">
                        {project.statusLine}
                    </p>

                    {banner && (
                        <p
                            role="status"
                            className={cn(
                                'mt-5 rounded-panel border px-4 py-3 font-semibold',
                                project.status === 'completed'
                                    ? 'border-transparent bg-success-soft text-success'
                                    : 'border-line bg-paper',
                            )}
                        >
                            {banner}
                        </p>
                    )}

                    <dl className="mt-6 grid grid-cols-2 gap-px overflow-hidden rounded-panel border border-line bg-line">
                        <div className="bg-white p-4">
                            <dt className="text-small text-ink-muted">Tahap</dt>
                            <dd className="mt-1 font-semibold tabular-nums">
                                {project.progress.done} dari{' '}
                                {project.progress.total} selesai
                            </dd>
                        </div>
                        <div className="bg-white p-4">
                            <dt className="text-small text-ink-muted">
                                Target selesai
                            </dt>
                            <dd className="mt-1 font-semibold tabular-nums">
                                {formatDate(project.targetDate)}
                            </dd>
                            {project.isLate && (
                                <dd className="mt-2">
                                    <StatusBadge status="late" />
                                </dd>
                            )}
                        </div>
                        {payments.instalments.length > 0 && (
                            <>
                                <div className="bg-white p-4">
                                    <dt className="text-small text-ink-muted">
                                        Dibayar
                                    </dt>
                                    <dd className="mt-1 font-semibold tabular-nums">
                                        {formatRupiah(payments.paid)}
                                    </dd>
                                </div>
                                <div className="bg-white p-4">
                                    <dt className="text-small text-ink-muted">
                                        Sisa
                                    </dt>
                                    <dd className="mt-1 font-semibold tabular-nums">
                                        {formatRupiah(payments.remaining)}
                                    </dd>
                                </div>
                            </>
                        )}
                    </dl>
                </article>

                <div className="grid gap-4 lg:col-start-1 lg:row-span-2 lg:row-start-1 lg:gap-6">
                    <section
                        aria-label="Yang perlu dilakukan"
                        className={cn(
                            'rounded-sheet border p-5 sm:p-8',
                            nextAction
                                ? 'border-waiting bg-white'
                                : 'border-line bg-white',
                        )}
                    >
                        {nextAction?.type === 'design_review' ? (
                            <div className="grid gap-4">
                                <p className="flex items-center gap-2 text-small font-semibold text-waiting">
                                    <Hand
                                        aria-hidden="true"
                                        className="size-4"
                                    />
                                    Menunggu tinjauan Anda
                                </p>
                                {nextAction.posterUrl && (
                                    <img
                                        src={nextAction.posterUrl}
                                        alt=""
                                        className="aspect-[4/3] w-full rounded-panel bg-paper object-cover"
                                    />
                                )}
                                <h2 className="text-heading font-bold">
                                    {nextAction.title}
                                </h2>
                                <p className="text-small font-semibold tabular-nums">
                                    {nextAction.rounds}
                                </p>
                                <p className="text-ink-muted">
                                    Putar desainnya, tandai bagian yang ingin
                                    diubah, atau setujui jika sudah sesuai.
                                </p>
                                <Link
                                    href={design({
                                        code: project.code,
                                        stage: nextAction.stageId,
                                    })}
                                    className={cn(reefButton(), 'w-full')}
                                >
                                    Tinjau desain
                                </Link>
                            </div>
                        ) : nextAction?.type === 'instalment' ? (
                            <div className="grid gap-3">
                                <p className="flex items-center gap-2 text-small font-semibold text-waiting">
                                    <Hand
                                        aria-hidden="true"
                                        className="size-4"
                                    />
                                    {nextAction.status === 'overdue'
                                        ? 'Pembayaran lewat jatuh tempo'
                                        : 'Pembayaran jatuh tempo'}
                                </p>
                                <h2 className="text-heading font-bold">
                                    {nextAction.title}
                                </h2>
                                <p className="tabular-nums">
                                    <span className="font-semibold">
                                        {nextAction.amount}
                                    </span>
                                    {nextAction.dueDate &&
                                        `, jatuh tempo ${formatDate(nextAction.dueDate)}`}
                                </p>
                                <p className="text-small text-ink-muted">
                                    Transfer langsung ke studio. Terumbu hanya
                                    mencatat pembayaran. Hubungi studio jika ada
                                    pertanyaan.
                                </p>
                            </div>
                        ) : nextStage && nextStage.approvalStatement ? (
                            <div className="grid gap-4">
                                <p className="flex items-center gap-2 text-small font-semibold text-waiting">
                                    <Hand
                                        aria-hidden="true"
                                        className="size-4"
                                    />
                                    Menunggu persetujuan Anda
                                </p>
                                <h2 className="text-heading font-bold">
                                    {nextStage.name} siap disetujui
                                </h2>
                                <p className="text-ink-muted">
                                    Periksa hasil tahap ini di bawah. Setujui
                                    jika sudah sesuai, atau minta revisi dengan
                                    catatan.
                                </p>
                                <DecisionButtons
                                    stage={nextStage}
                                    onDecide={decide}
                                />
                            </div>
                        ) : (
                            <p className="text-center text-ink-muted">
                                Tidak ada yang perlu dilakukan sekarang.
                            </p>
                        )}
                    </section>

                    <section
                        aria-labelledby="stages-heading"
                        className="rounded-sheet border border-line bg-white p-5 sm:p-8"
                    >
                        <h2
                            id="stages-heading"
                            className="mb-6 text-heading font-bold"
                        >
                            Tahap
                        </h2>
                        <StageTimeline
                            stages={stages}
                            actions={stageActions}
                            showUpdates={(stage) =>
                                stage.kind !== 'construction'
                            }
                        />
                    </section>

                    {payments.instalments.length > 0 && (
                        <section
                            aria-labelledby="payments-heading"
                            className="rounded-sheet border border-line bg-white p-5 sm:p-8"
                        >
                            <h2
                                id="payments-heading"
                                className="mb-6 text-heading font-bold"
                            >
                                Pembayaran
                            </h2>
                            <InstalmentList
                                instalments={payments.instalments}
                            />
                            <p className="mt-4 text-small text-ink-muted">
                                Terumbu hanya mencatat pembayaran. Uang tidak
                                diproses di aplikasi ini.
                            </p>
                        </section>
                    )}

                    {costs && (
                        <section
                            aria-labelledby="costs-heading"
                            className="rounded-sheet border border-line bg-white p-5 sm:p-8"
                        >
                            <h2
                                id="costs-heading"
                                className="mb-6 text-heading font-bold"
                            >
                                Biaya
                            </h2>
                            <CostTable costs={costs} />
                            {costs.showsActual && (
                                <p className="mt-4 text-small text-ink-muted">
                                    Realisasi biaya diperbarui oleh studio.
                                </p>
                            )}
                        </section>
                    )}

                    {siteStages.length > 0 && (
                        <section
                            aria-labelledby="site-heading"
                            className="rounded-sheet border border-line bg-white p-5 sm:p-8"
                        >
                            <h2
                                id="site-heading"
                                className="mb-6 text-heading font-bold"
                            >
                                Kabar lapangan
                            </h2>
                            <div className="grid gap-8">
                                {siteStages.map((stage) => (
                                    <div key={stage.id} className="grid gap-3">
                                        <h3 className="font-semibold">
                                            {stage.name}
                                        </h3>
                                        <StageUpdates stage={stage} limit={3} />
                                    </div>
                                ))}
                            </div>
                        </section>
                    )}

                    <section
                        aria-labelledby="history-heading"
                        className="rounded-sheet border border-line bg-white p-5 sm:p-8"
                    >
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
                </div>

                <div className="grid gap-4 lg:col-start-2 lg:row-start-2">
                    {studio.chatUrl && (
                        <a
                            href={studio.chatUrl}
                            target="_blank"
                            rel="noopener noreferrer"
                            className={cn(
                                reefButton({ variant: 'outline' }),
                                'w-full',
                            )}
                        >
                            <MessageCircle aria-hidden="true" />
                            Chat studio
                        </a>
                    )}

                    {deviceProjects.length > 0 && (
                        <section
                            aria-labelledby="other-projects"
                            className="px-2 pt-4"
                        >
                            <h2
                                id="other-projects"
                                className="text-subheading font-semibold"
                            >
                                Proyek lain di perangkat ini
                            </h2>
                            <DeviceProjectList projects={deviceProjects} />
                        </section>
                    )}

                    <section className="grid gap-3 px-2 pt-4">
                        <p className="text-small text-ink-muted">
                            Dibuka sebagai {client.name},{' '}
                            <span className="tabular-nums">
                                {client.whatsapp}
                            </span>
                        </p>
                        <Link
                            href={leave({ code: project.code })}
                            method="post"
                            as="button"
                            className={cn(
                                reefButton({ variant: 'outline' }),
                                'w-full',
                            )}
                        >
                            <LogOut aria-hidden="true" />
                            Keluar dari perangkat ini
                        </Link>
                    </section>
                </div>
            </main>

            {decision && decision.stage.approvalStatement && (
                <StageDecisionSheet
                    mode={decision.mode}
                    stageName={decision.stage.name}
                    statement={decision.stage.approvalStatement}
                    action={(decision.mode === 'approve' ? approve : revision)({
                        code: project.code,
                        stage: decision.stage.id,
                    })}
                    onClose={() => setDecision(null)}
                />
            )}
        </>
    );
}

function DecisionButtons({
    stage,
    onDecide,
}: {
    stage: ProjectStage;
    onDecide: (mode: Decision['mode'], stage: ProjectStage) => void;
}) {
    return (
        <div className="grid gap-3 sm:grid-cols-2">
            <button
                type="button"
                onClick={() => onDecide('approve', stage)}
                className={cn(reefButton(), 'w-full')}
            >
                Setujui tahap
            </button>
            <button
                type="button"
                onClick={() => onDecide('revision', stage)}
                className={cn(reefButton({ variant: 'outline' }), 'w-full')}
            >
                Minta revisi
            </button>
        </div>
    );
}
