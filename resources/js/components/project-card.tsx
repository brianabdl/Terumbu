import { Link } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';
import ProjectStatusBadge from '@/components/project-status-badge';
import ReefMeter from '@/components/reef-meter';
import { formatDate } from '@/lib/format';
import type { ProjectCard as ProjectCardData } from '@/types';

/**
 * A project in a list (DESIGN.md §8): title, client, small reef meter,
 * target date and status. The whole card is the link.
 */
export default function ProjectCard({
    project,
    href,
}: {
    project: ProjectCardData;
    href: NonNullable<InertiaLinkProps['href']>;
}) {
    return (
        <Link
            href={href}
            prefetch
            className="grid gap-4 rounded-sheet border border-line bg-white p-6 transition-colors duration-150 ease-reef hover:border-line-strong"
            data-test="project-card"
        >
            <div className="flex flex-wrap items-start justify-between gap-3">
                <div className="min-w-0">
                    <h3 className="text-subheading font-semibold">
                        {project.title}
                    </h3>
                    <p className="text-small text-ink-muted">
                        {project.clientName}, {project.typeLabel},{' '}
                        {project.city}
                    </p>
                </div>
                <ProjectStatusBadge
                    status={project.status}
                    isLate={project.isLate}
                />
            </div>

            <ReefMeter
                done={project.progress.done}
                total={project.progress.total}
                size="sm"
            />

            <dl className="flex flex-wrap gap-x-6 gap-y-1 text-small">
                <div className="flex gap-1.5">
                    <dt className="text-ink-muted">Target selesai</dt>
                    <dd className="font-semibold tabular-nums">
                        {formatDate(project.targetDate)}
                    </dd>
                </div>
                <div className="flex gap-1.5">
                    <dt className="text-ink-muted">Kode</dt>
                    <dd className="font-semibold tracking-[0.08em] tabular-nums">
                        {project.code}
                    </dd>
                </div>
            </dl>
        </Link>
    );
}
