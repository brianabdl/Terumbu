import { Link } from '@inertiajs/react';
import { show } from '@/routes/tracker';

export type DeviceProject = { code: string; title: string; studioName: string };

/**
 * The projects this device can open without entering the number again
 * (TRK-004).
 */
export default function DeviceProjectList({
    projects,
}: {
    projects: DeviceProject[];
}) {
    return (
        <ul className="mt-3 grid divide-y divide-line overflow-hidden rounded-panel border border-line bg-white">
            {projects.map((project) => (
                <li key={project.code}>
                    <Link
                        href={show({ code: project.code })}
                        className="flex min-h-14 items-center justify-between gap-4 px-4 py-3 hover:bg-paper focus-visible:outline-3 focus-visible:-outline-offset-3 focus-visible:outline-focus"
                    >
                        <span className="min-w-0">
                            <span className="block truncate font-semibold">
                                {project.title}
                            </span>
                            <span className="block truncate text-small text-ink-muted">
                                {project.studioName}
                            </span>
                        </span>
                        <span className="shrink-0 text-small font-semibold tracking-[0.08em] tabular-nums">
                            {project.code}
                        </span>
                    </Link>
                </li>
            ))}
        </ul>
    );
}
