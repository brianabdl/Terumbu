import { Check, Circle, Clock, Hand, X } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import { formatDate, formatRupiah } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { InstalmentRow, PaymentRow } from '@/types';

const tones: Record<
    InstalmentRow['status'],
    { icon: LucideIcon; className: string }
> = {
    scheduled: {
        icon: Circle,
        className: 'border border-line bg-paper text-ink',
    },
    due: { icon: Hand, className: 'bg-waiting-soft text-waiting' },
    overdue: { icon: Clock, className: 'bg-danger-soft text-danger' },
    partially_paid: { icon: Hand, className: 'bg-waiting-soft text-waiting' },
    paid: { icon: Check, className: 'bg-success-soft text-success' },
    cancelled: { icon: X, className: 'bg-paper text-ink-muted line-through' },
};

/**
 * The instalments of a payment plan with their derived status, the stage
 * that triggers each and its due date (PAY-007, PAY-010). The studio passes
 * actions per row; the tracker will show the same list without them.
 */
export default function InstalmentList({
    instalments,
    actions,
    paymentActions,
}: {
    instalments: InstalmentRow[];
    actions?: (instalment: InstalmentRow) => ReactNode;
    paymentActions?: (
        instalment: InstalmentRow,
        payment: PaymentRow,
    ) => ReactNode;
}) {
    return (
        <ol className="grid divide-y divide-line overflow-hidden rounded-panel border border-line bg-white">
            {instalments.map((instalment) => {
                const tone = tones[instalment.status];
                const Icon = tone.icon;

                return (
                    <li key={instalment.id} className="grid gap-3 p-4">
                        <div className="flex flex-wrap items-start justify-between gap-x-4 gap-y-2">
                            <div className="min-w-0">
                                <p
                                    className={cn(
                                        'font-semibold',
                                        instalment.status === 'cancelled' &&
                                            'line-through',
                                    )}
                                >
                                    {instalment.label}
                                </p>
                                <p className="text-small text-ink-muted">
                                    {instalment.stageName
                                        ? `Setelah ${instalment.stageName} disetujui klien`
                                        : 'Saat proyek dimulai'}
                                    {instalment.dueDate &&
                                        `, jatuh tempo ${formatDate(instalment.dueDate)}`}
                                    {!instalment.dueDate &&
                                        instalment.status !== 'cancelled' &&
                                        `, tenggat ${instalment.termDays} hari`}
                                </p>
                                {instalment.cancelReason && (
                                    <p className="text-small text-ink-muted">
                                        Dibatalkan: {instalment.cancelReason}
                                    </p>
                                )}
                            </div>
                            <div className="grid justify-items-end gap-1.5">
                                <p className="font-semibold tabular-nums">
                                    {formatRupiah(instalment.amount)}
                                </p>
                                <span
                                    className={cn(
                                        'inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-small font-semibold whitespace-nowrap',
                                        tone.className,
                                    )}
                                >
                                    <Icon
                                        aria-hidden="true"
                                        className="size-4"
                                        strokeWidth={2.5}
                                    />
                                    {instalment.statusLabel}
                                </span>
                            </div>
                        </div>
                        {instalment.payments.length > 0 && (
                            <ul
                                aria-label={`Pembayaran ${instalment.label}`}
                                className="grid gap-2"
                            >
                                {instalment.payments.map((payment) => (
                                    <PaymentLine
                                        key={payment.id}
                                        payment={payment}
                                        actions={paymentActions?.(
                                            instalment,
                                            payment,
                                        )}
                                    />
                                ))}
                            </ul>
                        )}
                        {actions?.(instalment)}
                    </li>
                );
            })}
        </ol>
    );
}

/**
 * One recorded payment. A voided one stays, struck through, with who voided
 * it and why (PAY-009).
 */
function PaymentLine({
    payment,
    actions,
}: {
    payment: PaymentRow;
    actions?: ReactNode;
}) {
    const voided = payment.voidedAt !== null;

    return (
        <li className="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 rounded-control bg-paper px-3 py-2">
            <div className="min-w-0">
                <p
                    className={cn(
                        'font-semibold tabular-nums',
                        voided && 'line-through',
                    )}
                >
                    {formatRupiah(payment.amount)}
                    <span className="font-normal text-ink-muted">
                        , {formatDate(payment.paidOn)}, {payment.method}
                        {payment.reference && `, ${payment.reference}`}
                    </span>
                </p>
                <p className="text-small text-ink-muted">
                    {payment.isEarly && !voided && 'Dibayar lebih awal. '}
                    {voided && (
                        <>
                            Dibatalkan
                            {payment.voidedBy &&
                                ` oleh ${payment.voidedBy}`},{' '}
                            {formatDate(payment.voidedAt!)}:{' '}
                            {payment.voidReason}
                        </>
                    )}
                    {!voided &&
                        payment.recordedBy &&
                        `Dicatat ${payment.recordedBy}`}
                </p>
            </div>
            {actions}
            {payment.proofUrl && (
                <a
                    href={payment.proofUrl}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="shrink-0"
                >
                    <img
                        src={payment.proofThumbnailUrl ?? payment.proofUrl}
                        alt={`Bukti pembayaran ${formatRupiah(payment.amount)}`}
                        className="size-12 rounded-control bg-white object-cover"
                    />
                </a>
            )}
        </li>
    );
}
