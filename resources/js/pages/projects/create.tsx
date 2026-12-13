import { Head, Link, useForm, usePage } from '@inertiajs/react';
import type { FormEvent, ReactNode } from 'react';
import { useMemo, useState } from 'react';
import InputError from '@/components/input-error';
import PageHeader from '@/components/page-header';
import RupiahInput from '@/components/rupiah-input';
import { Spinner } from '@/components/ui/spinner';
import { reefButton } from '@/lib/reef-button';
import { reefInput } from '@/lib/reef-input';
import { cn } from '@/lib/utils';
import { index, store } from '@/routes/projects';
import type { Option } from '@/types';

type ClientOption = {
    id: number;
    name: string;
    whatsappNumber: string;
    whatsappDisplay: string;
};

type Props = {
    clients: ClientOption[];
    templates: { id: number; name: string; stageCount: number }[];
    types: Option[];
    today: string;
};

type ProjectForm = {
    client_id: number | null;
    client_name: string;
    client_whatsapp: string;
    client_consent: boolean;
    title: string;
    type: string;
    address: string;
    city: string;
    value: number | null;
    start_date: string;
    target_date: string;
    stage_template_id: number | null;
};

/** Mirrors App\Support\WhatsApp::normalize, to spot a returning client. */
function normalizeWhatsApp(input: string): string | null {
    const match = /^(?:\+62|62|0)(8\d{8,11})$/.exec(
        input.replace(/[\s\-().]/g, ''),
    );

    return match ? `+62${match[1]}` : null;
}

/**
 * *Buat proyek* (PRJ-001): the client, what is built, where, for how much
 * and by when, and the template its stages come from.
 */
export default function ProjectCreate({
    clients,
    templates,
    types,
    today,
}: Props) {
    const { currentTeam } = usePage().props;
    const studio = currentTeam?.slug ?? '';
    const [clientMode, setClientMode] = useState<'new' | 'existing'>('new');

    const form = useForm<ProjectForm>({
        client_id: null,
        client_name: '',
        client_whatsapp: '',
        client_consent: false,
        title: '',
        type: types[0]?.value ?? '',
        address: '',
        city: '',
        value: null,
        start_date: today,
        target_date: '',
        stage_template_id: templates[0]?.id ?? null,
    });
    const errors = form.errors as Partial<Record<string, string>>;

    const knownClient = useMemo(() => {
        const number = normalizeWhatsApp(form.data.client_whatsapp);

        return number
            ? clients.find((client) => client.whatsappNumber === number)
            : undefined;
    }, [clients, form.data.client_whatsapp]);

    const chooseKnownClient = (client: ClientOption) => {
        setClientMode('existing');
        form.setData((data) => ({
            ...data,
            client_id: client.id,
            client_name: '',
            client_whatsapp: '',
            client_consent: false,
        }));
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.transform((data) =>
            clientMode === 'existing'
                ? {
                      ...data,
                      client_name: undefined,
                      client_whatsapp: undefined,
                      client_consent: undefined,
                  }
                : { ...data, client_id: undefined },
        );
        form.submit(store({ current_team: studio }));
    };

    return (
        <>
            <Head title="Buat proyek" />

            <PageHeader
                title="Buat proyek"
                description="Setelah disimpan, proyek mendapat kode seperti TRB-7K2M yang dipakai klien untuk membuka proyeknya."
            />

            <form onSubmit={submit} className="mt-8 grid max-w-3xl gap-12">
                <Section title="Klien">
                    {clients.length > 0 && (
                        <div
                            role="radiogroup"
                            aria-label="Klien"
                            className="grid gap-2 sm:grid-cols-2"
                        >
                            {(
                                [
                                    ['new', 'Klien baru'],
                                    ['existing', 'Klien lama'],
                                ] as const
                            ).map(([mode, label]) => (
                                <label
                                    key={mode}
                                    className="flex min-h-12 cursor-pointer items-center gap-3 rounded-control border border-line-strong px-4 transition-colors duration-150 ease-reef hover:border-ink has-checked:border-ink has-checked:bg-paper has-checked:font-semibold"
                                >
                                    <input
                                        type="radio"
                                        name="client_mode"
                                        checked={clientMode === mode}
                                        onChange={() => setClientMode(mode)}
                                        className="size-4 accent-ink"
                                    />
                                    {label}
                                </label>
                            ))}
                        </div>
                    )}

                    {clientMode === 'existing' ? (
                        <Field
                            id="client_id"
                            label="Pilih klien"
                            error={errors.client_id}
                        >
                            <select
                                id="client_id"
                                value={form.data.client_id ?? ''}
                                onChange={(event) =>
                                    form.setData(
                                        'client_id',
                                        event.target.value === ''
                                            ? null
                                            : Number(event.target.value),
                                    )
                                }
                                required
                                className={reefInput}
                            >
                                <option value="">Pilih klien</option>
                                {clients.map((client) => (
                                    <option key={client.id} value={client.id}>
                                        {client.name}, {client.whatsappDisplay}
                                    </option>
                                ))}
                            </select>
                        </Field>
                    ) : (
                        <>
                            <div className="grid gap-6 sm:grid-cols-2">
                                <Field
                                    id="client_name"
                                    label="Nama klien"
                                    error={errors.client_name}
                                >
                                    <input
                                        id="client_name"
                                        value={form.data.client_name}
                                        onChange={(event) =>
                                            form.setData(
                                                'client_name',
                                                event.target.value,
                                            )
                                        }
                                        required
                                        autoComplete="off"
                                        placeholder="Hendra Wijaya"
                                        className={reefInput}
                                    />
                                </Field>
                                <Field
                                    id="client_whatsapp"
                                    label="Nomor WhatsApp klien"
                                    error={errors.client_whatsapp}
                                >
                                    <input
                                        id="client_whatsapp"
                                        type="tel"
                                        inputMode="tel"
                                        value={form.data.client_whatsapp}
                                        onChange={(event) =>
                                            form.setData(
                                                'client_whatsapp',
                                                event.target.value,
                                            )
                                        }
                                        required
                                        autoComplete="off"
                                        placeholder="0812 3456 7890"
                                        className={cn(
                                            reefInput,
                                            'tabular-nums',
                                        )}
                                    />
                                </Field>
                            </div>

                            {knownClient && (
                                <div
                                    role="status"
                                    className="flex flex-wrap items-center justify-between gap-3 rounded-panel border border-line bg-paper p-4"
                                >
                                    <p>
                                        Nomor ini sudah terdaftar atas nama{' '}
                                        <strong>{knownClient.name}</strong>.
                                        Pakai data klien ini?
                                    </p>
                                    <button
                                        type="button"
                                        className={reefButton({
                                            variant: 'outline',
                                            size: 'sm',
                                        })}
                                        onClick={() =>
                                            chooseKnownClient(knownClient)
                                        }
                                    >
                                        Pakai data {knownClient.name}
                                    </button>
                                </div>
                            )}

                            <div className="grid gap-2">
                                <label className="flex min-h-11 cursor-pointer items-start gap-3">
                                    <input
                                        type="checkbox"
                                        checked={form.data.client_consent}
                                        onChange={(event) =>
                                            form.setData(
                                                'client_consent',
                                                event.target.checked,
                                            )
                                        }
                                        className="mt-1 size-5 shrink-0 accent-ink"
                                    />
                                    <span>
                                        Klien setuju nama dan nomor WhatsApp-nya
                                        dicatat di Terumbu untuk proyek ini.
                                    </span>
                                </label>
                                <InputError message={errors.client_consent} />
                            </div>
                        </>
                    )}
                </Section>

                <Section title="Proyek">
                    <Field id="title" label="Nama proyek" error={errors.title}>
                        <input
                            id="title"
                            value={form.data.title}
                            onChange={(event) =>
                                form.setData('title', event.target.value)
                            }
                            required
                            placeholder="Rumah tinggal Cempaka"
                            className={reefInput}
                        />
                    </Field>

                    <fieldset className="grid gap-2">
                        <legend className="mb-2 text-small font-semibold">
                            Jenis pekerjaan
                        </legend>
                        <div className="grid gap-2 sm:grid-cols-2">
                            {types.map((type) => (
                                <label
                                    key={type.value}
                                    className="flex min-h-12 cursor-pointer items-center gap-3 rounded-control border border-line-strong px-4 transition-colors duration-150 ease-reef hover:border-ink has-checked:border-ink has-checked:bg-paper has-checked:font-semibold"
                                >
                                    <input
                                        type="radio"
                                        name="type"
                                        value={type.value}
                                        checked={form.data.type === type.value}
                                        onChange={() =>
                                            form.setData('type', type.value)
                                        }
                                        className="size-4 accent-ink"
                                    />
                                    {type.label}
                                </label>
                            ))}
                        </div>
                        <InputError message={errors.type} />
                    </fieldset>

                    <div className="grid gap-6 sm:grid-cols-[minmax(0,1fr)_14rem]">
                        <Field
                            id="address"
                            label="Alamat lokasi"
                            error={errors.address}
                        >
                            <input
                                id="address"
                                value={form.data.address}
                                onChange={(event) =>
                                    form.setData('address', event.target.value)
                                }
                                required
                                placeholder="Jl. Cempaka No. 12"
                                className={reefInput}
                            />
                        </Field>
                        <Field id="city" label="Kota" error={errors.city}>
                            <input
                                id="city"
                                value={form.data.city}
                                onChange={(event) =>
                                    form.setData('city', event.target.value)
                                }
                                required
                                placeholder="Malang"
                                className={reefInput}
                            />
                        </Field>
                    </div>
                </Section>

                <Section title="Nilai dan jadwal">
                    <Field
                        id="value"
                        label="Nilai proyek"
                        error={errors.value}
                        hint="Total yang disepakati dengan klien, dalam rupiah."
                    >
                        <RupiahInput
                            id="value"
                            value={form.data.value}
                            onChange={(value) => form.setData('value', value)}
                            invalid={Boolean(errors.value)}
                            describedBy="value-hint"
                        />
                    </Field>

                    <div className="grid gap-6 sm:grid-cols-2">
                        <Field
                            id="start_date"
                            label="Tanggal mulai"
                            error={errors.start_date}
                        >
                            <input
                                id="start_date"
                                type="date"
                                value={form.data.start_date}
                                onChange={(event) =>
                                    form.setData(
                                        'start_date',
                                        event.target.value,
                                    )
                                }
                                required
                                className={reefInput}
                            />
                        </Field>
                        <Field
                            id="target_date"
                            label="Target selesai"
                            error={errors.target_date}
                        >
                            <input
                                id="target_date"
                                type="date"
                                value={form.data.target_date}
                                min={form.data.start_date}
                                onChange={(event) =>
                                    form.setData(
                                        'target_date',
                                        event.target.value,
                                    )
                                }
                                required
                                className={reefInput}
                            />
                        </Field>
                    </div>
                </Section>

                <Section title="Tahap">
                    <Field
                        id="stage_template_id"
                        label="Template tahap"
                        error={errors.stage_template_id}
                        hint="Tahap disalin ke proyek ini dan bisa diubah nanti."
                    >
                        <select
                            id="stage_template_id"
                            value={form.data.stage_template_id ?? ''}
                            onChange={(event) =>
                                form.setData(
                                    'stage_template_id',
                                    Number(event.target.value),
                                )
                            }
                            required
                            aria-describedby="stage_template_id-hint"
                            className={reefInput}
                        >
                            {templates.map((template) => (
                                <option key={template.id} value={template.id}>
                                    {template.name} ({template.stageCount}{' '}
                                    tahap)
                                </option>
                            ))}
                        </select>
                    </Field>
                </Section>

                <div className="flex flex-wrap gap-3 border-t border-line pt-6">
                    <button
                        type="submit"
                        className={reefButton()}
                        disabled={form.processing}
                        data-test="create-project-button"
                    >
                        {form.processing && <Spinner />}
                        Simpan proyek
                    </button>
                    <Link
                        href={index({ current_team: studio })}
                        className={reefButton({ variant: 'outline' })}
                    >
                        Batal
                    </Link>
                </div>
            </form>
        </>
    );
}

function Section({ title, children }: { title: string; children: ReactNode }) {
    return (
        <fieldset className="grid gap-6">
            <legend className="mb-4 w-full border-b border-line pb-2 text-subheading font-semibold">
                {title}
            </legend>
            {children}
        </fieldset>
    );
}

function Field({
    id,
    label,
    error,
    hint,
    children,
}: {
    id: string;
    label: string;
    error?: string;
    hint?: string;
    children: ReactNode;
}) {
    return (
        <div className="grid content-start gap-2">
            <label htmlFor={id} className="text-small font-semibold">
                {label}
            </label>
            {children}
            {hint && (
                <p id={`${id}-hint`} className="text-small text-ink-muted">
                    {hint}
                </p>
            )}
            <InputError message={error} />
        </div>
    );
}
