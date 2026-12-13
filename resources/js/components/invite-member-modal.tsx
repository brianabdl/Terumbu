import { Form } from '@inertiajs/react';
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
import { store as storeInvitation } from '@/routes/teams/invitations';
import type { RoleOption } from '@/types';

type Props = {
    team: { name: string; slug: string };
    availableRoles: RoleOption[];
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

/** What each role may do, in plain words (WSP-009). */
const roleDescriptions: Record<string, string> = {
    admin: 'Mengelola proyek, template, revisi dan pembayaran. Tidak bisa menghapus studio atau mengubah peran.',
    member: 'Mengerjakan tahap, mengunggah desain, menjawab pin revisi dan mengirim kabar lapangan. Tidak mengubah data uang.',
};

export default function InviteMemberModal({
    team,
    availableRoles,
    open,
    onOpenChange,
}: Props) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="rounded-sheet border-line">
                <Form
                    key={String(open)}
                    {...storeInvitation.form(team.slug)}
                    className="grid gap-6"
                    onSuccess={() => onOpenChange(false)}
                >
                    {({ errors, processing }) => (
                        <>
                            <DialogHeader>
                                <DialogTitle className="text-heading font-bold">
                                    Undang anggota tim
                                </DialogTitle>
                                <DialogDescription className="text-body text-ink-muted">
                                    Undangan dikirim lewat email dan berlaku
                                    untuk studio {team.name}.
                                </DialogDescription>
                            </DialogHeader>

                            <div className="grid gap-2">
                                <label
                                    htmlFor="email"
                                    className="text-small font-semibold"
                                >
                                    Email
                                </label>
                                <input
                                    id="email"
                                    name="email"
                                    type="email"
                                    required
                                    autoComplete="off"
                                    placeholder="nama@studio.co.id"
                                    data-test="invite-email"
                                    className={reefInput}
                                />
                                <InputError message={errors.email} />
                            </div>

                            <fieldset className="grid gap-2">
                                <legend className="mb-2 text-small font-semibold">
                                    Peran
                                </legend>
                                {availableRoles.map((role) => (
                                    <label
                                        key={role.value}
                                        className="flex cursor-pointer gap-3 rounded-control border border-line-strong p-4 transition-colors duration-150 ease-reef hover:border-ink has-checked:border-ink has-checked:bg-paper has-focus-visible:outline-3 has-focus-visible:outline-offset-2 has-focus-visible:outline-focus"
                                    >
                                        <input
                                            type="radio"
                                            name="role"
                                            value={role.value}
                                            defaultChecked={
                                                role.value === 'member'
                                            }
                                            className="mt-1 size-4 accent-ink focus-visible:outline-none"
                                            data-test="invite-role"
                                        />
                                        <span className="grid gap-1">
                                            <span className="font-semibold">
                                                {role.label}
                                            </span>
                                            <span className="text-small text-ink-muted">
                                                {roleDescriptions[role.value]}
                                            </span>
                                        </span>
                                    </label>
                                ))}
                                <InputError message={errors.role} />
                            </fieldset>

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
                                    className={reefButton()}
                                    disabled={processing}
                                    data-test="invite-submit"
                                >
                                    {processing && <Spinner />}
                                    Kirim undangan
                                </button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
