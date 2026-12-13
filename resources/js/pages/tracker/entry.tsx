import { Head, Link, useForm } from '@inertiajs/react';
import { CircleAlert, Clock } from 'lucide-react';
import type { FormEvent } from 'react';
import DeviceProjectList from '@/components/device-project-list';
import type { DeviceProject } from '@/components/device-project-list';
import InputError from '@/components/input-error';
import { Spinner } from '@/components/ui/spinner';
import { reefButton } from '@/lib/reef-button';
import { reefInput } from '@/lib/reef-input';
import { cn } from '@/lib/utils';
import { privacy } from '@/routes';
import { open } from '@/routes/tracker';

type Props = {
    code: string;
    notice: string | null;
    deviceProjects: DeviceProject[];
};

/**
 * *Lacak proyek* (TRK-001 to TRK-006): the client opens their project with
 * the code from the studio's message and their WhatsApp number. Designed
 * at 360px first, for people arriving from a WhatsApp link.
 */
export default function TrackerEntry({ code, notice, deviceProjects }: Props) {
    const form = useForm({ code, whatsapp: '' });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.submit(open(), { onError: () => form.reset('whatsapp') });
    };

    return (
        <>
            <Head title="Lacak proyek" />

            <header className="bg-ink bg-drafting-grid text-white">
                <div className="mx-auto max-w-[480px] px-5 pt-10 pb-24">
                    <h1 className="text-title font-bold">Lacak proyek</h1>
                    <p className="mt-3 text-subheading text-white/80">
                        Lihat sampai mana proyek Anda, tanpa perlu bertanya di
                        WhatsApp.
                    </p>
                </div>
            </header>

            <main className="mx-auto -mt-16 max-w-[480px] px-3 sm:px-5">
                <div className="rounded-sheet border border-line bg-white p-5 sm:p-8">
                    {notice && (
                        <p
                            role="status"
                            className="mb-6 flex gap-3 rounded-panel border border-line bg-paper px-4 py-3"
                        >
                            <Clock
                                aria-hidden="true"
                                className="mt-1 size-4 shrink-0"
                            />
                            {notice}
                        </p>
                    )}

                    <form onSubmit={submit} className="grid gap-6" noValidate>
                        {form.errors.code && (
                            <p
                                role="alert"
                                className="flex gap-3 rounded-panel bg-danger-soft px-4 py-3 text-danger"
                            >
                                <CircleAlert
                                    aria-hidden="true"
                                    className="mt-1 size-4 shrink-0"
                                />
                                {form.errors.code}
                            </p>
                        )}

                        <div className="grid gap-2">
                            <label
                                htmlFor="tracker-code"
                                className="text-small font-semibold"
                            >
                                Kode proyek
                            </label>
                            <input
                                id="tracker-code"
                                value={form.data.code}
                                onChange={(event) =>
                                    form.setData(
                                        'code',
                                        event.target.value.toUpperCase(),
                                    )
                                }
                                autoCapitalize="characters"
                                autoComplete="off"
                                spellCheck={false}
                                placeholder="TRB-7K2M"
                                required
                                aria-invalid={
                                    form.errors.code ? true : undefined
                                }
                                className={cn(
                                    reefInput,
                                    'h-12 font-semibold tracking-[0.08em] tabular-nums',
                                )}
                            />
                            <p className="text-small text-ink-muted">
                                Ada di pesan WhatsApp dari studio.
                            </p>
                        </div>

                        <div className="grid gap-2">
                            <label
                                htmlFor="tracker-whatsapp"
                                className="text-small font-semibold"
                            >
                                Nomor WhatsApp Anda
                            </label>
                            <input
                                id="tracker-whatsapp"
                                type="tel"
                                inputMode="tel"
                                value={form.data.whatsapp}
                                onChange={(event) =>
                                    form.setData('whatsapp', event.target.value)
                                }
                                autoComplete="tel"
                                placeholder="0812 3456 7890"
                                required
                                autoFocus={code !== ''}
                                aria-invalid={
                                    form.errors.code ? true : undefined
                                }
                                className={cn(reefInput, 'h-12 tabular-nums')}
                            />
                            <InputError message={form.errors.whatsapp} />
                        </div>

                        <button
                            type="submit"
                            className={cn(reefButton(), 'w-full')}
                            disabled={form.processing}
                        >
                            {form.processing && <Spinner />}
                            Buka proyek
                        </button>

                        <p className="text-small text-ink-muted">
                            Dengan membuka proyek, Anda menyetujui{' '}
                            <Link
                                href={privacy()}
                                className="font-semibold text-ink underline decoration-line-strong underline-offset-4"
                            >
                                Kebijakan privasi
                            </Link>{' '}
                            Terumbu.
                        </p>
                    </form>
                </div>

                {deviceProjects.length > 0 && (
                    <section
                        aria-labelledby="device-projects"
                        className="mt-8 px-2"
                    >
                        <h2
                            id="device-projects"
                            className="text-subheading font-semibold"
                        >
                            Sudah dibuka di perangkat ini
                        </h2>
                        <DeviceProjectList projects={deviceProjects} />
                    </section>
                )}
            </main>
        </>
    );
}
