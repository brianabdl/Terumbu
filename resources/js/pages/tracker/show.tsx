import { Head, Link, router, usePage } from '@inertiajs/react';
import { Box, ChevronDown, Hand, LogOut, MessageCircle } from 'lucide-react';
import { useState } from 'react';
import type { KeyboardEvent, ReactNode } from 'react';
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
import { stageFocus } from '@/lib/stage-focus';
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

type Tab = 'tahap' | 'pembayaran' | 'biaya' | 'lapangan' | 'riwayat';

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

    const tabs = (
        [
            { id: 'tahap', label: 'Tahap', shown: true },
            {
                id: 'pembayaran',
                label: 'Pembayaran',
                shown: payments.instalments.length > 0,
                flagged: payments.instalments.some(
                    (instalment) =>
                        instalment.status === 'due' ||
                        instalment.status === 'overdue',
                ),
            },
            { id: 'biaya', label: 'Biaya', shown: costs !== null },
            {
                id: 'lapangan',
                label: 'Kabar lapangan',
                shown: siteStages.length > 0,
            },
            { id: 'riwayat', label: 'Riwayat', shown: true },
        ] satisfies {
            id: Tab;
            label: string;
            shown: boolean;
            flagged?: boolean;
        }[]
    ).filter((item) => item.shown);

    // The open section lives in the URL (?bagian=) so a reload, the back
    // button and a shared link land on it; history paging opens Riwayat.
    const [path, search = ''] = usePage().url.split('?');
    const query = new URLSearchParams(search);
    const [selectedTab, setSelectedTab] = useState<string>(
        () =>
            query.get('bagian') ??
            (query.has('riwayat') || query.has('kategori')
                ? 'riwayat'
                : 'tahap'),
    );
    const tab: Tab =
        tabs.find((item) => item.id === selectedTab)?.id ?? 'tahap';

    const showTab = (id: Tab) => {
        setSelectedTab(id);
        query.set('bagian', id);
        router.replace({
            url: `${path}?${query.toString()}`,
            preserveScroll: true,
            preserveState: true,
        });
    };

    const moveTab = (event: KeyboardEvent<HTMLButtonElement>) => {
        const position = tabs.findIndex((item) => item.id === tab);
        const target = {
            ArrowRight: (position + 1) % tabs.length,
            ArrowLeft: (position - 1 + tabs.length) % tabs.length,
            Home: 0,
            End: tabs.length - 1,
        }[event.key];

        if (target === undefined) {
            return;
        }

        event.preventDefault();
        showTab(tabs[target].id);
        document.getElementById(`tab-${tabs[target].id}`)?.focus();
    };

    // Long lists fold to what matters now until the client asks for all.
    const [allStages, setAllStages] = useState(false);
    const focus = stageFocus(stages);
    const shownStages = allStages
        ? stages
        : stages.slice(focus.start, focus.end);

    const [allInstalments, setAllInstalments] = useState(false);
    const openInstalments = payments.instalments.filter(
        (instalment) =>
            instalment.status !== 'paid' && instalment.status !== 'cancelled',
    );
    const foldedInstalments =
        allInstalments || openInstalments.length === 0
            ? 0
            : payments.instalments.length - openInstalments.length;
    const shownInstalments =
        foldedInstalments > 0 ? openInstalments : payments.instalments;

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

            <main className="mx-auto grid max-w-[480px] grid-cols-[minmax(0,1fr)] gap-4 px-3 pt-3 sm:px-5 sm:pt-10 md:max-w-[640px] lg:max-w-[1100px] lg:grid-cols-[minmax(0,1fr)_380px] lg:grid-rows-[auto_1fr] lg:items-start lg:gap-6">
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

                <div className="grid grid-cols-[minmax(0,1fr)] gap-4 lg:col-start-1 lg:row-span-2 lg:row-start-1 lg:gap-6">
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

                    <div className="sticky top-0 z-10 -mx-3 bg-paper px-3 py-2 sm:-mx-5 sm:px-5 lg:mx-0 lg:px-0">
                        <div
                            role="tablist"
                            aria-label="Bagian proyek"
                            className="flex gap-1 overflow-x-auto rounded-sheet border border-line bg-white p-1"
                        >
                            {tabs.map((item) => {
                                const selected = item.id === tab;

                                return (
                                    <button
                                        key={item.id}
                                        id={`tab-${item.id}`}
                                        type="button"
                                        role="tab"
                                        aria-selected={selected}
                                        aria-controls={`panel-${item.id}`}
                                        tabIndex={selected ? 0 : -1}
                                        onClick={() => showTab(item.id)}
                                        onKeyDown={moveTab}
                                        className={cn(
                                            'flex min-h-11 shrink-0 items-center gap-2 rounded-panel px-4 text-small font-semibold whitespace-nowrap transition-colors duration-150 ease-reef',
                                            selected
                                                ? 'bg-ink text-white'
                                                : 'text-ink hover:bg-paper',
                                        )}
                                    >
                                        {item.label}
                                        {'flagged' in item && item.flagged && (
                                            <>
                                                <span
                                                    aria-hidden="true"
                                                    className="size-2 rounded-full bg-waiting"
                                                />
                                                <span className="sr-only">
                                                    , ada tagihan jatuh tempo
                                                </span>
                                            </>
                                        )}
                                    </button>
                                );
                            })}
                        </div>
                    </div>

                    <section
                        id={`panel-${tab}`}
                        role="tabpanel"
                        aria-labelledby={`tab-${tab}`}
                        className="rounded-sheet border border-line bg-white p-5 sm:p-8"
                    >
                        {tab === 'tahap' && (
                            <div className="grid gap-6">
                                {!allStages && focus.start > 0 && (
                                    <FoldButton
                                        onClick={() => setAllStages(true)}
                                    >
                                        Tampilkan {focus.start} tahap sebelumnya
                                    </FoldButton>
                                )}
                                <StageTimeline
                                    stages={shownStages}
                                    actions={stageActions}
                                    showUpdates={(stage) =>
                                        stage.kind !== 'construction'
                                    }
                                />
                                {!allStages && focus.end < stages.length && (
                                    <FoldButton
                                        onClick={() => setAllStages(true)}
                                    >
                                        Tampilkan {stages.length - focus.end}{' '}
                                        tahap berikutnya
                                    </FoldButton>
                                )}
                            </div>
                        )}

                        {tab === 'pembayaran' && (
                            <div className="grid gap-4">
                                <InstalmentList
                                    instalments={shownInstalments}
                                />
                                {foldedInstalments > 0 && (
                                    <FoldButton
                                        onClick={() => setAllInstalments(true)}
                                    >
                                        Tampilkan {foldedInstalments} cicilan
                                        yang sudah lunas
                                    </FoldButton>
                                )}
                                <p className="text-small text-ink-muted">
                                    Terumbu hanya mencatat pembayaran. Uang
                                    tidak diproses di aplikasi ini.
                                </p>
                            </div>
                        )}

                        {tab === 'biaya' && costs && (
                            <div className="grid gap-4">
                                <CostTable costs={costs} />
                                {costs.showsActual && (
                                    <p className="text-small text-ink-muted">
                                        Realisasi biaya diperbarui oleh studio.
                                    </p>
                                )}
                            </div>
                        )}

                        {tab === 'lapangan' && (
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
                        )}

                        {tab === 'riwayat' && (
                            <ActivityTimeline
                                history={history}
                                categories={historyCategories}
                                activeCategory={historyCategory}
                            />
                        )}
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

function FoldButton({
    onClick,
    children,
}: {
    onClick: () => void;
    children: ReactNode;
}) {
    return (
        <button
            type="button"
            onClick={onClick}
            className={cn(
                reefButton({ variant: 'outline', size: 'sm' }),
                'w-full',
            )}
        >
            <ChevronDown aria-hidden="true" />
            {children}
        </button>
    );
}
