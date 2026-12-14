import { Form, Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import DeleteTeamModal from '@/components/delete-team-modal';
import PageHeader from '@/components/page-header';
import { edit as profileSettings } from '@/routes/profile-settings';
import StudioFields from '@/components/studio-fields';
import StudioMark from '@/components/studio-mark';
import { Spinner } from '@/components/ui/spinner';
import { reefButton } from '@/lib/reef-button';
import { cn } from '@/lib/utils';
import { update } from '@/routes/teams';
import type { CategoryOption, StudioDetails, TeamPermissions } from '@/types';

type Props = {
    team: StudioDetails;
    categories: CategoryOption[];
    permissions: TeamPermissions;
};

/**
 * *Studio*: the identity clients see on every tracker page and WhatsApp
 * message (WSP-005). Owners and admins edit it; members read it.
 */
export default function TeamEdit({ team, categories, permissions }: Props) {
    const [deleteOpen, setDeleteOpen] = useState(false);
    const categoryLabel = categories.find(
        (category) => category.value === team.category,
    )?.label;

    return (
        <>
            <Head title="Studio" />

            <PageHeader
                title="Studio"
                description="Identitas ini tampil di halaman proyek klien dan pesan WhatsApp. Perubahan langsung berlaku untuk semua proyek."
            />

            {permissions.canUpdateTeam ? (
                <Form
                    {...update.form(team.slug)}
                    encType="multipart/form-data"
                    options={{ preserveScroll: true }}
                    className="mt-8 grid max-w-2xl gap-8"
                >
                    {({ errors, processing }) => (
                        <>
                            <StudioFields
                                errors={errors}
                                categories={categories}
                                defaults={team}
                            />
                            <button
                                type="submit"
                                className={reefButton({
                                    className: 'w-full sm:w-fit',
                                })}
                                disabled={processing}
                                data-test="team-save-button"
                            >
                                {processing && <Spinner />}
                                Simpan studio
                            </button>
                        </>
                    )}
                </Form>
            ) : (
                <dl className="mt-8 grid max-w-2xl gap-px overflow-hidden rounded-panel border border-line bg-line sm:grid-cols-2">
                    <div className="flex items-center gap-4 bg-white p-5 sm:col-span-2">
                        <StudioMark name={team.name} logoUrl={team.logoUrl} />
                        <div>
                            <dt className="text-small text-ink-muted">
                                Nama studio
                            </dt>
                            <dd className="font-semibold">{team.name}</dd>
                        </div>
                    </div>
                    <div className="bg-white p-5">
                        <dt className="text-small text-ink-muted">
                            Jenis usaha
                        </dt>
                        <dd className="font-semibold">{categoryLabel}</dd>
                    </div>
                    <div className="bg-white p-5">
                        <dt className="text-small text-ink-muted">Kota</dt>
                        <dd className="font-semibold">{team.city}</dd>
                    </div>
                    <div className="bg-white p-5 sm:col-span-2">
                        <dt className="text-small text-ink-muted">
                            Nomor WhatsApp studio
                        </dt>
                        <dd className="font-semibold tabular-nums">
                            {team.whatsappNumber}
                        </dd>
                    </div>
                </dl>
            )}

            {permissions.canDeleteTeam && (
                <section
                    aria-labelledby="profile-heading"
                    className="mt-16 max-w-2xl border-t border-line pt-8"
                >
                    <h2 id="profile-heading" className="text-heading font-bold">
                        Rekam jejak publik
                    </h2>
                    <p className="mt-2 text-ink-muted">
                        Halaman profil dengan angka yang dihitung dari proyek di
                        Terumbu, untuk dibagikan ke calon klien. Tidak pernah
                        memuat data klien.
                    </p>
                    <Link
                        href={profileSettings({ current_team: team.slug })}
                        className={cn(
                            reefButton({ variant: 'outline' }),
                            'mt-4',
                        )}
                    >
                        Atur rekam jejak
                    </Link>
                </section>
            )}

            {permissions.canDeleteTeam && (
                <section
                    aria-labelledby="delete-studio-heading"
                    className="mt-16 max-w-2xl border-t border-line pt-8"
                >
                    <h2
                        id="delete-studio-heading"
                        className="text-subheading font-semibold"
                    >
                        Hapus studio
                    </h2>
                    <p className="mt-1 text-ink-muted">
                        Studio yang masih punya proyek aktif tidak bisa dihapus.
                        Hanya pemilik yang bisa menghapus studio.
                    </p>
                    <button
                        type="button"
                        className={reefButton({
                            variant: 'danger',
                            className: 'mt-4',
                        })}
                        onClick={() => setDeleteOpen(true)}
                        data-test="delete-team-button"
                    >
                        Hapus studio
                    </button>
                    <DeleteTeamModal
                        team={team}
                        open={deleteOpen}
                        onOpenChange={setDeleteOpen}
                    />
                </section>
            )}
        </>
    );
}
