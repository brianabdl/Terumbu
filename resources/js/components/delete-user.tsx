import { Form } from '@inertiajs/react';
import { useRef } from 'react';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { reefButton } from '@/lib/reef-button';
import { reefInput } from '@/lib/reef-input';

export default function DeleteUser() {
    const passwordInput = useRef<HTMLInputElement>(null);

    return (
        <section className="grid gap-4 border-t border-line pt-8">
            <Heading
                title="Hapus akun"
                description="Akun dan data masuk Anda dihapus. Langkah ini tidak bisa dibatalkan."
            />

            <Dialog>
                <DialogTrigger asChild>
                    <button
                        type="button"
                        className={reefButton({
                            variant: 'danger',
                            className: 'w-fit',
                        })}
                        data-test="delete-user-button"
                    >
                        Hapus akun
                    </button>
                </DialogTrigger>
                <DialogContent className="rounded-sheet border-line">
                    <DialogHeader>
                        <DialogTitle className="text-heading font-bold">
                            Hapus akun Anda?
                        </DialogTitle>
                        <DialogDescription className="text-body text-ink-muted">
                            Masukkan kata sandi untuk memastikan. Setelah
                            dihapus, akun tidak bisa dipulihkan.
                        </DialogDescription>
                    </DialogHeader>

                    <Form
                        {...ProfileController.destroy.form()}
                        options={{ preserveScroll: true }}
                        onError={() => passwordInput.current?.focus()}
                        resetOnSuccess
                        className="grid gap-6"
                    >
                        {({ resetAndClearErrors, processing, errors }) => (
                            <>
                                <div className="grid gap-2">
                                    <label
                                        htmlFor="delete-password"
                                        className="text-small font-semibold"
                                    >
                                        Kata sandi
                                    </label>
                                    <PasswordInput
                                        id="delete-password"
                                        name="password"
                                        ref={passwordInput}
                                        autoComplete="current-password"
                                        className={reefInput}
                                    />
                                    <InputError message={errors.password} />
                                </div>

                                <DialogFooter className="gap-2">
                                    <DialogClose asChild>
                                        <button
                                            type="button"
                                            className={reefButton({
                                                variant: 'outline',
                                            })}
                                            onClick={() =>
                                                resetAndClearErrors()
                                            }
                                        >
                                            Batal
                                        </button>
                                    </DialogClose>
                                    <button
                                        type="submit"
                                        className={reefButton({
                                            variant: 'danger',
                                        })}
                                        disabled={processing}
                                        data-test="confirm-delete-user-button"
                                    >
                                        Hapus akun
                                    </button>
                                </DialogFooter>
                            </>
                        )}
                    </Form>
                </DialogContent>
            </Dialog>
        </section>
    );
}
