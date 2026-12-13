import { Form, Head } from '@inertiajs/react';
import { CircleCheck } from 'lucide-react';
import InputError from '@/components/input-error';
import TextLink from '@/components/text-link';
import { Spinner } from '@/components/ui/spinner';
import { reefButton } from '@/lib/reef-button';
import { reefInput } from '@/lib/reef-input';
import { login } from '@/routes';
import { email } from '@/routes/password';

export default function ForgotPassword({ status }: { status?: string }) {
    return (
        <>
            <Head title="Lupa kata sandi" />

            {status && (
                <p
                    role="status"
                    className="mb-6 flex items-start gap-2 rounded-panel bg-success-soft px-4 py-3 text-small font-semibold text-success"
                >
                    <CircleCheck
                        aria-hidden="true"
                        className="mt-0.5 size-4 shrink-0"
                    />
                    {status}
                </p>
            )}

            <Form {...email.form()} className="grid gap-5">
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-2">
                            <label
                                htmlFor="email"
                                className="text-small font-semibold"
                            >
                                Email
                            </label>
                            <input
                                id="email"
                                type="email"
                                name="email"
                                required
                                autoComplete="email"
                                autoFocus
                                placeholder="nama@studio.co.id"
                                className={reefInput}
                            />
                            <InputError message={errors.email} />
                        </div>

                        <button
                            type="submit"
                            className={reefButton({ className: 'w-full' })}
                            disabled={processing}
                            data-test="email-password-reset-link-button"
                        >
                            {processing && <Spinner />}
                            Kirim tautan ganti kata sandi
                        </button>
                    </>
                )}
            </Form>

            <p className="mt-8 text-ink-muted">
                Sudah ingat?{' '}
                <TextLink
                    href={login()}
                    className="font-semibold text-ink decoration-line-strong"
                >
                    Masuk
                </TextLink>
            </p>
        </>
    );
}

ForgotPassword.layout = {
    title: 'Lupa kata sandi',
    description:
        'Masukkan email akun Anda. Tautan untuk membuat kata sandi baru dikirim ke sana.',
};
