import { Form, Head, Link } from '@inertiajs/react';
import InvitationList from '@/components/invitation-list';
import StudioFields from '@/components/studio-fields';
import { Spinner } from '@/components/ui/spinner';
import { reefButton } from '@/lib/reef-button';
import { cn } from '@/lib/utils';
import { privacy } from '@/routes';
import { store } from '@/routes/teams';
import type { CategoryOption, DashboardInvitation } from '@/types';

type Props = {
    categories: CategoryOption[];
    pendingInvitations: DashboardInvitation[];
    isFirstStudio: boolean;
};

/**
 * *Buat studio*: where a new account starts (WSP-001), and where a person
 * adds another studio. Invitations come first, since joining an existing
 * studio is the other way in.
 */
export default function TeamCreate({
    categories,
    pendingInvitations,
    isFirstStudio,
}: Props) {
    return (
        <>
            <Head title="Buat studio" />

            <h1 className="text-heading font-bold sm:text-title">
                {isFirstStudio ? 'Siapkan studio Anda' : 'Buat studio baru'}
            </h1>
            <p className="mt-3 text-ink-muted">
                Nama, kota dan nomor WhatsApp ini tampil di setiap halaman
                proyek dan pesan untuk klien.
            </p>

            {pendingInvitations.length > 0 && (
                <section
                    aria-labelledby="invitations-heading"
                    className="mt-10"
                >
                    <h2
                        id="invitations-heading"
                        className="text-subheading font-semibold"
                    >
                        Anda diundang ke studio
                    </h2>
                    <p className="mt-1 mb-4 text-ink-muted">
                        Gabung jika Anda bekerja di studio ini, atau buat studio
                        sendiri di bawah.
                    </p>
                    <InvitationList invitations={pendingInvitations} />
                </section>
            )}

            <Form
                {...store.form()}
                encType="multipart/form-data"
                className="mt-10 grid gap-8 border-t border-line pt-10"
            >
                {({ errors, processing }) => (
                    <>
                        <StudioFields errors={errors} categories={categories} />

                        <p className="text-small text-ink-muted">
                            Data studio dan klien disimpan sesuai{' '}
                            <Link
                                href={privacy()}
                                className="font-semibold text-ink underline decoration-line-strong underline-offset-4"
                            >
                                Kebijakan privasi
                            </Link>{' '}
                            Terumbu.
                        </p>

                        <button
                            type="submit"
                            className={cn(reefButton(), 'w-full sm:w-fit')}
                            disabled={processing}
                            data-test="create-studio-button"
                        >
                            {processing && <Spinner />}
                            Buat studio
                        </button>
                    </>
                )}
            </Form>
        </>
    );
}
