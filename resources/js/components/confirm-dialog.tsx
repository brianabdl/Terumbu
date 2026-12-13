import type { UrlMethodPair } from '@inertiajs/core';
import { router } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useState } from 'react';
import { toast } from 'sonner';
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

type ConfirmDialogProps = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    title: string;
    description: ReactNode;
    confirmLabel: string;
    cancelLabel?: string;
    /** The request to send when confirmed. */
    action: UrlMethodPair | null;
    danger?: boolean;
};

/**
 * Asks once before an action that cannot be taken back, naming exactly what
 * will happen on the confirm button. If the server refuses, its message is
 * shown as a toast.
 */
export default function ConfirmDialog({
    open,
    onOpenChange,
    title,
    description,
    confirmLabel,
    cancelLabel = 'Batal',
    action,
    danger = false,
}: ConfirmDialogProps) {
    const [processing, setProcessing] = useState(false);

    const confirm = () => {
        if (!action) {
            return;
        }

        router.visit(action, {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
            onSuccess: () => onOpenChange(false),
            // A refused action (a stale screen, a gate) has no field to show
            // its message under, so it is said in a toast instead.
            onError: (errors) => {
                const message = Object.values(errors)[0];

                if (message) {
                    toast.error(message);
                }

                onOpenChange(false);
            },
        });
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="rounded-sheet border-line">
                <DialogHeader>
                    <DialogTitle className="text-heading font-bold">
                        {title}
                    </DialogTitle>
                    <DialogDescription className="text-body text-ink-muted">
                        {description}
                    </DialogDescription>
                </DialogHeader>

                <DialogFooter className="gap-2">
                    <DialogClose asChild>
                        <button
                            type="button"
                            className={reefButton({ variant: 'outline' })}
                        >
                            {cancelLabel}
                        </button>
                    </DialogClose>
                    <button
                        type="button"
                        className={reefButton({
                            variant: danger ? 'danger' : 'primary',
                        })}
                        disabled={processing || !action}
                        onClick={confirm}
                        data-test="confirm-dialog-confirm"
                    >
                        {processing && <Spinner />}
                        {confirmLabel}
                    </button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
