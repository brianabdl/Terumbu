import { Head, Link } from '@inertiajs/react';
import { LogOut } from 'lucide-react';
import DeviceProjectList from '@/components/device-project-list';
import type { DeviceProject } from '@/components/device-project-list';
import ReefMeter from '@/components/reef-meter';
import StudioMark from '@/components/studio-mark';
import { reefButton } from '@/lib/reef-button';
import { cn } from '@/lib/utils';
import { leave } from '@/routes/tracker';
import type { ProjectStatusValue } from '@/types';

type Props = {
    studio: { name: string; logoUrl: string | null };
    project: {
        code: string;
        title: string;
        status: ProjectStatusValue;
        statusReason: string | null;
        progress: { done: number; total: number };
    };
    client: { name: string; whatsapp: string };
    deviceProjects: DeviceProject[];
};

/**
 * The client's project (DESIGN.md §7, tracker). The studio leads; the
 * project and its reef progress follow. Stages, approvals and the rest of
 * TRK-007 fill this page in S10.
 */
export default function TrackerShow({
    studio,
    project,
    client,
    deviceProjects,
}: Props) {
    const banner = {
        active: null,
        on_hold: `Proyek ditunda${project.statusReason ? `: ${project.statusReason}` : ''}`,
        completed: 'Proyek selesai',
        cancelled: `Proyek dibatalkan${project.statusReason ? `: ${project.statusReason}` : ''}`,
    }[project.status];

    return (
        <>
            <Head title={project.title} />

            <main className="mx-auto grid max-w-[480px] gap-6 px-3 pt-4 sm:px-5 sm:pt-10">
                <article className="rounded-sheet border border-line bg-white p-5 sm:p-8">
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

                    {banner && (
                        <p
                            role="status"
                            className={cn(
                                'mt-6 rounded-panel border px-4 py-3 font-semibold',
                                project.status === 'completed'
                                    ? 'border-transparent bg-success-soft text-success'
                                    : 'border-line bg-paper',
                            )}
                        >
                            {banner}
                        </p>
                    )}
                </article>

                {deviceProjects.length > 0 && (
                    <section aria-labelledby="other-projects" className="px-2">
                        <h2
                            id="other-projects"
                            className="text-subheading font-semibold"
                        >
                            Proyek lain di perangkat ini
                        </h2>
                        <DeviceProjectList projects={deviceProjects} />
                    </section>
                )}

                <section className="grid gap-3 px-2">
                    <p className="text-small text-ink-muted">
                        Dibuka sebagai {client.name},{' '}
                        <span className="tabular-nums">{client.whatsapp}</span>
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
            </main>
        </>
    );
}
