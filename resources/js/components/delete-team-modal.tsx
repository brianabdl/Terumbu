import { Form } from '@inertiajs/react';
import { useState } from 'react';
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
import { reefButton } from '@/lib/reef-button';
import { reefInput } from '@/lib/reef-input';
import { destroy } from '@/routes/teams';

type Props = {
    team: { name: string; slug: string };
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

/** Deleting a studio asks for its name, so it is never done by accident. */
export default function DeleteTeamModal({ team, open, onOpenChange }: Props) {
    const [confirmationName, setConfirmationName] = useState('');

    const handleOpenChange = (nextOpen: boolean) => {
        onOpenChange(nextOpen);

        if (!nextOpen) {
            setConfirmationName('');
        }
    };

    return (
        <Dialog open={open} onOpenChange={handleOpenChange}>
            <DialogContent className="rounded-sheet border-line">
                <Form
                    key={String(open)}
                    {...destroy.form(team.slug)}
                    className="grid gap-6"
                    onSuccess={() => handleOpenChange(false)}
                >
                    {({ errors, processing }) => (
                        <>
                            <DialogHeader>
                                <DialogTitle className="text-heading font-bold">
                                    Hapus studio {team.name}?
                                </DialogTitle>
                                <DialogDescription className="text-body text-ink-muted">
                                    Studio, anggota tim dan undangannya dihapus.
                                    Langkah ini tidak bisa dibatalkan.
                                </DialogDescription>
                            </DialogHeader>

                            <div className="grid gap-2">
                                <label
                                    htmlFor="confirmation-name"
                                    className="text-small font-semibold"
                                >
                                    Ketik <strong>{team.name}</strong> untuk
                                    memastikan
                                </label>
                                <input
                                    id="confirmation-name"
                                    name="name"
                                    data-test="delete-team-name"
                                    value={confirmationName}
                                    onChange={(event) =>
                                        setConfirmationName(event.target.value)
                                    }
                                    autoComplete="off"
                                    className={reefInput}
                                />
                                <InputError message={errors.name} />
                            </div>

                            <DialogFooter className="gap-2">
                                <DialogClose asChild>
                                    <button
                                        type="button"
                                        className={reefButton({
                                            variant: 'outline',
                                        })}
                                    >
                                        Batal
                                    </button>
                                </DialogClose>
                                <button
                                    type="submit"
                                    className={reefButton({
                                        variant: 'danger',
                                    })}
                                    data-test="delete-team-confirm"
                                    disabled={
                                        confirmationName !== team.name ||
                                        processing
                                    }
                                >
                                    Hapus studio
                                </button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
