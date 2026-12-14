import { Head, useForm, usePage } from '@inertiajs/react';
import { ExternalLink } from 'lucide-react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import PageHeader from '@/components/page-header';
import TrackRecordFigures from '@/components/track-record-figures';
import { Spinner } from '@/components/ui/spinner';
import { reefButton } from '@/lib/reef-button';
import { reefInput } from '@/lib/reef-input';
import { cn } from '@/lib/utils';
import { project as projectAction, update } from '@/routes/profile-settings';
import type { TrackRecordData } from '@/types';

type Props = {
    profile: { published: boolean; headline: string | null; url: string };
    record: TrackRecordData;
    projects: {
        id: number;
        title: string;
        publicTitle: string | null;
        coverUrl: string | null;
    }[];
};

/**
 * *Rekam jejak* for the owner (F12): show or hide the public profile, write
 * its headline, and give finished projects a public title and cover. The
 * figures themselves come from the records and cannot be edited.
 */
export default function ProfileSettings({ profile, record, projects }: Props) {
    const { currentTeam } = usePage().props;
    const studio = currentTeam?.slug ?? '';
    const form = useForm({
        published: profile.published,
        headline: profile.headline ?? '',
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.submit(update({ current_team: studio }), { preserveScroll: true });
    };

    return (
        <>
            <Head title="Rekam jejak" />
            <PageHeader
                title="Rekam jejak"
                description="Profil publik dengan angka yang dihitung dari proyek di Terumbu. Nama, nomor, alamat klien, nilai uang dan foto lapangan tidak pernah tampil."
                actions={
                    profile.published && (
                        <a
                            href={profile.url}
                            target="_blank"
                            rel="noopener noreferrer"
                            className={reefButton({ variant: 'outline' })}
                        >
                            <ExternalLink aria-hidden="true" />
                            Lihat profil
                        </a>
                    )
                }
            />

            <form onSubmit={submit} className="mt-8 grid max-w-2xl gap-6">
                <label className="flex min-h-11 cursor-pointer items-start gap-3">
                    <input
                        type="checkbox"
                        checked={form.data.published}
                        onChange={(event) =>
                            form.setData('published', event.target.checked)
                        }
                        className="mt-1 size-5 accent-ink"
                    />
                    <span>
                        <span className="block font-semibold">
                            Tampilkan profil untuk umum
                        </span>
                        <span className="block text-small text-ink-muted">
                            Siapa pun yang punya tautan bisa membukanya:{' '}
                            <span className="break-all">{profile.url}</span>
                        </span>
                    </span>
                </label>
                <div className="grid gap-2">
                    <label
                        htmlFor="headline"
                        className="text-small font-semibold"
                    >
                        Kalimat pembuka (boleh kosong)
                    </label>
                    <textarea
                        id="headline"
                        value={form.data.headline}
                        onChange={(event) =>
                            form.setData('headline', event.target.value)
                        }
                        maxLength={160}
                        rows={2}
                        placeholder="Studio arsitektur rumah tinggal di Malang sejak 2015."
                        className={cn(reefInput, 'h-auto py-3')}
                    />
                    <InputError message={form.errors.headline} />
                </div>
                <button
                    type="submit"
                    className={cn(reefButton(), 'w-fit')}
                    disabled={form.processing}
                >
                    {form.processing && <Spinner />}
                    Simpan profil
                </button>
            </form>

            <section aria-labelledby="figures-heading" className="mt-12">
                <h2
                    id="figures-heading"
                    className="mb-4 text-heading font-bold"
                >
                    Angka yang ditampilkan
                </h2>
                <TrackRecordFigures record={record} />
            </section>

            <section
                aria-labelledby="projects-heading"
                className="mt-12 max-w-3xl"
            >
                <h2 id="projects-heading" className="text-heading font-bold">
                    Proyek selesai
                </h2>
                <p className="mt-2 text-ink-muted">
                    Tampil sebagai jenis, kota dan tahun. Tambahkan judul dan
                    sampul jika ingin.
                </p>
                {projects.length === 0 ? (
                    <p className="mt-4 rounded-panel border border-line bg-paper px-4 py-4 text-ink-muted">
                        Belum ada proyek yang selesai.
                    </p>
                ) : (
                    <ul className="mt-4 grid gap-3">
                        {projects.map((project) => (
                            <ProjectRow
                                key={project.id}
                                studio={studio}
                                project={project}
                            />
                        ))}
                    </ul>
                )}
            </section>
        </>
    );
}

function ProjectRow({
    studio,
    project,
}: {
    studio: string;
    project: Props['projects'][number];
}) {
    const form = useForm<{
        public_title: string;
        cover: File | null;
        remove_cover: boolean;
    }>({
        public_title: project.publicTitle ?? '',
        cover: null,
        remove_cover: false,
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.submit(
            projectAction({ current_team: studio, project: project.id }),
            { forceFormData: true, preserveScroll: true },
        );
    };

    return (
        <li>
            <form
                onSubmit={submit}
                className="grid gap-3 rounded-panel border border-line p-4 sm:grid-cols-[6rem_minmax(0,1fr)]"
            >
                <div className="aspect-square overflow-hidden rounded-control bg-paper">
                    {project.coverUrl && (
                        <img
                            src={project.coverUrl}
                            alt=""
                            className="size-full object-cover"
                        />
                    )}
                </div>
                <div className="grid gap-3">
                    <p className="font-semibold">{project.title}</p>
                    <label className="grid gap-1 text-small font-semibold">
                        Judul publik (boleh kosong)
                        <input
                            value={form.data.public_title}
                            onChange={(event) =>
                                form.setData('public_title', event.target.value)
                            }
                            maxLength={100}
                            className={cn(reefInput, 'font-normal')}
                        />
                    </label>
                    <label className="grid gap-1 text-small font-semibold">
                        Sampul
                        <input
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            onChange={(event) =>
                                form.setData(
                                    'cover',
                                    event.target.files?.[0] ?? null,
                                )
                            }
                            className={cn(
                                reefInput,
                                'h-auto py-2.5 font-normal',
                            )}
                        />
                    </label>
                    <InputError
                        message={form.errors.cover ?? form.errors.public_title}
                    />
                    <div className="flex flex-wrap items-center gap-3">
                        <button
                            type="submit"
                            className={reefButton({
                                variant: 'outline',
                                size: 'sm',
                            })}
                            disabled={form.processing}
                        >
                            {form.processing && <Spinner />}
                            Simpan
                        </button>
                        {project.coverUrl && (
                            <label className="flex min-h-11 items-center gap-2 text-small">
                                <input
                                    type="checkbox"
                                    checked={form.data.remove_cover}
                                    onChange={(event) =>
                                        form.setData(
                                            'remove_cover',
                                            event.target.checked,
                                        )
                                    }
                                    className="size-5 accent-ink"
                                />
                                Hapus sampul
                            </label>
                        )}
                    </div>
                </div>
            </form>
        </li>
    );
}
