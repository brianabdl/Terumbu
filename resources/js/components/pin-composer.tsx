import type { UrlMethodPair } from '@inertiajs/core';
import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import {
    Sheet,
    SheetClose,
    SheetContent,
    SheetDescription,
    SheetTitle,
} from '@/components/ui/sheet';
import { Spinner } from '@/components/ui/spinner';
import { reefButton } from '@/lib/reef-button';
import { reefInput } from '@/lib/reef-input';
import { cn } from '@/lib/utils';
import type { CameraView, DesignPoint } from '@/types';

type PinComposerProps = {
    title: string;
    description: string;
    action: UrlMethodPair;
    point: DesignPoint | null;
    camera: CameraView | null;
    designVersionId?: number;
    allowPhoto?: boolean;
    /** A warning shown before saving, such as an exhausted allowance (RVA-006). */
    warning?: string | null;
    submitLabel: string;
    onClose: () => void;
};

/**
 * The note for a new pin or general note, as a bottom sheet (F04 §8). The
 * typed text stays if saving fails, so nothing is lost on a weak
 * connection (F04 §6).
 */
export default function PinComposer({
    title,
    description,
    action,
    point,
    camera,
    designVersionId,
    allowPhoto = true,
    warning,
    submitLabel,
    onClose,
}: PinComposerProps) {
    const form = useForm<{
        note: string;
        photo: File | null;
        point: DesignPoint | null;
        camera: CameraView | null;
        design_version_id?: number;
    }>({
        note: '',
        photo: null,
        point,
        camera,
        design_version_id: designVersionId,
    });
    const errors = form.errors as Record<string, string | undefined>;

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.submit(action, { preserveScroll: true, onSuccess: onClose });
    };

    return (
        <Sheet
            open
            onOpenChange={(open) => !open && !form.processing && onClose()}
        >
            <SheetContent
                side="bottom"
                className="rounded-t-sheet border-line bg-white p-0 shadow-none md:bottom-6 md:mx-auto md:w-full md:max-w-[480px] md:rounded-sheet md:border"
            >
                <form
                    onSubmit={submit}
                    className="mx-auto grid w-full max-w-[480px] gap-5 px-5 pt-6 pb-[max(1.5rem,env(safe-area-inset-bottom))]"
                >
                    <div className="grid gap-2 pr-8">
                        <SheetTitle className="text-heading font-bold text-ink">
                            {title}
                        </SheetTitle>
                        <SheetDescription className="text-body text-ink-muted">
                            {description}
                        </SheetDescription>
                    </div>

                    {warning && (
                        <p
                            role="alert"
                            className="rounded-panel bg-waiting-soft px-4 py-3 text-waiting"
                        >
                            {warning}
                        </p>
                    )}

                    <div className="grid gap-2">
                        <label
                            htmlFor="pin-note"
                            className="text-small font-semibold"
                        >
                            Apa yang ingin diubah?
                        </label>
                        <textarea
                            id="pin-note"
                            value={form.data.note}
                            onChange={(event) =>
                                form.setData('note', event.target.value)
                            }
                            maxLength={1000}
                            rows={4}
                            required
                            autoFocus
                            placeholder="Atap dibuat lebih landai."
                            className={cn(reefInput, 'h-auto py-3')}
                        />
                        <InputError
                            message={errors.note ?? errors.design_version_id}
                        />
                    </div>

                    {allowPhoto && (
                        <div className="grid gap-2">
                            <label
                                htmlFor="pin-photo"
                                className="text-small font-semibold"
                            >
                                Foto contoh (boleh kosong)
                            </label>
                            <input
                                id="pin-photo"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                onChange={(event) =>
                                    form.setData(
                                        'photo',
                                        event.target.files?.[0] ?? null,
                                    )
                                }
                                className={cn(reefInput, 'h-auto py-2.5')}
                            />
                            <InputError message={errors.photo} />
                        </div>
                    )}

                    <div className="grid gap-3 sm:grid-cols-2">
                        <button
                            type="submit"
                            className={cn(reefButton(), 'w-full sm:order-2')}
                            disabled={form.processing}
                        >
                            {form.processing && <Spinner />}
                            {submitLabel}
                        </button>
                        <SheetClose asChild>
                            <button
                                type="button"
                                className={cn(
                                    reefButton({ variant: 'outline' }),
                                    'w-full sm:order-1',
                                )}
                                disabled={form.processing}
                            >
                                Batal
                            </button>
                        </SheetClose>
                    </div>
                </form>
            </SheetContent>
        </Sheet>
    );
}
