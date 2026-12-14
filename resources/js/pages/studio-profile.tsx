import { Head } from '@inertiajs/react';
import { MessageCircle } from 'lucide-react';
import StudioMark from '@/components/studio-mark';
import TrackRecordFigures from '@/components/track-record-figures';
import { formatDateTime } from '@/lib/format';
import { reefButton } from '@/lib/reef-button';
import { cn } from '@/lib/utils';
import type { TrackRecordData } from '@/types';

type Props = {
    studio: {
        name: string;
        logoUrl: string | null;
        category: string | null;
        city: string | null;
        since: number | null;
        headline: string | null;
        isDemo: boolean;
        chatUrl: string | null;
    };
    record: TrackRecordData;
    updatedAt: string;
};

/**
 * A studio's public track record (F12): who they are, then figures computed
 * from their projects, each with its sample size and method, and the
 * completed projects by type, city and year only. No client appears here.
 */
export default function StudioProfile({ studio, record, updatedAt }: Props) {
    const place = [studio.category, studio.city].filter(Boolean).join(', ');

    return (
        <>
            <Head title={`${studio.name}, rekam jejak`} />

            <header className="bg-ink bg-drafting-grid text-white">
                <div className="mx-auto grid max-w-5xl gap-6 px-5 pt-12 pb-28">
                    <div className="flex flex-wrap items-center gap-4">
                        <StudioMark
                            name={studio.name}
                            logoUrl={studio.logoUrl}
                            className="size-14 border-white/20"
                        />
                        <div className="min-w-0">
                            <h1 className="text-title font-bold">
                                {studio.name}
                            </h1>
                            {place && <p className="text-white/80">{place}</p>}
                        </div>
                        {studio.isDemo && (
                            <span className="rounded-full bg-waiting-soft px-3 py-1 text-small font-semibold text-waiting">
                                Studio contoh
                            </span>
                        )}
                    </div>
                    {studio.headline && (
                        <p className="max-w-[60ch] text-subheading text-white/90">
                            {studio.headline}
                        </p>
                    )}
                    <div className="flex flex-wrap items-center gap-4">
                        {studio.chatUrl && (
                            <a
                                href={studio.chatUrl}
                                target="_blank"
                                rel="noopener noreferrer"
                                className={reefButton({ variant: 'inverse' })}
                            >
                                <MessageCircle aria-hidden="true" />
                                Hubungi studio
                            </a>
                        )}
                        {studio.since && (
                            <p className="text-small text-white/70">
                                Memakai Terumbu sejak {studio.since}
                            </p>
                        )}
                    </div>
                </div>
            </header>

            <main className="mx-auto -mt-16 grid max-w-5xl gap-12 px-3 sm:px-5">
                <section aria-label="Rekam jejak">
                    <TrackRecordFigures record={record} />
                    <p className="mt-4 px-2 text-small text-ink-muted">
                        Dihitung otomatis dari data proyek di Terumbu. Studio
                        tidak bisa mengubah angka ini. Diperbarui{' '}
                        {formatDateTime(updatedAt)}.
                    </p>
                </section>

                {record.projects.length > 0 && (
                    <section
                        aria-labelledby="projects-heading"
                        className="px-2"
                    >
                        <h2
                            id="projects-heading"
                            className="text-heading font-bold"
                        >
                            Proyek selesai
                        </h2>
                        <ul className="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            {record.projects.map((project) => (
                                <li
                                    key={project.id}
                                    className="overflow-hidden rounded-sheet border border-line bg-white"
                                >
                                    <div
                                        className={cn(
                                            'aspect-[4/3] bg-paper',
                                            !project.coverUrl &&
                                                'bg-drafting-grid',
                                        )}
                                    >
                                        {project.coverUrl && (
                                            <img
                                                src={project.coverUrl}
                                                alt={
                                                    project.title ??
                                                    `${project.type} di ${project.city}`
                                                }
                                                loading="lazy"
                                                className="size-full object-cover"
                                            />
                                        )}
                                    </div>
                                    <div className="grid gap-1 p-4">
                                        {project.title && (
                                            <p className="font-semibold">
                                                {project.title}
                                            </p>
                                        )}
                                        <p
                                            className={
                                                project.title
                                                    ? 'text-small text-ink-muted'
                                                    : 'font-semibold'
                                            }
                                        >
                                            {project.type}, {project.city}
                                            {project.year &&
                                                `, ${project.year}`}
                                        </p>
                                    </div>
                                </li>
                            ))}
                        </ul>
                    </section>
                )}
            </main>
        </>
    );
}
