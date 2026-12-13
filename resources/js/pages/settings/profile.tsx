import { Form, Head, Link, usePage } from '@inertiajs/react';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/delete-user';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Spinner } from '@/components/ui/spinner';
import { reefButton } from '@/lib/reef-button';
import { reefInput } from '@/lib/reef-input';
import { send } from '@/routes/verification';

export default function Profile({
    mustVerifyEmail,
    status,
}: {
    mustVerifyEmail: boolean;
    status?: string;
}) {
    const { auth } = usePage().props;

    return (
        <>
            <Head title="Profil" />

            <section className="grid gap-6">
                <Heading
                    title="Profil"
                    description="Nama Anda tampil di riwayat proyek yang dilihat klien."
                />

                <Form
                    {...ProfileController.update.form()}
                    options={{ preserveScroll: true }}
                    className="grid gap-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <label
                                    htmlFor="name"
                                    className="text-small font-semibold"
                                >
                                    Nama
                                </label>
                                <input
                                    id="name"
                                    name="name"
                                    required
                                    autoComplete="name"
                                    defaultValue={auth.user.name}
                                    className={reefInput}
                                />
                                <InputError message={errors.name} />
                            </div>

                            <div className="grid gap-2">
                                <label
                                    htmlFor="email"
                                    className="text-small font-semibold"
                                >
                                    Email
                                </label>
                                <input
                                    id="email"
                                    name="email"
                                    type="email"
                                    required
                                    autoComplete="username"
                                    defaultValue={auth.user.email}
                                    className={reefInput}
                                />
                                <InputError message={errors.email} />
                            </div>

                            {mustVerifyEmail &&
                                auth.user.email_verified_at === null && (
                                    <div className="rounded-panel border border-line bg-paper p-4">
                                        <p>
                                            Email Anda belum diverifikasi.{' '}
                                            <Link
                                                href={send()}
                                                as="button"
                                                className="font-semibold underline decoration-line-strong underline-offset-4"
                                            >
                                                Kirim ulang email verifikasi
                                            </Link>
                                        </p>
                                        {status ===
                                            'verification-link-sent' && (
                                            <p
                                                role="status"
                                                className="mt-2 text-small font-semibold text-success"
                                            >
                                                Tautan verifikasi baru sudah
                                                dikirim ke email Anda.
                                            </p>
                                        )}
                                    </div>
                                )}

                            <button
                                type="submit"
                                className={reefButton({ className: 'w-fit' })}
                                disabled={processing}
                                data-test="update-profile-button"
                            >
                                {processing && <Spinner />}
                                Simpan profil
                            </button>
                        </>
                    )}
                </Form>
            </section>

            <DeleteUser />
        </>
    );
}
