import type { UrlMethodPair } from '@inertiajs/core';
import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { toast } from 'sonner';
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

const MAX_NOTE = 1000;

type StageDecisionSheetProps = {
    mode: 'approve' | 'revision';
    stageName: string;
    /** The exact words the client agrees to, sent back to catch a stale page. */
    statement: string;
    action: UrlMethodPair;
    /** Requests still open, withdrawn if the client approves anyway (DRV-024). */
    openPins?: string[];
    onClose: () => void;
};

/**
 * The client's answer on a stage, as a bottom sheet on phones (F03 §8):
 * the approval shows the exact statement before *Setujui*; a revision
 * request asks what to change.
 */
export default function StageDecisionSheet({
    mode,
    stageName,
    statement,
    action,
    openPins = [],
    onClose,
}: StageDecisionSheetProps) {
    const form = useForm({ statement, note: '' });
    const approving = mode === 'approve';

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.submit(action, {
            preserveScroll: true,
            onSuccess: onClose,
            onError: (errors) => {
                // A changed stage has no field to show its message under.
                if (errors.stage) {
                    toast.error(errors.stage);
                    onClose();
                }
            },
        });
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
                            {approving
                                ? `Setujui ${stageName}?`
                                : `Minta revisi ${stageName}`}
                        </SheetTitle>
                        <SheetDescription className="text-body text-ink-muted">
                            {approving
                                ? 'Persetujuan dicatat dengan waktu dan perangkat Anda, dan tidak bisa dibatalkan.'
                                : 'Studio membaca catatan ini dan memperbaiki tahapnya sebelum meminta persetujuan lagi.'}
                        </SheetDescription>
                    </div>

                    {approving && openPins.length > 0 && (
                        <div
                            role="alert"
                            className="grid gap-2 rounded-panel bg-waiting-soft px-4 py-3 text-waiting"
                        >
                            <p className="font-semibold">
                                Masih ada {openPins.length} revisi yang belum
                                selesai. Jika Anda menyetujui sekarang, revisi
                                ini ditarik:
                            </p>
                            <ul className="list-disc pl-5">
                                {openPins.map((pin) => (
                                    <li key={pin}>{pin}</li>
                                ))}
                            </ul>
                        </div>
                    )}

                    {approving ? (
                        <blockquote className="rounded-panel border border-line bg-paper px-4 py-4 text-subheading font-semibold">
                            {statement}
                        </blockquote>
                    ) : (
                        <div className="grid gap-2">
                            <label
                                htmlFor="revision-note"
                                className="text-small font-semibold"
                            >
                                Apa yang perlu diubah?
                            </label>
                            <textarea
                                id="revision-note"
                                value={form.data.note}
                                onChange={(event) =>
                                    form.setData('note', event.target.value)
                                }
                                maxLength={MAX_NOTE}
                                rows={4}
                                required
                                autoFocus
                                aria-invalid={
                                    form.errors.note ? true : undefined
                                }
                                className={cn(reefInput, 'h-auto py-3')}
                            />
                            <InputError message={form.errors.note} />
                        </div>
                    )}

                    <div className="grid gap-3 sm:grid-cols-2">
                        <button
                            type="submit"
                            className={cn(reefButton(), 'w-full sm:order-2')}
                            disabled={form.processing}
                        >
                            {form.processing && <Spinner />}
                            {approving ? 'Setujui' : 'Kirim permintaan revisi'}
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
