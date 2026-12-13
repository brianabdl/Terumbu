import { Head, Link, router, usePage } from '@inertiajs/react';
import { Plus, Search } from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import PageHeader from '@/components/page-header';
import ProjectCard from '@/components/project-card';
import { reefButton } from '@/lib/reef-button';
import { reefInput } from '@/lib/reef-input';
import { cn } from '@/lib/utils';
import { create, index, show } from '@/routes/projects';
import type { Paginated, ProjectCard as ProjectCardData } from '@/types';

type Props = {
    projects: Paginated<ProjectCardData>;
    filters: { key: string; label: string; count: number }[];
    activeFilter: string;
    search: string;
    canCreate: boolean;
};

/** *Proyek*: every project of the studio, filtered and searchable. */
export default function ProjectsIndex({
    projects,
    filters,
    activeFilter,
    search,
    canCreate,
}: Props) {
    const { currentTeam } = usePage().props;
    const studio = currentTeam?.slug ?? '';
    const [query, setQuery] = useState(search);

    const visit = (status: string, q: string) => {
        router.get(
            index({ current_team: studio }).url,
            {
                status: status === 'all' ? undefined : status,
                q: q === '' ? undefined : q,
            },
            { preserveState: true, preserveScroll: true },
        );
    };

    const submitSearch = (event: FormEvent) => {
        event.preventDefault();
        visit(activeFilter, query.trim());
    };

    const total = filters.find((filter) => filter.key === 'all')?.count ?? 0;

    return (
        <>
            <Head title="Proyek" />

            <PageHeader
                title="Proyek"
                description="Semua proyek studio, dari survei sampai serah terima."
                actions={
                    canCreate &&
                    total > 0 && (
                        <Link
                            href={create({ current_team: studio })}
                            className={reefButton()}
                        >
                            <Plus aria-hidden="true" />
                            Buat proyek
                        </Link>
                    )
                }
            />

            {total === 0 ? (
                <section className="mt-16 flex flex-col items-center text-center">
                    <h2 className="text-subheading font-semibold">
                        Belum ada proyek
                    </h2>
                    <p className="mt-2 max-w-[44ch] text-ink-muted">
                        Buat proyek pertama untuk mulai melacak tahap, desain
                        dan pembayaran bersama klien.
                    </p>
                    {canCreate && (
                        <Link
                            href={create({ current_team: studio })}
                            className={reefButton({ className: 'mt-6' })}
                        >
                            Buat proyek
                        </Link>
                    )}
                </section>
            ) : (
                <>
                    <div className="mt-6 flex flex-wrap items-center justify-between gap-4">
                        <nav aria-label="Saring proyek" className="-mx-1">
                            <ul className="flex flex-wrap gap-2 px-1">
                                {filters.map((filter) => {
                                    const active = filter.key === activeFilter;

                                    return (
                                        <li key={filter.key}>
                                            <button
                                                type="button"
                                                aria-pressed={active}
                                                onClick={() =>
                                                    visit(filter.key, search)
                                                }
                                                className={cn(
                                                    'flex min-h-11 items-center gap-2 rounded-full border px-4 text-small font-semibold transition-colors duration-150 ease-reef',
                                                    active
                                                        ? 'border-ink bg-ink text-white'
                                                        : 'border-line-strong bg-white hover:border-ink',
                                                )}
                                            >
                                                {filter.label}
                                                <span className="tabular-nums opacity-75">
                                                    {filter.count}
                                                </span>
                                            </button>
                                        </li>
                                    );
                                })}
                            </ul>
                        </nav>

                        <form
                            role="search"
                            onSubmit={submitSearch}
                            className="relative w-full sm:w-72"
                        >
                            <label htmlFor="project-search" className="sr-only">
                                Cari proyek
                            </label>
                            <Search
                                aria-hidden="true"
                                className="pointer-events-none absolute top-1/2 left-4 size-4 -translate-y-1/2 text-ink-muted"
                            />
                            <input
                                id="project-search"
                                type="search"
                                value={query}
                                onChange={(event) =>
                                    setQuery(event.target.value)
                                }
                                placeholder="Nama proyek, klien atau kode"
                                className={cn(reefInput, 'h-11 pl-10')}
                            />
                        </form>
                    </div>

                    {projects.data.length === 0 ? (
                        <p className="mt-12 text-center text-ink-muted">
                            Tidak ada proyek yang cocok.
                        </p>
                    ) : (
                        <ul className="mt-6 grid gap-4 lg:grid-cols-2">
                            {projects.data.map((project) => (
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

                    {projects.last_page > 1 && (
                        <nav
                            aria-label="Halaman proyek"
                            className="mt-8 flex items-center gap-3"
                        >
                            {projects.prev_page_url && (
                                <Link
                                    href={projects.prev_page_url}
                                    preserveScroll
                                    className={reefButton({
                                        variant: 'outline',
                                        size: 'sm',
                                    })}
                                >
                                    Sebelumnya
                                </Link>
                            )}
                            <span className="text-small text-ink-muted tabular-nums">
                                Halaman {projects.current_page} dari{' '}
                                {projects.last_page}
                            </span>
                            {projects.next_page_url && (
                                <Link
                                    href={projects.next_page_url}
                                    preserveScroll
                                    className={reefButton({
                                        variant: 'outline',
                                        size: 'sm',
                                    })}
                                >
                                    Berikutnya
                                </Link>
                            )}
                        </nav>
                    )}
                </>
            )}
        </>
    );
}
