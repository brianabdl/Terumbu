import { router } from '@inertiajs/react';
import { MessageCircle } from 'lucide-react';
import { useState } from 'react';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { reefButton } from '@/lib/reef-button';
import { reefInput } from '@/lib/reef-input';
import { cn } from '@/lib/utils';
import { share } from '@/routes/projects';
import type { ShareMessage } from '@/types';

type ShareButtonProps = {
    message: ShareMessage;
    number: string;
    route: { current_team: string; project: number };
    variant?: 'primary' | 'outline';
};

/**
 * *Kirim ke klien* (F10): shows the ready-made message, lets the member
 * edit it for this send only (WAS-005), then opens WhatsApp with it. The
 * member sends it themselves; only the template is logged (WAS-006).
 */
export default function ShareButton({
    message,
    number,
    route,
    variant = 'outline',
}: ShareButtonProps) {
    const [open, setOpen] = useState(false);
    const [text, setText] = useState(message.text);

    const send = () => {
        window.open(
            `https://wa.me/${number}?text=${encodeURIComponent(text)}`,
            '_blank',
            'noopener,noreferrer',
        );
        router.post(
            share(route),
            { template: message.template },
            { preserveScroll: true, preserveState: true },
        );
        setOpen(false);
    };

    return (
        <>
            <button
                type="button"
                onClick={() => {
                    setText(message.text);
                    setOpen(true);
                }}
                className={reefButton({ variant, size: 'sm' })}
            >
                <MessageCircle aria-hidden="true" />
                {message.label}
            </button>

            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent className="rounded-sheet border-line">
                    <DialogHeader>
                        <DialogTitle className="text-heading font-bold">
                            Kirim ke klien
                        </DialogTitle>
                        <DialogDescription className="text-body text-ink-muted">
                            Periksa pesannya, ubah jika perlu, lalu kirim dari
                            WhatsApp Anda. Perubahan hanya berlaku untuk pesan
                            ini.
                        </DialogDescription>
                    </DialogHeader>

                    <div className="grid gap-2">
                        <label
                            htmlFor="share-text"
                            className="text-small font-semibold"
                        >
                            Pesan
                        </label>
                        <textarea
                            id="share-text"
                            value={text}
                            onChange={(event) => setText(event.target.value)}
                            rows={9}
                            className={cn(reefInput, 'h-auto py-3')}
                        />
                    </div>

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
                            type="button"
                            onClick={send}
                            disabled={text.trim() === ''}
                            className={reefButton()}
                        >
                            Buka WhatsApp
                        </button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}
