import { router } from '@inertiajs/react';
import { Check, CircleAlert, ImagePlus, RotateCw, X } from 'lucide-react';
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
import { firstError, sendForm } from '@/lib/upload';
import { cn } from '@/lib/utils';

const MAX_NOTE = 2000;

type PhotoState = {
    key: number;
    file: File;
    takenAt: string | null;
    preview: string;
    state: 'pending' | 'uploading' | 'done' | 'failed';
    progress: number;
    error: string | null;
};

type StageUpdateDialogProps = {
    stageName: string;
    /** Construction stages post site updates: a started stage and a photo. */
    isSite: boolean;
    maxPhotos: number;
    today: string;
    createUrl: string;
    photoUrl: (updateId: number) => string;
    onClose: () => void;
};

let nextKey = 0;

/**
 * Posts a note and photos on a stage (STG-016, SIT-001, SIT-006). The note
 * is saved first, then each photo is sent alone with its own progress, so a
 * weak connection loses nothing: a failed photo offers *Coba lagi* and the
 * note stays.
 */
export default function StageUpdateDialog({
    stageName,
    isSite,
    maxPhotos,
    today,
    createUrl,
    photoUrl,
    onClose,
}: StageUpdateDialogProps) {
    const [note, setNote] = useState('');
    const [day, setDay] = useState(today);
    const [photos, setPhotos] = useState<PhotoState[]>([]);
    const [updateId, setUpdateId] = useState<number | null>(null);
    const [busy, setBusy] = useState(false);
    const [preparing, setPreparing] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});
    const input = useRef<HTMLInputElement>(null);

    const patchPhoto = (key: number, changes: Partial<PhotoState>) =>
        setPhotos((current) =>
            current.map((photo) =>
                photo.key === key ? { ...photo, ...changes } : photo,
            ),
        );

    const addPhotos = async (event: ChangeEvent<HTMLInputElement>) => {
        const files = Array.from(event.target.files ?? []).slice(
            0,
            maxPhotos - photos.length,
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
        setPhotos((current) => [
            ...current,
            ...shrunk.map((item): PhotoState => ({
                key: nextKey++,
                file: item.file,
                takenAt: item.takenAt,
                preview: URL.createObjectURL(item.file),
                state: 'pending',
                progress: 0,
                error: null,
            })),
        ]);
    };

    const removePhoto = (key: number) => {
        const photo = photos.find((item) => item.key === key);

        if (photo) {
            URL.revokeObjectURL(photo.preview);
        }

        setPhotos((current) => current.filter((item) => item.key !== key));
    };

    const uploadPhoto = async (id: number, photo: PhotoState) => {
        patchPhoto(photo.key, { state: 'uploading', progress: 0, error: null });
        const body = new FormData();
        body.append('photo', photo.file);

        if (photo.takenAt) {
            body.append('taken_at', photo.takenAt);
        }

        const result = await sendForm(photoUrl(id), body, (progress) =>
            patchPhoto(photo.key, { progress }),
        );

        patchPhoto(photo.key, {
            state: result.ok ? 'done' : 'failed',
            progress: result.ok ? 100 : 0,
            error: result.ok
                ? null
                : (firstError(result) ??
                  'Foto belum terkirim. Periksa koneksi, lalu coba lagi.'),
        });

        return result.ok;
    };

    const finish = () => {
        photos.forEach((photo) => URL.revokeObjectURL(photo.preview));
        router.reload({ onFinish: onClose });
    };

    const submit = async (event: FormEvent) => {
        event.preventDefault();
        setBusy(true);
        setErrors({});

        let id = updateId;

        if (id === null) {
            const body = new FormData();
            body.append('note', note);
            body.append('happened_on', day);
            body.append('photo_count', String(photos.length));
            const created = await sendForm(createUrl, body);

            if (!created.ok || created.data.id === undefined) {
                const fields = created.data.errors ?? {};
                setErrors({
                    note:
                        fields.note?.[0] ??
                        fields.photo_count?.[0] ??
                        (created.status === 0 || created.status >= 500
                            ? 'Kabar belum tersimpan. Periksa koneksi, lalu coba lagi. Catatan Anda tetap di sini.'
                            : (created.data.message ?? '')),
                    photos: fields.photos?.[0] ?? '',
                    happened_on: fields.happened_on?.[0] ?? '',
                });
                setBusy(false);

                return;
            }

            id = created.data.id;
            setUpdateId(id);
        }

        const results: boolean[] = [];

        for (const photo of photos.filter((item) => item.state !== 'done')) {
            results.push(await uploadPhoto(id, photo));
        }

        setBusy(false);

        if (results.every(Boolean)) {
            finish();
        }
    };

    const retry = async (photo: PhotoState) => {
        if (updateId === null) {
            return;
        }

        setBusy(true);
        const ok = await uploadPhoto(updateId, photo);
        setBusy(false);

        if (
            ok &&
            photos.every(
                (item) => item.key === photo.key || item.state === 'done',
            )
        ) {
            finish();
        }
    };

    const posted = updateId !== null;
    const failed = photos.some((photo) => photo.state === 'failed');
    const full = photos.length >= maxPhotos;

    return (
        <Dialog
            open
            onOpenChange={(open) => {
                if (open || busy) {
                    return;
                }

                // The note is already saved once an update exists.
                if (posted) {
                    finish();
                } else {
                    onClose();
                }
            }}
        >
            <DialogContent className="max-h-[92svh] overflow-y-auto rounded-sheet border-line">
                <form onSubmit={submit} className="grid gap-6">
                    <DialogHeader>
                        <DialogTitle className="text-heading font-bold">
                            {isSite ? 'Tambah kabar lapangan' : 'Tambah kabar'}
                        </DialogTitle>
                        <DialogDescription className="text-body text-ink-muted">
                            Untuk tahap {stageName}. Klien melihat catatan dan
                            foto ini di halaman proyeknya.
                        </DialogDescription>
                    </DialogHeader>

                    {posted && (
                        <p
                            role="status"
                            className="flex gap-3 rounded-panel bg-success-soft px-4 py-3 text-success"
                        >
                            <Check
                                aria-hidden="true"
                                className="mt-1 size-4 shrink-0"
                            />
                            <span>
                                Catatan sudah tersimpan.
                                {failed &&
                                    ' Ada foto yang belum terkirim. Kirim ulang, atau selesai dan tambahkan lagi nanti.'}
                            </span>
                        </p>
                    )}

                    <div className="grid gap-2">
                        <label
                            htmlFor="update-note"
                            className="text-small font-semibold"
                        >
                            Catatan
                        </label>
                        <textarea
                            id="update-note"
                            value={note}
                            onChange={(event) => setNote(event.target.value)}
                            maxLength={MAX_NOTE}
                            rows={4}
                            readOnly={posted}
                            placeholder="Pengukuran lahan selesai. Batas tanah sudah dipatok."
                            aria-invalid={errors.note ? true : undefined}
                            className={cn(reefInput, 'h-auto py-3')}
                        />
                        <p className="text-small text-ink-muted tabular-nums">
                            {note.length} dari {MAX_NOTE} karakter
                        </p>
                        <InputError message={errors.note} />
                    </div>

                    <div className="grid gap-2">
                        <label
                            htmlFor="update-day"
                            className="text-small font-semibold"
                        >
                            Tanggal kejadian
                        </label>
                        <input
                            id="update-day"
                            type="date"
                            max={today}
                            value={day}
                            onChange={(event) => setDay(event.target.value)}
                            readOnly={posted}
                            required
                            className={cn(reefInput, 'w-48')}
                        />
                        <InputError message={errors.happened_on} />
                    </div>

                    <fieldset className="grid gap-3">
                        <legend className="text-small font-semibold">
                            Foto ({photos.length} dari {maxPhotos})
                            {isSite && ', minimal satu'}
                        </legend>

                        {photos.length > 0 && (
                            <ul className="grid gap-2">
                                {photos.map((photo, position) => (
                                    <li
                                        key={photo.key}
                                        className="flex items-center gap-3 rounded-panel border border-line p-2"
                                    >
                                        <img
                                            src={photo.preview}
                                            alt={`Foto ${position + 1}`}
                                            className="size-14 shrink-0 rounded-control bg-paper object-cover"
                                        />
                                        <div className="grid min-w-0 flex-1 gap-1">
                                            <p className="truncate text-small font-semibold">
                                                Foto {position + 1}
                                            </p>
                                            {photo.state === 'uploading' && (
                                                <div
                                                    role="progressbar"
                                                    aria-label={`Mengirim foto ${position + 1}`}
                                                    aria-valuenow={
                                                        photo.progress
                                                    }
                                                    aria-valuemin={0}
                                                    aria-valuemax={100}
                                                    className="h-1.5 overflow-hidden rounded-full bg-line"
                                                >
                                                    <div
                                                        className="h-full bg-ink transition-[width] duration-150 ease-reef"
                                                        style={{
                                                            width: `${photo.progress}%`,
                                                        }}
                                                    />
                                                </div>
                                            )}
                                            {photo.state === 'done' && (
                                                <p className="flex items-center gap-1 text-small text-success">
                                                    <Check
                                                        aria-hidden="true"
                                                        className="size-4"
                                                    />
                                                    Terkirim
                                                </p>
                                            )}
                                            {photo.state === 'failed' && (
                                                <p className="flex items-start gap-1 text-small text-danger">
                                                    <CircleAlert
                                                        aria-hidden="true"
                                                        className="mt-0.5 size-4 shrink-0"
                                                    />
                                                    {photo.error}
                                                </p>
                                            )}
                                            {photo.state === 'pending' &&
                                                posted && (
                                                    <p className="text-small text-ink-muted">
                                                        Menunggu
                                                    </p>
                                                )}
                                        </div>
                                        {photo.state === 'failed' && (
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    void retry(photo)
                                                }
                                                disabled={busy}
                                                className={reefButton({
                                                    variant: 'outline',
                                                    size: 'sm',
                                                })}
                                            >
                                                <RotateCw aria-hidden="true" />
                                                Coba lagi
                                            </button>
                                        )}
                                        {photo.state === 'pending' &&
                                            !busy &&
                                            !posted && (
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        removePhoto(photo.key)
                                                    }
                                                    aria-label={`Hapus foto ${position + 1}`}
                                                    className="flex size-11 items-center justify-center rounded-control hover:bg-paper"
                                                >
                                                    <X
                                                        aria-hidden="true"
                                                        className="size-4"
                                                    />
                                                </button>
                                            )}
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
                            tabIndex={-1}
                            aria-hidden="true"
                        />
                        <button
                            type="button"
                            onClick={() => input.current?.click()}
                            disabled={full || preparing || busy || posted}
                            className={cn(
                                reefButton({ variant: 'outline' }),
                                'h-16 w-full border-dashed',
                            )}
                        >
                            {preparing ? (
                                <Spinner />
                            ) : (
                                <ImagePlus aria-hidden="true" />
                            )}
                            {preparing ? 'Menyiapkan foto' : 'Tambah foto'}
                        </button>
                        <InputError message={errors.photos} />
                    </fieldset>

                    <DialogFooter className="gap-2">
                        {posted && !busy ? (
                            <button
                                type="button"
                                onClick={finish}
                                className={reefButton({ variant: 'outline' })}
                            >
                                Selesai
                            </button>
                        ) : (
                            <DialogClose asChild>
                                <button
                                    type="button"
                                    className={reefButton({
                                        variant: 'outline',
                                    })}
                                    disabled={busy}
                                >
                                    Batal
                                </button>
                            </DialogClose>
                        )}
                        <button
                            type="submit"
                            className={reefButton()}
                            disabled={
                                busy ||
                                preparing ||
                                (posted &&
                                    !photos.some(
                                        (photo) => photo.state !== 'done',
                                    ))
                            }
                        >
                            {busy && <Spinner />}
                            {posted
                                ? 'Kirim foto yang tersisa'
                                : isSite
                                  ? 'Kirim kabar'
                                  : 'Tambahkan kabar'}
                        </button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
