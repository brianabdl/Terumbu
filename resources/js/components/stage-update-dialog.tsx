import type { UrlMethodPair } from '@inertiajs/core';
import { useForm } from '@inertiajs/react';
import { ImagePlus, X } from 'lucide-react';
import type { ChangeEvent, FormEvent } from 'react';
import { useRef, useState } from 'react';
import InputError from '@/components/input-error';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { reefButton } from '@/lib/reef-button';
import { reefInput } from '@/lib/reef-input';
import { shrinkImage } from '@/lib/shrink-image';
import { cn } from '@/lib/utils';

const MAX_NOTE = 2000;

type UpdateForm = {
    note: string;
    photos: File[];
    taken_at: (string | null)[];
};

type StageUpdateDialogProps = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    stageName: string;
    maxPhotos: number;
    action: UrlMethodPair;
};

/**
 * Posts a note and photos on a stage for the client to see (STG-016,
 * STG-017). Photos are shrunk on the phone before they are sent, and the
 * note stays in the form if sending fails.
 */
export default function StageUpdateDialog({
    open,
    onOpenChange,
    stageName,
    maxPhotos,
    action,
}: StageUpdateDialogProps) {
    const form = useForm<UpdateForm>({ note: '', photos: [], taken_at: [] });
    const [previews, setPreviews] = useState<string[]>([]);
    const [preparing, setPreparing] = useState(false);
    const input = useRef<HTMLInputElement>(null);
    const errors = form.errors as Record<string, string | undefined>;
    const photoError = Object.entries(errors).find(([key]) =>
        key.startsWith('photos'),
    )?.[1];

    const addPhotos = async (event: ChangeEvent<HTMLInputElement>) => {
        const files = Array.from(event.target.files ?? []).slice(
            0,
            maxPhotos - form.data.photos.length,
        );
        event.target.value = '';

        if (files.length === 0) {
            return;
        }

        setPreparing(true);
        const shrunk = await Promise.all(
            files.map((file) => shrinkImage(file)),
        );
        setPreparing(false);

        form.setData((data) => ({
            ...data,
            photos: [...data.photos, ...shrunk.map((photo) => photo.file)],
            taken_at: [
                ...data.taken_at,
                ...shrunk.map((photo) => photo.takenAt),
            ],
        }));
        setPreviews((current) => [
            ...current,
            ...shrunk.map((photo) => URL.createObjectURL(photo.file)),
        ]);
    };

    const removePhoto = (position: number) => {
        URL.revokeObjectURL(previews[position]);
        form.setData((data) => ({
            ...data,
            photos: data.photos.filter((_, index) => index !== position),
            taken_at: data.taken_at.filter((_, index) => index !== position),
        }));
        setPreviews((current) =>
            current.filter((_, index) => index !== position),
        );
    };

    const reset = () => {
        form.reset();
        form.clearErrors();
        previews.forEach((url) => URL.revokeObjectURL(url));
        setPreviews([]);
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.submit(action, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                reset();
                onOpenChange(false);
            },
        });
    };

    const full = form.data.photos.length >= maxPhotos;

    return (
        <Dialog
            open={open}
            onOpenChange={(next) => {
                if (!next && form.processing) {
                    return;
                }

                onOpenChange(next);
            }}
        >
            <DialogContent className="rounded-sheet border-line">
                <form onSubmit={submit} className="grid gap-6">
                    <DialogHeader>
                        <DialogTitle className="text-heading font-bold">
                            Tambah kabar
                        </DialogTitle>
                        <DialogDescription className="text-body text-ink-muted">
                            Untuk tahap {stageName}. Klien melihat catatan dan
                            foto ini di halaman proyeknya.
                        </DialogDescription>
                    </DialogHeader>

                    <div className="grid gap-2">
                        <label
                            htmlFor="update-note"
                            className="text-small font-semibold"
                        >
                            Catatan
                        </label>
                        <textarea
                            id="update-note"
                            value={form.data.note}
                            onChange={(event) =>
                                form.setData('note', event.target.value)
                            }
                            maxLength={MAX_NOTE}
                            rows={4}
                            placeholder="Pengukuran lahan selesai. Batas tanah sudah dipatok."
                            aria-invalid={errors.note ? true : undefined}
                            className={cn(reefInput, 'h-auto py-3')}
                        />
                        <p className="text-small text-ink-muted tabular-nums">
                            {form.data.note.length} dari {MAX_NOTE} karakter
                        </p>
                        <InputError message={errors.note} />
                    </div>

                    <fieldset className="grid gap-3">
                        <legend className="text-small font-semibold">
                            Foto ({form.data.photos.length} dari {maxPhotos})
                        </legend>

                        {previews.length > 0 && (
                            <ul className="grid grid-cols-4 gap-2 sm:grid-cols-5">
                                {previews.map((url, position) => (
                                    <li key={url} className="relative">
                                        <img
                                            src={url}
                                            alt={`Foto ${position + 1}`}
                                            className="aspect-square w-full rounded-control bg-paper object-cover"
                                        />
                                        <button
                                            type="button"
                                            onClick={() =>
                                                removePhoto(position)
                                            }
                                            aria-label={`Hapus foto ${position + 1}`}
                                            className="absolute -top-2 -right-2 flex size-8 items-center justify-center rounded-full border border-line-strong bg-white text-ink hover:bg-paper focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-focus"
                                        >
                                            <X
                                                aria-hidden="true"
                                                className="size-4"
                                            />
                                        </button>
                                    </li>
                                ))}
                            </ul>
                        )}

                        <input
                            ref={input}
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            multiple
                            onChange={addPhotos}
                            className="sr-only"
                            id="update-photos"
                            tabIndex={-1}
                        />
                        <button
                            type="button"
                            onClick={() => input.current?.click()}
                            disabled={full || preparing}
                            className={reefButton({
                                variant: 'outline',
                                className: 'w-fit',
                            })}
                        >
                            {preparing ? (
                                <Spinner />
                            ) : (
                                <ImagePlus aria-hidden="true" />
                            )}
                            {preparing ? 'Menyiapkan foto' : 'Pilih foto'}
                        </button>
                        <InputError message={photoError} />
                    </fieldset>

                    {form.progress && (
                        <div
                            role="progressbar"
                            aria-label="Mengirim kabar"
                            aria-valuenow={form.progress.percentage ?? 0}
                            aria-valuemin={0}
                            aria-valuemax={100}
                            className="h-1.5 overflow-hidden rounded-full bg-line"
                        >
                            <div
                                className="h-full bg-ink transition-[width] duration-150 ease-reef"
                                style={{
                                    width: `${form.progress.percentage ?? 0}%`,
                                }}
                            />
                        </div>
                    )}

                    <DialogFooter className="gap-2">
                        <DialogClose asChild>
                            <button
                                type="button"
                                className={reefButton({ variant: 'outline' })}
                                disabled={form.processing}
                            >
                                Batal
                            </button>
                        </DialogClose>
                        <button
                            type="submit"
                            className={reefButton()}
                            disabled={form.processing || preparing}
                        >
                            {form.processing && <Spinner />}
                            Tambahkan kabar
                        </button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
