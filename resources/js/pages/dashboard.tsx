import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowRight, Plus } from 'lucide-react';
import { useState } from 'react';
import PageHeader from '@/components/page-header';
import PendingInvitationsModal from '@/components/pending-invitations-modal';
import ProjectCard from '@/components/project-card';
import { formatDateTime, formatRupiah } from '@/lib/format';
import { reefButton } from '@/lib/reef-button';
import { cn } from '@/lib/utils';
import { dashboard as dashboardRoute } from '@/routes';
import { create, index, show } from '@/routes/projects';
import { design } from '@/routes/stages';
import type {
    DashboardInvitation,
    ProjectCard as ProjectCardData,
    TimelineItem,
} from '@/types';

type NeedsAction = {
    type:
        | 'pin'
        | 'additional_work'
        | 'stage_overdue'
        | 'instalment_overdue'
        | 'instalment_due'
        | 'site_quiet';
    label: string;
    projectId: number;
    projectTitle: string;
    issue: string;
    stageId: number | null;
    stageName: string | null;
};

type Dashboard = {
    needsAction: NeedsAction[];
    needsActionTotal: number;
    counts: {
        active: number;
        late: number;
        designReview: number;
        openPins: number;
        openPinProjects: number;
        roundsUsed: number;
        roundsAllowed: number;
        unpaid: number;
        unpaidProjects: number;
    };
    money: { due: number; overdue: number } | null;
    projects: ProjectCardData[];
    activity: (TimelineItem & { projectId: number; projectTitle: string })[];
    hasProjects: boolean;
};

type Props = {
    pendingInvitations?: DashboardInvitation[];
    dashboard: Dashboard;
    canCreateProject: boolean;
    showAll: boolean;
};

/**
 * *Beranda* (F11, DESIGN.md §7): what needs the studio first, its health in
 * one row of plain counts, the running projects with their reef meters and
 * what happened lately across them.
 */
export default function Dashboard({
    pendingInvitations = [],
    dashboard,
    canCreateProject,
    showAll,
}: Props) {
    const { auth, currentTeam } = usePage().props;
    const studio = currentTeam?.slug ?? '';
    const [showInvitations, setShowInvitations] = useState(
        pendingInvitations.length > 0,
    );
    const firstName = auth.user.name.split(' ')[0];
    const { counts } = dashboard;

    const newProject = canCreateProject && (
        <Link href={create({ current_team: studio })} className={reefButton()}>
            <Plus aria-hidden="true" />
            Proyek baru
        </Link>
    );

    const target = (item: NeedsAction) =>
        item.stageId !== null &&
        (item.type === 'pin' || item.type === 'additional_work')
            ? design({
                  current_team: studio,
                  project: item.projectId,
                  stage: item.stageId,
              })
            : show({ current_team: studio, project: item.projectId });

    const list = (status: string) =>
        index({ current_team: studio }, { query: { status } });

    return (
        <>
            <Head title="Beranda" />
            <PendingInvitationsModal
                invitations={pendingInvitations}
                open={pendingInvitations.length > 0 && showInvitations}
                onOpenChange={setShowInvitations}
            />

            <PageHeader
                title={`Halo, ${firstName}`}
                description={
                    currentTeam
                        ? `Ringkasan proyek ${currentTeam.name}.`
                        : undefined
                }
                actions={dashboard.hasProjects ? newProject : undefined}
            />

            {!dashboard.hasProjects ? (
                <section className="mt-16 flex flex-col items-center gap-4 text-center">
                    <img
                        src="/brand/terumbu-icon.svg"
                        alt=""
                        className="size-12"
                    />
                    <p className="max-w-[44ch] text-subheading">
                        Belum ada proyek. Buat proyek pertama untuk mulai
                        melacak.
                    </p>
                    {newProject}
                </section>
            ) : (
                <>
                    <section aria-labelledby="needs-heading" className="mt-8">
                        <h2
                            id="needs-heading"
                            className="text-heading font-bold"
                        >
                            Perlu tindakan ({dashboard.needsActionTotal})
                        </h2>
                        {dashboard.needsAction.length === 0 ? (
                            <p className="mt-4 rounded-panel border border-line bg-paper px-4 py-4 text-ink-muted">
                                Tidak ada yang perlu ditindaklanjuti sekarang.
                            </p>
                        ) : (
                            <ul className="mt-4 grid divide-y divide-line overflow-hidden rounded-panel border border-line">
                                {dashboard.needsAction.map((item, position) => (
                                    <li
                                        key={`${item.type}-${item.projectId}-${position}`}
                                    >
                                        <Link
                                            href={target(item)}
                                            className="flex min-h-14 flex-wrap items-center justify-between gap-x-4 gap-y-1 bg-white px-4 py-3 hover:bg-paper focus-visible:outline-3 focus-visible:-outline-offset-3 focus-visible:outline-focus"
                                        >
                                            <span className="min-w-0">
                                                <span
                                                    className={cn(
                                                        'font-semibold',
                                                        (item.type ===
                                                            'instalment_overdue' ||
                                                            item.type ===
                                                                'stage_overdue') &&
                                                            'text-danger',
                                                    )}
                                                >
                                                    {item.label}:
                                                </span>{' '}
                                                {item.projectTitle}
                                                <span className="text-ink-muted">
                                                    ,{' '}
                                                    {item.stageName
                                                        ? `${item.stageName} `
                                                        : ''}
                                                    {item.issue}
                                                </span>
                                            </span>
                                            <span className="flex items-center gap-1 text-small font-semibold">
                                                Buka
                                                <ArrowRight
                                                    aria-hidden="true"
                                                    className="size-4"
                                                />
                                            </span>
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        )}
                        {dashboard.needsActionTotal >
                            dashboard.needsAction.length &&
                            !showAll && (
                                <Link
                                    href={dashboardRoute(
                                        { current_team: studio },
                                        { query: { semua: 1 } },
                                    )}
                                    className="mt-3 inline-flex min-h-11 items-center text-small font-semibold underline decoration-line-strong underline-offset-4"
                                >
                                    Lihat semua ({dashboard.needsActionTotal})
                                </Link>
                            )}
                    </section>

                    <section aria-label="Angka studio" className="mt-10">
                        <div className="grid gap-px overflow-hidden rounded-panel border border-line bg-line sm:grid-cols-3 lg:grid-cols-6">
                            <Count
                                label="Proyek aktif"
                                value={counts.active}
                                href={list('active')}
                            />
                            <Count
                                label="Terlambat"
                                value={counts.late}
                                href={list('late')}
                                tone={counts.late > 0 ? 'danger' : undefined}
                            />
                            <Count
                                label="Desain menunggu klien"
                                value={counts.designReview}
                                href={list('design_review')}
                            />
                            <Count
                                label="Revisi terbuka"
                                value={counts.openPins}
                                detail={`di ${counts.openPinProjects} proyek`}
                                href={list('open_pins')}
                            />
                            <Count
                                label="Putaran revisi terpakai"
                                value={`${counts.roundsUsed} dari ${counts.roundsAllowed}`}
                                detail="tahap desain berjalan"
                            />
                            <Count
                                label="Termin jatuh tempo"
                                value={counts.unpaid}
                                detail={`di ${counts.unpaidProjects} proyek`}
                                href={list('unpaid')}
                            />
                        </div>
                        {dashboard.money && (
                            <p className="mt-3 text-small text-ink-muted tabular-nums">
                                Belum dibayar:{' '}
                                <span className="font-semibold text-ink">
                                    {formatRupiah(dashboard.money.due)}
                                </span>{' '}
                                jatuh tempo,{' '}
                                <span className="font-semibold text-danger">
                                    {formatRupiah(dashboard.money.overdue)}
                                </span>{' '}
                                lewat jatuh tempo.
                            </p>
                        )}
                    </section>

                    <div className="mt-12 grid gap-12 lg:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)]">
                        <section aria-labelledby="projects-heading">
                            <h2
                                id="projects-heading"
                                className="mb-4 text-heading font-bold"
                            >
                                Proyek berjalan
                            </h2>
                            {dashboard.projects.length === 0 ? (
                                <p className="rounded-panel border border-line bg-paper px-4 py-4 text-ink-muted">
                                    Tidak ada proyek yang sedang berjalan.
                                </p>
                            ) : (
                                <ul className="grid gap-4 xl:grid-cols-2">
                                    {dashboard.projects.map((project) => (
                                        <li key={project.id}>
                                            <ProjectCard
                                                project={project}
                                                href={show({
                                                    current_team: studio,
                                                    project: project.id,
                                                })}
                                            />
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </section>

                        <section aria-labelledby="activity-heading">
                            <h2
                                id="activity-heading"
                                className="mb-4 text-heading font-bold"
                            >
                                Aktivitas terbaru
                            </h2>
                            <ol className="grid gap-4">
                                {dashboard.activity.map((event) => (
                                    <li
                                        key={event.id}
                                        className="grid gap-1 border-l-2 border-line pl-4"
                                    >
                                        <Link
                                            href={show({
                                                current_team: studio,
                                                project: event.projectId,
                                            })}
                                            className="text-small font-semibold text-ink-muted hover:text-ink"
                                        >
                                            {event.projectTitle}
                                        </Link>
                                        <p>{event.sentence}</p>
                                        <p className="text-small text-ink-muted">
                                            {formatDateTime(event.occurredAt)}
                                        </p>
                                    </li>
                                ))}
                            </ol>
                        </section>
                    </div>
                </>
            )}
        </>
    );
}

function Count({
    label,
    value,
    detail,
    href,
    tone,
}: {
    label: string;
    value: number | string;
    detail?: string;
    href?: ReturnType<typeof index>;
    tone?: 'danger';
}) {
    const body = (
        <>
            <span className="block text-small text-ink-muted">{label}</span>
            <span
                className={cn(
                    'mt-1 block text-heading font-bold tabular-nums',
                    tone === 'danger' && 'text-danger',
                )}
            >
                {value}
            </span>
            {detail && (
                <span className="block text-small text-ink-muted">
                    {detail}
                </span>
            )}
        </>
    );

    return href ? (
        <Link
            href={href}
            className="block bg-white p-4 hover:bg-paper focus-visible:outline-3 focus-visible:-outline-offset-3 focus-visible:outline-focus"
        >
            {body}
        </Link>
    ) : (
        <div className="bg-white p-4">{body}</div>
    );
}
