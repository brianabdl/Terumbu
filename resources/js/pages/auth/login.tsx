import { Form, Head } from '@inertiajs/react';
import { CircleCheck } from 'lucide-react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import TeamInvitationAlert from '@/components/team-invitation-alert';
import TextLink from '@/components/text-link';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { reefButton } from '@/lib/reef-button';
import { reefInput } from '@/lib/reef-input';
import { cn } from '@/lib/utils';
import { register } from '@/routes';
import DemoPanel from '@/components/demo-panel';
import { store } from '@/routes/login';
import { request } from '@/routes/password';
import type { TeamInvitationContext } from '@/types';

type Props = {
    status?: string;
    canResetPassword: boolean;
    teamInvitation?: TeamInvitationContext | null;
};

export default function Login({
    status,
    canResetPassword,
    teamInvitation,
}: Props) {
    return (
        <>
            <Head title="Masuk" />

            {teamInvitation && (
                <div className="mb-6">
                    <TeamInvitationAlert
                        invitation={teamInvitation}
                        action="login"
                    />
                </div>
            )}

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

            <Form
                {...store.form()}
                resetOnSuccess={['password']}
                className="grid gap-5"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-2">
                            <label
                                htmlFor="email"
                                className="text-small font-semibold"
                            >
                                Email
                            </label>
                            <Input
                                id="email"
                                type="email"
                                name="email"
                                required
                                autoFocus
                                tabIndex={1}
                                autoComplete="email"
                                placeholder="nama@studio.co.id"
                                className={reefInput}
                            />
                            <InputError message={errors.email} />
                        </div>

                        <div className="grid gap-2">
                            <div className="flex items-baseline justify-between gap-4">
                                <label
                                    htmlFor="password"
                                    className="text-small font-semibold"
                                >
                                    Kata sandi
                                </label>
                                {canResetPassword && (
                                    <TextLink
                                        href={request()}
                                        className="text-small text-ink decoration-line-strong"
                                        tabIndex={5}
                                    >
                                        Lupa kata sandi?
                                    </TextLink>
                                )}
                            </div>
                            <PasswordInput
                                id="password"
                                name="password"
                                required
                                tabIndex={2}
                                autoComplete="current-password"
                                className={reefInput}
                            />
                            <InputError message={errors.password} />
                        </div>

                        <label
                            htmlFor="remember"
                            className="flex min-h-11 w-fit cursor-pointer items-center gap-3"
                        >
                            <Checkbox
                                id="remember"
                                name="remember"
                                tabIndex={3}
                                className="size-5 rounded-[6px] border-line-strong bg-white shadow-none data-[state=checked]:border-ink data-[state=checked]:bg-ink data-[state=checked]:text-white"
                            />
                            Tetap masuk di perangkat ini
                        </label>

                        <button
                            type="submit"
                            className={cn(reefButton(), 'mt-1 w-full')}
                            tabIndex={4}
                            disabled={processing}
                            data-test="login-button"
                        >
                            {processing && <Spinner />}
                            Masuk
                        </button>
                    </>
                )}
            </Form>

            <p className="mt-8 text-ink-muted">
                Belum punya akun?{' '}
                <TextLink
                    href={register({
                        query: {
                            invitation: teamInvitation?.code,
                        },
                    })}
                    className="font-semibold text-ink decoration-line-strong"
                    data-test="register-link"
                    tabIndex={5}
                >
                    Daftarkan studio
                </TextLink>
            </p>

            <p className="mt-8 border-t border-line pt-6 text-small text-ink-muted">
                Klien tidak perlu masuk. Proyek dibuka lewat tautan yang dikirim
                studio di WhatsApp.
            </p>

            <DemoPanel className="mt-8" />
        </>
    );
}

Login.layout = {
    title: 'Masuk ke studio',
    description:
        'Lihat proyek yang sedang berjalan dan apa yang perlu ditindaklanjuti.',
};
