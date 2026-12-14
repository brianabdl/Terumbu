import { Form, Head } from '@inertiajs/react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import TeamInvitationAlert from '@/components/team-invitation-alert';
import TextLink from '@/components/text-link';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { reefButton } from '@/lib/reef-button';
import { reefInput } from '@/lib/reef-input';
import { cn } from '@/lib/utils';
import { login, privacy } from '@/routes';
import { store } from '@/routes/register';
import type { TeamInvitationContext } from '@/types';

type Props = {
    passwordRules: string;
    teamInvitation?: TeamInvitationContext | null;
};

export default function Register({ passwordRules, teamInvitation }: Props) {
    return (
        <>
            <Head title="Daftar" />

            {teamInvitation && (
                <div className="mb-6">
                    <TeamInvitationAlert
                        invitation={teamInvitation}
                        action="register"
                    />
                </div>
            )}

            <Form
                {...store.form()}
                resetOnSuccess={['password', 'password_confirmation']}
                disableWhileProcessing
                className="grid gap-5"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-2">
                            <label
                                htmlFor="name"
                                className="text-small font-semibold"
                            >
                                Nama lengkap
                            </label>
                            <Input
                                id="name"
                                type="text"
                                name="name"
                                required
                                autoFocus
                                tabIndex={1}
                                autoComplete="name"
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
                            <Input
                                id="email"
                                type="email"
                                name="email"
                                required
                                tabIndex={2}
                                autoComplete="email"
                                placeholder="nama@studio.co.id"
                                className={reefInput}
                            />
                            <InputError message={errors.email} />
                        </div>

                        <div className="grid gap-2">
                            <label
                                htmlFor="password"
                                className="text-small font-semibold"
                            >
                                Kata sandi
                            </label>
                            <PasswordInput
                                id="password"
                                name="password"
                                required
                                tabIndex={3}
                                autoComplete="new-password"
                                passwordrules={passwordRules}
                                className={reefInput}
                            />
                            <InputError message={errors.password} />
                        </div>

                        <div className="grid gap-2">
                            <label
                                htmlFor="password_confirmation"
                                className="text-small font-semibold"
                            >
                                Ulangi kata sandi
                            </label>
                            <PasswordInput
                                id="password_confirmation"
                                name="password_confirmation"
                                required
                                tabIndex={4}
                                autoComplete="new-password"
                                passwordrules={passwordRules}
                                className={reefInput}
                            />
                            <InputError
                                message={errors.password_confirmation}
                            />
                        </div>

                        <button
                            type="submit"
                            className={cn(reefButton(), 'mt-1 w-full')}
                            tabIndex={5}
                            data-test="register-user-button"
                        >
                            {processing && <Spinner />}
                            Buat akun
                        </button>
                    </>
                )}
            </Form>

            <p className="mt-6 text-small text-ink-muted">
                Dengan mendaftar, Anda menyetujui{' '}
                <TextLink
                    href={privacy()}
                    className="font-semibold text-ink decoration-line-strong"
                >
                    Kebijakan privasi
                </TextLink>{' '}
                Terumbu.
            </p>

            <p className="mt-8 text-ink-muted">
                Sudah punya akun?{' '}
                <TextLink
                    href={
                        teamInvitation
                            ? login.url({
                                  query: {
                                      invitation: teamInvitation.code,
                                  },
                              })
                            : login()
                    }
                    className="font-semibold text-ink decoration-line-strong"
                    data-test="team-invitation-login-link"
                    tabIndex={6}
                >
                    Masuk
                </TextLink>
            </p>
        </>
    );
}

Register.layout = {
    title: 'Daftarkan studio',
    description:
        'Akun ini untuk pemilik studio. Klien tidak perlu akun untuk melihat proyeknya.',
};
