import { ImageUp } from 'lucide-react';
import { useEffect, useState } from 'react';
import InputError from '@/components/input-error';
import StudioMark from '@/components/studio-mark';
import { reefInput } from '@/lib/reef-input';
import { cn } from '@/lib/utils';
import type { CategoryOption } from '@/types';

type StudioFieldsProps = {
    errors: Partial<Record<string, string>>;
    categories: CategoryOption[];
    defaults?: {
        name: string;
        category: string | null;
        city: string | null;
        whatsappNumber: string | null;
        logoUrl: string | null;
    };
};

/**
 * The studio's identity, shown to every client on the tracker and in
 * WhatsApp messages (WSP-001 to WSP-004). Used to create and to edit.
 */
export default function StudioFields({
    errors,
    categories,
    defaults,
}: StudioFieldsProps) {
    const [name, setName] = useState(defaults?.name ?? '');
    const [logoPreview, setLogoPreview] = useState<string | null>(
        defaults?.logoUrl ?? null,
    );
    const [removeLogo, setRemoveLogo] = useState(false);

    useEffect(() => {
        return () => {
            if (logoPreview?.startsWith('blob:')) {
                URL.revokeObjectURL(logoPreview);
            }
        };
    }, [logoPreview]);

    return (
        <div className="grid gap-6">
            <div className="grid content-start gap-2">
                <label htmlFor="name" className="text-small font-semibold">
                    Nama studio
                </label>
                <input
                    id="name"
                    name="name"
                    required
                    autoFocus={!defaults}
                    autoComplete="organization"
                    placeholder="Studio Ruang Lapang"
                    value={name}
                    onChange={(event) => setName(event.target.value)}
                    aria-invalid={errors.name ? true : undefined}
                    className={reefInput}
                />
                <InputError message={errors.name} />
            </div>

            <fieldset className="grid gap-2">
                <legend className="mb-2 text-small font-semibold">
                    Jenis usaha
                </legend>
                <div className="grid gap-2 sm:grid-cols-2">
                    {categories.map((category) => (
                        <label
                            key={category.value}
                            className="flex min-h-12 cursor-pointer items-center gap-3 rounded-control border border-line-strong bg-white px-4 transition-colors duration-150 ease-reef hover:border-ink has-checked:border-ink has-checked:bg-paper has-checked:font-semibold has-focus-visible:outline-3 has-focus-visible:outline-offset-2 has-focus-visible:outline-focus"
                        >
                            <input
                                type="radio"
                                name="category"
                                value={category.value}
                                required
                                defaultChecked={
                                    defaults?.category === category.value
                                }
                                className="size-4 accent-ink focus-visible:outline-none"
                            />
                            {category.label}
                        </label>
                    ))}
                </div>
                <InputError message={errors.category} />
            </fieldset>

            <div className="grid gap-6 sm:grid-cols-2">
                <div className="grid content-start gap-2">
                    <label htmlFor="city" className="text-small font-semibold">
                        Kota
                    </label>
                    <input
                        id="city"
                        name="city"
                        required
                        autoComplete="address-level2"
                        placeholder="Malang"
                        defaultValue={defaults?.city ?? ''}
                        aria-invalid={errors.city ? true : undefined}
                        className={reefInput}
                    />
                    <InputError message={errors.city} />
                </div>

                <div className="grid content-start gap-2">
                    <label
                        htmlFor="whatsapp_number"
                        className="text-small font-semibold"
                    >
                        Nomor WhatsApp studio
                    </label>
                    <input
                        id="whatsapp_number"
                        name="whatsapp_number"
                        type="tel"
                        inputMode="tel"
                        required
                        autoComplete="tel"
                        placeholder="0812 3456 7890"
                        defaultValue={defaults?.whatsappNumber ?? ''}
                        aria-describedby="whatsapp_number-hint"
                        aria-invalid={errors.whatsapp_number ? true : undefined}
                        className={cn(reefInput, 'tabular-nums')}
                    />
                    <p
                        id="whatsapp_number-hint"
                        className="text-small text-ink-muted"
                    >
                        Klien menghubungi studio lewat nomor ini.
                    </p>
                    <InputError message={errors.whatsapp_number} />
                </div>
            </div>

            <div className="grid content-start gap-2">
                <span className="text-small font-semibold" id="logo-label">
                    Logo{' '}
                    <span className="font-normal text-ink-muted">
                        (tidak wajib)
                    </span>
                </span>
                <div className="flex flex-wrap items-center gap-4 rounded-panel border border-line p-4">
                    <StudioMark
                        name={name || 'Studio'}
                        logoUrl={removeLogo ? null : logoPreview}
                        className="size-14"
                    />
                    <div className="grid flex-1 gap-1">
                        <label
                            htmlFor="logo"
                            className="flex min-h-11 w-fit cursor-pointer items-center gap-2 rounded-control border border-line-strong bg-white px-4 font-semibold transition-colors duration-150 ease-reef hover:border-ink hover:bg-paper has-focus-visible:outline-3 has-focus-visible:outline-offset-2 has-focus-visible:outline-focus"
                        >
                            <ImageUp className="size-4.5" aria-hidden="true" />
                            {logoPreview ? 'Ganti logo' : 'Pilih logo'}
                            <input
                                id="logo"
                                name="logo"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                aria-labelledby="logo-label"
                                className="sr-only"
                                onChange={(event) => {
                                    const file = event.target.files?.[0];

                                    if (file) {
                                        setLogoPreview(
                                            URL.createObjectURL(file),
                                        );
                                        setRemoveLogo(false);
                                    }
                                }}
                            />
                        </label>
                        <p className="text-small text-ink-muted">
                            JPG, PNG atau WebP, maksimal 2 MB. Logo persegi
                            tampil paling rapi.
                        </p>
                    </div>
                    {defaults?.logoUrl && !removeLogo && (
                        <button
                            type="button"
                            onClick={() => {
                                setRemoveLogo(true);
                                setLogoPreview(null);
                            }}
                            className="min-h-11 text-small font-semibold text-danger underline underline-offset-4"
                        >
                            Hapus logo
                        </button>
                    )}
                </div>
                {removeLogo && (
                    <input type="hidden" name="remove_logo" value="1" />
                )}
                <InputError message={errors.logo} />
            </div>
        </div>
    );
}
