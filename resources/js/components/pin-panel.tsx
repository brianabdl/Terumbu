import type { UrlMethodPair } from '@inertiajs/core';
import { useForm } from '@inertiajs/react';
import { Lock, MessageSquareText } from 'lucide-react';
import type { FormEvent, ReactNode } from 'react';
import InputError from '@/components/input-error';
import { Spinner } from '@/components/ui/spinner';
import { formatDateTime } from '@/lib/format';
import { reefButton } from '@/lib/reef-button';
import { reefInput } from '@/lib/reef-input';
import { cn } from '@/lib/utils';
import type { PinItem, PinStatusValue, ViewerMarker } from '@/types';

/** Marker fills from F04 §8: coral open, info in progress, success done. */
export const pinTones: Record<PinStatusValue, string> = {
    open: 'bg-coral text-ink',
    in_progress: 'bg-progress text-white',
    done: 'bg-success text-white',
    declined: 'bg-line text-ink-muted',
    withdrawn: 'bg-line text-ink-muted',
};

const listTones: Record<PinStatusValue, string> = {
    open: 'bg-coral/15 text-ink',
    in_progress: 'bg-progress-soft text-progress',
    done: 'bg-success-soft text-success',
    declined: 'bg-paper text-ink-muted',
    withdrawn: 'bg-paper text-ink-muted line-through',
};

/** Markers for the pins that point at something on this version. */
export function pinMarkers(
    pins: PinItem[],
    versionId: number,
    selectedId: number | null,
): ViewerMarker[] {
    return pins
        .filter((pin) => pin.versionId === versionId && pin.point !== null)
        .map((pin) => ({
            id: pin.id,
            number: pin.number,
            point: pin.point!,
            tone: pin.isInternal ? 'bg-ink text-white' : pinTones[pin.status],
            label: `Revisi #${pin.number}, ${pin.statusLabel.toLowerCase()}`,
            selected: pin.id === selectedId,
        }));
}

type PinPanelProps = {
    pins: PinItem[];
    selectedId: number | null;
    onSelect: (pin: PinItem) => void;
    /** Buttons under the selected pin: the studio's answers or the client's. */
    actions?: (pin: PinItem) => ReactNode;
    messageAction?: (pin: PinItem) => UrlMethodPair | null;
    empty: string;
};

/**
 * The pin list with the selected pin's thread (DRV-015 to DRV-017). Every
 * pin shows its number, status in words and its note, so the review works
 * without the model (AC-F04-07).
 */
export default function PinPanel({
    pins,
    selectedId,
    onSelect,
    actions,
    messageAction,
    empty,
}: PinPanelProps) {
    if (pins.length === 0) {
        return (
            <p className="rounded-panel border border-line bg-paper px-4 py-6 text-center text-ink-muted">
                {empty}
            </p>
        );
    }

    return (
        <ol className="grid gap-2">
            {pins.map((pin) => {
                const selected = pin.id === selectedId;
                const message = messageAction?.(pin);

                return (
                    <li
                        key={pin.id}
                        className={cn(
                            'rounded-panel border bg-white',
                            selected ? 'border-ink' : 'border-line',
                        )}
                    >
                        <button
                            type="button"
                            onClick={() => onSelect(pin)}
                            aria-expanded={selected}
                            className="flex w-full items-start gap-3 rounded-panel p-4 text-left focus-visible:outline-3 focus-visible:-outline-offset-3 focus-visible:outline-focus"
                        >
                            <span
                                aria-hidden="true"
                                className={cn(
                                    'flex size-8 shrink-0 items-center justify-center rounded-full text-small font-bold',
                                    pin.isInternal
                                        ? 'bg-ink text-white'
                                        : pinTones[pin.status],
                                )}
                            >
                                {pin.number}
                            </span>
                            <span className="grid min-w-0 flex-1 gap-1">
                                <span className="flex flex-wrap items-center gap-2 text-small">
                                    <span className="font-semibold">
                                        #{pin.number}
                                        {pin.point === null && ' Catatan umum'}
                                    </span>
                                    <span
                                        className={cn(
                                            'rounded-full px-2 py-0.5 font-semibold',
                                            listTones[pin.status],
                                        )}
                                    >
                                        {pin.statusLabel}
                                    </span>
                                    {pin.isInternal && (
                                        <span className="flex items-center gap-1 text-ink-muted">
                                            <Lock
                                                aria-hidden="true"
                                                className="size-3.5"
                                            />
                                            Internal
                                        </span>
                                    )}
                                    {pin.isAdditionalWork && (
                                        <span className="rounded-full bg-waiting-soft px-2 py-0.5 font-semibold text-waiting">
                                            Pekerjaan tambahan
                                            {pin.additionalWorkOutcome ===
                                                'pending' &&
                                                ', menunggu keputusan'}
                                            {pin.additionalWorkOutcome ===
                                                'waived' && ', digratiskan'}
                                            {pin.additionalWorkOutcome ===
                                                'declined' && ', ditolak'}
                                        </span>
                                    )}
                                    {pin.answeredIn !== null && (
                                        <span className="text-success">
                                            Dijawab di versi {pin.answeredIn}
                                        </span>
                                    )}
                                </span>
                                <span
                                    className={cn(!selected && 'line-clamp-2')}
                                >
                                    {pin.note}
                                </span>
                                <span className="text-small text-ink-muted">
                                    {pin.authorName}, versi{' '}
                                    {pin.versionNumber ?? '-'},{' '}
                                    {formatDateTime(pin.createdAt)}
                                </span>
                            </span>
                        </button>

                        {selected && (
                            <div className="grid gap-4 border-t border-line p-4">
                                {pin.referencePhotoUrl && (
                                    <a
                                        href={pin.referencePhotoUrl}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        className="w-fit"
                                    >
                                        <img
                                            src={pin.referencePhotoUrl}
                                            alt={`Foto contoh untuk revisi #${pin.number}`}
                                            className="max-h-48 rounded-control bg-paper object-contain"
                                        />
                                    </a>
                                )}
                                {pin.declineReason && (
                                    <p className="rounded-panel bg-paper px-4 py-3">
                                        <span className="font-semibold">
                                            Alasan ditolak:{' '}
                                        </span>
                                        {pin.declineReason}
                                    </p>
                                )}
                                {actions?.(pin)}
                                <Thread pin={pin} action={message ?? null} />
                            </div>
                        )}
                    </li>
                );
            })}
        </ol>
    );
}

function Thread({
    pin,
    action,
}: {
    pin: PinItem;
    action: UrlMethodPair | null;
}) {
    const form = useForm({ body: '' });

    const submit = (event: FormEvent) => {
        event.preventDefault();

        if (action) {
            form.submit(action, {
                preserveScroll: true,
                onSuccess: () => form.reset(),
            });
        }
    };

    return (
        <div className="grid gap-3">
            <h4 className="flex items-center gap-2 text-small font-semibold">
                <MessageSquareText aria-hidden="true" className="size-4" />
                Diskusi
            </h4>
            {pin.messages.length > 0 ? (
                <ul className="grid gap-2">
                    {pin.messages.map((message) => (
                        <li
                            key={message.id}
                            className={cn(
                                'rounded-panel px-3 py-2',
                                message.authorType === 'client'
                                    ? 'bg-paper'
                                    : 'border border-line',
                            )}
                        >
                            <p className="text-small text-ink-muted">
                                <span className="font-semibold text-ink">
                                    {message.authorName}
                                </span>
                                , {formatDateTime(message.createdAt)}
                            </p>
                            <p className="mt-1 whitespace-pre-line">
                                {message.body}
                            </p>
                        </li>
                    ))}
                </ul>
            ) : (
                <p className="text-small text-ink-muted">Belum ada pesan.</p>
            )}
            {action && (
                <form onSubmit={submit} className="grid gap-2">
                    <label htmlFor={`reply-${pin.id}`} className="sr-only">
                        Balas revisi #{pin.number}
                    </label>
                    <textarea
                        id={`reply-${pin.id}`}
                        value={form.data.body}
                        onChange={(event) =>
                            form.setData('body', event.target.value)
                        }
                        maxLength={1000}
                        rows={2}
                        placeholder="Tulis balasan"
                        className={cn(reefInput, 'h-auto py-3')}
                    />
                    <InputError message={form.errors.body} />
                    <button
                        type="submit"
                        disabled={
                            form.processing || form.data.body.trim() === ''
                        }
                        className={cn(
                            reefButton({ variant: 'outline', size: 'sm' }),
                            'w-fit',
                        )}
                    >
                        {form.processing && <Spinner />}
                        Kirim balasan
                    </button>
                </form>
            )}
        </div>
    );
}
