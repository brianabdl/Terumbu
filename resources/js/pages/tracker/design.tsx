import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { useState } from 'react';
import DesignViewer from '@/components/design-viewer';
import StageDecisionSheet from '@/components/stage-decision-sheet';
import StatusBadge from '@/components/status-badge';
import StudioMark from '@/components/studio-mark';
import VersionSwitcher, { versionBadge } from '@/components/version-switcher';
import { formatDate } from '@/lib/format';
import { reefButton } from '@/lib/reef-button';
import { cn } from '@/lib/utils';
import { show } from '@/routes/tracker';
import { approve } from '@/routes/tracker/stages';
import type { DesignVersionView } from '@/types';

type Props = {
    studio: { name: string; logoUrl: string | null };
    project: { code: string; title: string; status: string };
    stage: { id: number; name: string; status: string; statusLabel: string };
    versions: DesignVersionView[];
    selectedId: number | null;
    /** Present only while the client can approve the version in review. */
    approvalStatement: string | null;
};

/**
 * The client's design review (F04): rotate and zoom the version in review,
 * look back at earlier ones, and approve the design when it is right.
 */
export default function TrackerDesign({
    studio,
    project,
    stage,
    versions,
    selectedId,
    approvalStatement,
}: Props) {
    const [currentId, setCurrentId] = useState(selectedId);
    const [approving, setApproving] = useState(false);
    const version =
        versions.find((item) => item.id === currentId) ?? versions[0];
    const reviewing = version?.status === 'in_review';

    return (
        <>
            <Head title={`${stage.name}: ${project.title}`} />

            <main className="mx-auto grid max-w-[720px] gap-4 px-3 pt-3 sm:px-5 sm:pt-10">
                <header className="flex items-center justify-between gap-3 px-2">
                    <Link
                        href={show({ code: project.code })}
                        className="flex min-h-11 items-center gap-2 font-semibold underline decoration-line-strong underline-offset-4"
                    >
                        <ArrowLeft aria-hidden="true" className="size-4" />
                        {project.title}
                    </Link>
                    <span className="flex items-center gap-2">
                        <StudioMark
                            name={studio.name}
                            logoUrl={studio.logoUrl}
                            className="size-8"
                        />
                        <span className="sr-only">{studio.name}</span>
                    </span>
                </header>

                <article className="grid gap-4 rounded-sheet border border-line bg-white p-4 sm:p-6">
                    <h1 className="text-heading font-bold">{stage.name}</h1>

                    {version ? (
                        <>
                            <VersionSwitcher
                                versions={versions}
                                selectedId={version.id}
                                onSelect={setCurrentId}
                            />
                            <DesignViewer key={version.id} version={version} />
                            <div className="flex flex-wrap items-center gap-3">
                                <h2 className="text-subheading font-semibold">
                                    {version.label}
                                </h2>
                                <StatusBadge
                                    status={versionBadge[version.status]}
                                    label={version.statusLabel}
                                />
                                {version.publishedAt && (
                                    <span className="text-small text-ink-muted">
                                        Dikirim{' '}
                                        {formatDate(version.publishedAt)}
                                    </span>
                                )}
                            </div>
                            {version.changeNote && (
                                <section className="rounded-panel border border-line bg-paper p-4">
                                    <h3 className="font-semibold">
                                        Perubahan dari versi{' '}
                                        {(version.number ?? 1) - 1}
                                    </h3>
                                    <p className="mt-2 whitespace-pre-line">
                                        {version.changeNote}
                                    </p>
                                </section>
                            )}
                            {!reviewing && (
                                <p className="text-small text-ink-muted">
                                    Versi ini hanya untuk dilihat. Revisi dan
                                    persetujuan dilakukan di versi terbaru.
                                </p>
                            )}
                            {reviewing && approvalStatement && (
                                <button
                                    type="button"
                                    onClick={() => setApproving(true)}
                                    className={cn(reefButton(), 'w-full')}
                                >
                                    Setujui desain
                                </button>
                            )}
                        </>
                    ) : (
                        <p className="py-10 text-center text-ink-muted">
                            Studio belum mengirim desain untuk tahap ini.
                        </p>
                    )}
                </article>
            </main>

            {approving && approvalStatement && (
                <StageDecisionSheet
                    mode="approve"
                    stageName={stage.name}
                    statement={approvalStatement}
                    action={approve({ code: project.code, stage: stage.id })}
                    onClose={() => setApproving(false)}
                />
            )}
        </>
    );
}
