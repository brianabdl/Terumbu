import type { UrlMethodPair } from '@inertiajs/core';
import { useForm } from '@inertiajs/react';
import type { FormEvent, ReactNode } from 'react';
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

type Fields = Record<string, string | number | null>;

type ReasonDialogProps = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    title: string;
    description: string;
    confirmLabel: string;
    action: UrlMethodPair;
    /** Extra fields sent with the reason, e.g. the new target date. */
    initial?: Fields;
    renderFields?: (props: {
        data: Fields;
        setData: (key: string, value: string | number | null) => void;
        errors: Partial<Record<string, string>>;
    }) => ReactNode;
    danger?: boolean;
    /** Hide the reason field when the change needs no explanation. */
    askReason?: boolean;
};

/**
 * A change the client will read about in the project history: it always
 * asks why (PRJ-009, PRJ-010, PRJ-012, PRJ-013).
 */
export default function ReasonDialog({
    open,
    onOpenChange,
    title,
    description,
    confirmLabel,
    action,
    initial,
    renderFields,
    danger = false,
    askReason = true,
}: ReasonDialogProps) {
    const form = useForm<Fields>({ ...initial, reason: '' });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.submit(action, {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                onOpenChange(false);
            },
        });
    };

    return (
        <Dialog
            open={open}
            onOpenChange={(next) => {
                onOpenChange(next);

                if (!next) {
                    form.reset();
                    form.clearErrors();
                }
            }}
        >
            <DialogContent>
                <form onSubmit={submit} className="grid gap-6">
                    <DialogHeader>
                        <DialogTitle className="text-heading font-bold">
                            {title}
                        </DialogTitle>
                        <DialogDescription className="text-body text-ink-muted">
                            {description}
                        </DialogDescription>
                    </DialogHeader>

                    {renderFields?.({
                        data: form.data,
                        setData: (key, value) => form.setData(key, value),
                        errors: form.errors as Partial<Record<string, string>>,
                    })}

                    {askReason && (
                        <div className="grid gap-2">
                            <label
                                htmlFor="change-reason"
                                className="text-small font-semibold"
                            >
                                Alasan
                            </label>
                            <textarea
                                id="change-reason"
                                value={String(form.data.reason ?? '')}
                                onChange={(event) =>
                                    form.setData('reason', event.target.value)
                                }
                                maxLength={500}
                                rows={3}
                                required
                                className={cn(reefInput, 'h-auto py-3')}
                            />
                            <p className="text-small text-ink-muted">
                                Klien membaca alasan ini di riwayat proyek.
                            </p>
                            <InputError
                                message={
                                    (form.errors as Record<string, string>)
                                        .reason
                                }
                            />
                        </div>
                    )}

                    <DialogFooter className="gap-2">
                        <DialogClose asChild>
                            <button
                                type="button"
                                className={reefButton({ variant: 'outline' })}
                            >
                                Batal
                            </button>
                        </DialogClose>
                        <button
                            type="submit"
                            className={reefButton({
                                variant: danger ? 'danger' : 'primary',
                            })}
                            disabled={form.processing}
                        >
                            {form.processing && <Spinner />}
                            {confirmLabel}
                        </button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
