import type { UrlMethodPair } from '@inertiajs/core';
import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import RupiahInput from '@/components/rupiah-input';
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
import { formatRupiah } from '@/lib/format';
import { reefButton } from '@/lib/reef-button';
import { reefInput } from '@/lib/reef-input';
import { cn } from '@/lib/utils';
import type { Option } from '@/types';

type Props = {
    label: string;
    unpaid: number;
    today: string;
    methods: Option[];
    action: UrlMethodPair;
    onClose: () => void;
};

/**
 * *Catat pembayaran* (PAY-008): the amount received, the day, how it was
 * paid, an optional reference and proof photo. Terumbu records payments
 * only; no money moves here (PAY-015).
 */
export default function RecordPaymentDialog({
    label,
    unpaid,
    today,
    methods,
    action,
    onClose,
}: Props) {
    const form = useForm<{
        amount: number | null;
        paid_on: string;
        method: string;
        reference: string;
        proof: File | null;
    }>({
        amount: unpaid,
        paid_on: today,
        method: methods[0]?.value ?? 'transfer',
        reference: '',
        proof: null,
    });
    const errors = form.errors as Record<string, string | undefined>;

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.submit(action, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: onClose,
        });
    };

    return (
        <Dialog
            open
            onOpenChange={(open) => !open && !form.processing && onClose()}
        >
            <DialogContent className="rounded-sheet border-line">
                <form onSubmit={submit} className="grid gap-5">
                    <DialogHeader>
                        <DialogTitle className="text-heading font-bold">
                            Catat pembayaran
                        </DialogTitle>
                        <DialogDescription className="text-body text-ink-muted">
                            Termin {label}, sisa {formatRupiah(unpaid)}. Terumbu
                            hanya mencatat pembayaran. Uang tidak diproses di
                            aplikasi ini.
                        </DialogDescription>
                    </DialogHeader>

                    <div className="grid gap-2">
                        <label
                            htmlFor="pay-amount"
                            className="text-small font-semibold"
                        >
                            Jumlah diterima
                        </label>
                        <RupiahInput
                            id="pay-amount"
                            value={form.data.amount}
                            onChange={(amount) =>
                                form.setData('amount', amount)
                            }
                            invalid={Boolean(errors.amount)}
                        />
                        <InputError message={errors.amount} />
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid content-start gap-2">
                            <label
                                htmlFor="pay-date"
                                className="text-small font-semibold"
                            >
                                Tanggal diterima
                            </label>
                            <input
                                id="pay-date"
                                type="date"
                                max={today}
                                value={form.data.paid_on}
                                onChange={(event) =>
                                    form.setData('paid_on', event.target.value)
                                }
                                required
                                className={reefInput}
                            />
                            <InputError message={errors.paid_on} />
                        </div>
                        <div className="grid content-start gap-2">
                            <label
                                htmlFor="pay-method"
                                className="text-small font-semibold"
                            >
                                Cara bayar
                            </label>
                            <select
                                id="pay-method"
                                value={form.data.method}
                                onChange={(event) =>
                                    form.setData('method', event.target.value)
                                }
                                className={reefInput}
                            >
                                {methods.map((method) => (
                                    <option
                                        key={method.value}
                                        value={method.value}
                                    >
                                        {method.label}
                                    </option>
                                ))}
                            </select>
                            <InputError message={errors.method} />
                        </div>
                    </div>

                    <div className="grid gap-2">
                        <label
                            htmlFor="pay-reference"
                            className="text-small font-semibold"
                        >
                            Referensi (boleh kosong)
                        </label>
                        <input
                            id="pay-reference"
                            value={form.data.reference}
                            onChange={(event) =>
                                form.setData('reference', event.target.value)
                            }
                            maxLength={200}
                            placeholder="Nomor transfer atau catatan"
                            className={reefInput}
                        />
                        <InputError message={errors.reference} />
                    </div>

                    <div className="grid gap-2">
                        <label
                            htmlFor="pay-proof"
                            className="text-small font-semibold"
                        >
                            Bukti pembayaran (boleh kosong)
                        </label>
                        <input
                            id="pay-proof"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            onChange={(event) =>
                                form.setData(
                                    'proof',
                                    event.target.files?.[0] ?? null,
                                )
                            }
                            className={cn(reefInput, 'h-auto py-2.5')}
                        />
                        <InputError message={errors.proof} />
                    </div>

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
                            disabled={form.processing || !form.data.amount}
                        >
                            {form.processing && <Spinner />}
                            Catat pembayaran
                        </button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
