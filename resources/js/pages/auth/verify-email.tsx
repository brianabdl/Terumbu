import { Form, Head, Link, router } from '@inertiajs/react';
import { CircleCheck } from 'lucide-react';
import { Spinner } from '@/components/ui/spinner';
import { reefButton } from '@/lib/reef-button';
import { logout } from '@/routes';
import { send } from '@/routes/verification';

export default function VerifyEmail({ status }: { status?: string }) {
    return (
        <>
            <Head title="Verifikasi email" />

            {status === 'verification-link-sent' && (
                <p
                    role="status"
                    className="mb-6 flex items-start gap-2 rounded-panel bg-success-soft px-4 py-3 text-small font-semibold text-success"
                >
                    <CircleCheck
                        aria-hidden="true"
                        className="mt-0.5 size-4 shrink-0"
                    />
                    Tautan verifikasi baru sudah dikirim ke email Anda.
                </p>
            )}

            <Form {...send.form()} className="grid gap-4">
                {({ processing }) => (
                    <>
                        <button
                            type="submit"
                            className={reefButton({
                                variant: 'outline',
                                className: 'w-full',
                            })}
                            disabled={processing}
                        >
                            {processing && <Spinner />}
                            Kirim ulang email verifikasi
                        </button>

                        <Link
                            href={logout()}
                            as="button"
                            onClick={() => router.flushAll()}
                            className="mx-auto min-h-11 font-semibold underline decoration-line-strong underline-offset-4"
                        >
                            Keluar
                        </Link>
                    </>
                )}
            </Form>
        </>
    );
}

VerifyEmail.layout = {
    title: 'Cek email Anda',
    description:
        'Klik tautan verifikasi yang baru kami kirim ke email Anda untuk mulai memakai Terumbu.',
};
