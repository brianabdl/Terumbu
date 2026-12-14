import type { UrlMethodPair } from '@inertiajs/core';
import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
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
import { cn } from '@/lib/utils';
import type { StageUpdateItem } from '@/types';

/**
 * Changes a posted update's note, day and photos (SIT-004). The earlier
 * version, who changed it and when are kept, and the update shows
 * *Diubah* to the client.
 */
export default function EditUpdateDialog({
    update,
    today,
    action,
    onClose,
}: {
    update: StageUpdateItem;
    today: string;
    action: UrlMethodPair;
    onClose: () => void;
}) {
    const form = useForm<{
        note: string;
        happened_on: string;
        remove_photo_ids: number[];
    }>({
        note: update.note ?? '',
        happened_on: update.happenedOn,
        remove_photo_ids: [],
    });
    const errors = form.errors as Record<string, string | undefined>;

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.submit(action, { preserveScroll: true, onSuccess: onClose });
    };

    const toggle = (id: number) =>
        form.setData(
            'remove_photo_ids',
            form.data.remove_photo_ids.includes(id)
                ? form.data.remove_photo_ids.filter((item) => item !== id)
                : [...form.data.remove_photo_ids, id],
        );

    return (
        <Dialog
            open
            onOpenChange={(open) => !open && !form.processing && onClose()}
        >
            <DialogContent className="max-h-[92svh] overflow-y-auto rounded-sheet border-line">
                <form onSubmit={submit} className="grid gap-5">
                    <DialogHeader>
                        <DialogTitle className="text-heading font-bold">
                            Ubah kabar
                        </DialogTitle>
                        <DialogDescription className="text-body text-ink-muted">
                            Versi sebelumnya tetap tersimpan di riwayat
                            perubahan, dan klien melihat tanda Diubah.
                        </DialogDescription>
                    </DialogHeader>

                    <div className="grid gap-2">
                        <label
                            htmlFor="edit-note"
                            className="text-small font-semibold"
                        >
                            Catatan
                        </label>
                        <textarea
                            id="edit-note"
                            value={form.data.note}
                            onChange={(event) =>
                                form.setData('note', event.target.value)
                            }
                            maxLength={2000}
                            rows={4}
                            className={cn(reefInput, 'h-auto py-3')}
                        />
                        <InputError message={errors.note} />
                    </div>

                    <div className="grid gap-2">
                        <label
                            htmlFor="edit-day"
                            className="text-small font-semibold"
                        >
                            Tanggal kejadian
                        </label>
                        <input
                            id="edit-day"
                            type="date"
                            max={today}
                            value={form.data.happened_on}
                            onChange={(event) =>
                                form.setData('happened_on', event.target.value)
                            }
                            required
                            className={cn(reefInput, 'w-48')}
                        />
                        <InputError message={errors.happened_on} />
                    </div>

                    {update.photos.length > 0 && (
                        <fieldset className="grid gap-2">
                            <legend className="text-small font-semibold">
                                Foto, centang untuk menghapus
                            </legend>
                            <ul className="flex flex-wrap gap-3">
                                {update.photos.map((photo, index) => (
                                    <li key={photo.id}>
                                        <label className="grid cursor-pointer gap-1">
                                            <img
                                                src={photo.thumbnailUrl}
                                                alt={`Foto ${index + 1}`}
                                                className={cn(
                                                    'size-20 rounded-control bg-paper object-cover',
                                                    form.data.remove_photo_ids.includes(
                                                        photo.id,
                                                    ) && 'opacity-35',
                                                )}
                                            />
                                            <span className="flex min-h-11 items-center gap-2 text-small">
                                                <input
                                                    type="checkbox"
                                                    checked={form.data.remove_photo_ids.includes(
                                                        photo.id,
                                                    )}
                                                    onChange={() =>
                                                        toggle(photo.id)
                                                    }
                                                    className="size-5 accent-ink"
                                                />
                                                Hapus
                                            </span>
                                        </label>
                                    </li>
                                ))}
                            </ul>
                        </fieldset>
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
                            disabled={form.processing}
                        >
                            {form.processing && <Spinner />}
                            Simpan perubahan
                        </button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
