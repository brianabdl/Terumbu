import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { ArrowDown, ArrowUp, Lock, Plus, Trash2 } from 'lucide-react';
import type { FormEvent, ReactNode } from 'react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import PageHeader from '@/components/page-header';
import RupiahInput from '@/components/rupiah-input';
import { Spinner } from '@/components/ui/spinner';
import { formatRupiah } from '@/lib/format';
import { reefButton } from '@/lib/reef-button';
import { reefInput } from '@/lib/reef-input';
import { cn } from '@/lib/utils';
import { show } from '@/routes/projects';
import { update } from '@/routes/projects/payment-plan';

type Props = {
    project: { id: number; title: string; value: number };
    instalments: {
        id: number;
        label: string;
        amount: number;
        stageId: number | null;
        termDays: number;
        locked: boolean;
    }[];
    stages: {
        id: number;
        name: string;
        position: number;
        status: string;
        unrecordable: boolean;
    }[];
    suggestion:
        | { label: string; percent: number; stageId: number | null }[]
        | null;
    defaultTermDays: number;
    maxTermDays: number;
    maxInstalments: number;
};

type Row = {
    id: number | null;
    label: string;
    amount: number | null;
    stage_id: number | null;
    term_days: number;
};

/** Locked rows keep their trigger because they are already due (PAY-013). */
type RowMeta = { key: number; locked: boolean };

let nextKey = 0;

/**
 * Whole rupiah for a percentage of the project value, the rounding
 * remainder going to the last instalment (PAY-002).
 */
function splitByPercent(value: number, percents: number[]): number[] {
    const amounts = percents.map((percent) =>
        Math.round((value * percent) / 100),
    );
    const rest =
        value - amounts.slice(0, -1).reduce((sum, amount) => sum + amount, 0);

    return [...amounts.slice(0, -1), rest];
}

/**
 * The payment plan editor (PAY-001 to PAY-005): instalments in order, each
 * tied to the project start or to one stage the client approves. It saves
 * only when the amounts add up to the project value, and shows the
 * difference while they do not (PAY-003).
 */
export default function PaymentPlanEditor({
    project,
    instalments,
    stages,
    suggestion,
    defaultTermDays,
    maxTermDays,
    maxInstalments,
}: Props) {
    const { currentTeam } = usePage().props;
    const route = {
        current_team: currentTeam?.slug ?? '',
        project: project.id,
    };
    const blank = (): Row => ({
        id: null,
        label: '',
        amount: null,
        stage_id: null,
        term_days: defaultTermDays,
    });

    const form = useForm<{ instalments: Row[] }>({
        instalments:
            instalments.length > 0
                ? instalments.map((item) => ({
                      id: item.id,
                      label: item.label,
                      amount: item.amount,
                      stage_id: item.stageId,
                      term_days: item.termDays,
                  }))
                : [blank()],
    });
    const [meta, setMeta] = useState<RowMeta[]>(() =>
        (instalments.length > 0 ? instalments : [null]).map((item) => ({
            key: nextKey++,
            locked: item?.locked ?? false,
        })),
    );
    const errors = form.errors as Record<string, string | undefined>;
    const rows = form.data.instalments;

    const total = rows.reduce((sum, row) => sum + (row.amount ?? 0), 0);
    const difference = project.value - total;

    const setRows = (next: Row[], nextMeta: RowMeta[]) => {
        setMeta(nextMeta);
        form.setData('instalments', next);
    };

    const change = (position: number, changes: Partial<Row>) =>
        form.setData(
            'instalments',
            rows.map((row, index) =>
                index === position ? { ...row, ...changes } : row,
            ),
        );

    const move = (position: number, offset: -1 | 1) => {
        const nextRows = [...rows];
        const nextMeta = [...meta];
        const [row] = nextRows.splice(position, 1);
        const [item] = nextMeta.splice(position, 1);
        nextRows.splice(position + offset, 0, row);
        nextMeta.splice(position + offset, 0, item);
        setRows(nextRows, nextMeta);
    };

    const applySuggestion = () => {
        if (!suggestion) {
            return;
        }

        const amounts = splitByPercent(
            project.value,
            suggestion.map((item) => item.percent),
        );
        setRows(
            suggestion.map((item, index) => ({
                id: null,
                label: item.label,
                amount: amounts[index],
                stage_id: item.stageId,
                term_days: defaultTermDays,
            })),
            suggestion.map(() => ({ key: nextKey++, locked: false })),
        );
    };

    /** Puts whatever is missing or extra on the last instalment (PAY-002). */
    const balanceLast = () => {
        const last = rows.length - 1;
        const others = rows
            .slice(0, last)
            .reduce((sum, row) => sum + (row.amount ?? 0), 0);

        change(last, { amount: Math.max(0, project.value - others) });
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.submit(update(route));
    };

    const usedStages = new Set(rows.map((row) => row.stage_id).filter(Boolean));

    return (
        <>
            <Head title={`Rencana pembayaran: ${project.title}`} />

            <Link
                href={show(route)}
                className="text-small font-semibold text-ink-muted underline decoration-line-strong underline-offset-4 hover:text-ink"
            >
                {project.title}
            </Link>

            <div className="mt-4">
                <PageHeader
                    title="Rencana pembayaran"
                    description="Bagi nilai proyek menjadi termin. Termin jatuh tempo saat proyek dimulai atau saat klien menyetujui tahap yang terhubung. Tahap yang terhubung otomatis perlu persetujuan klien."
                />
            </div>

            <form onSubmit={submit} className="mt-8 grid max-w-3xl gap-6">
                <div
                    role="status"
                    className={cn(
                        'grid gap-1 rounded-panel border px-4 py-3 sm:flex sm:items-center sm:justify-between',
                        difference === 0
                            ? 'border-transparent bg-success-soft text-success'
                            : 'border-line bg-paper',
                    )}
                >
                    <p className="font-semibold tabular-nums">
                        Nilai proyek {formatRupiah(project.value)}, total termin{' '}
                        {formatRupiah(total)}
                    </p>
                    <p className="font-semibold tabular-nums">
                        {difference === 0
                            ? 'Seimbang'
                            : difference > 0
                              ? `Kurang ${formatRupiah(difference)} dari nilai proyek.`
                              : `Lebih ${formatRupiah(-difference)} dari nilai proyek.`}
                    </p>
                </div>

                {suggestion && (
                    <div className="flex flex-wrap items-center gap-3 rounded-panel border border-line p-4">
                        <p className="min-w-0 flex-1">
                            Saran umum: 30% uang muka, 20% saat desain
                            disetujui, 30% saat struktur selesai, 20% saat serah
                            terima.
                        </p>
                        <button
                            type="button"
                            onClick={applySuggestion}
                            className={reefButton({
                                variant: 'outline',
                                size: 'sm',
                            })}
                        >
                            Pakai saran ini
                        </button>
                    </div>
                )}

                <fieldset className="grid gap-3">
                    <legend className="sr-only">Termin</legend>
                    <InputError message={errors.instalments} />

                    <ol className="grid gap-3">
                        {rows.map((row, position) => {
                            const info = meta[position];
                            const field = (name: string) =>
                                errors[`instalments.${position}.${name}`];

                            return (
                                <li
                                    key={info.key}
                                    className="grid gap-4 rounded-panel border border-line p-4 sm:grid-cols-[2.5rem_minmax(0,1fr)]"
                                    data-test="instalment-row"
                                >
                                    <span
                                        aria-hidden="true"
                                        className="flex size-10 items-center justify-center rounded-full bg-paper font-semibold tabular-nums"
                                    >
                                        {position + 1}
                                    </span>

                                    <div className="grid gap-4">
                                        <div className="grid gap-4 sm:grid-cols-[minmax(0,1fr)_14rem]">
                                            <Field
                                                id={`i-${info.key}-label`}
                                                label={`Nama termin ${position + 1}`}
                                                error={field('label')}
                                            >
                                                <input
                                                    id={`i-${info.key}-label`}
                                                    value={row.label}
                                                    onChange={(event) =>
                                                        change(position, {
                                                            label: event.target
                                                                .value,
                                                        })
                                                    }
                                                    maxLength={100}
                                                    required
                                                    placeholder="Uang muka"
                                                    className={reefInput}
                                                />
                                            </Field>
                                            <Field
                                                id={`i-${info.key}-amount`}
                                                label="Jumlah"
                                                error={field('amount')}
                                            >
                                                <RupiahInput
                                                    id={`i-${info.key}-amount`}
                                                    value={row.amount}
                                                    onChange={(amount) =>
                                                        change(position, {
                                                            amount,
                                                        })
                                                    }
                                                    invalid={Boolean(
                                                        field('amount'),
                                                    )}
                                                />
                                            </Field>
                                        </div>

                                        <div className="grid gap-4 sm:grid-cols-[minmax(0,1fr)_8rem_8rem]">
                                            <Field
                                                id={`i-${info.key}-stage`}
                                                label="Jatuh tempo saat"
                                                error={field('stage_id')}
                                            >
                                                <select
                                                    id={`i-${info.key}-stage`}
                                                    value={row.stage_id ?? ''}
                                                    disabled={info.locked}
                                                    onChange={(event) =>
                                                        change(position, {
                                                            stage_id:
                                                                event.target
                                                                    .value ===
                                                                ''
                                                                    ? null
                                                                    : Number(
                                                                          event
                                                                              .target
                                                                              .value,
                                                                      ),
                                                        })
                                                    }
                                                    className={reefInput}
                                                >
                                                    <option value="">
                                                        Proyek dimulai
                                                    </option>
                                                    {stages.map((stage) => (
                                                        <option
                                                            key={stage.id}
                                                            value={stage.id}
                                                            disabled={
                                                                stage.unrecordable ||
                                                                (usedStages.has(
                                                                    stage.id,
                                                                ) &&
                                                                    row.stage_id !==
                                                                        stage.id)
                                                            }
                                                        >
                                                            {stage.position}.{' '}
                                                            {stage.name}{' '}
                                                            disetujui klien
                                                        </option>
                                                    ))}
                                                </select>
                                            </Field>
                                            <Field
                                                id={`i-${info.key}-pct`}
                                                label="Persen"
                                            >
                                                <input
                                                    id={`i-${info.key}-pct`}
                                                    type="number"
                                                    min={0}
                                                    max={100}
                                                    step="0.01"
                                                    value={
                                                        row.amount === null
                                                            ? ''
                                                            : Math.round(
                                                                  (row.amount /
                                                                      project.value) *
                                                                      10000,
                                                              ) / 100
                                                    }
                                                    onChange={(event) =>
                                                        change(position, {
                                                            amount:
                                                                event.target
                                                                    .value ===
                                                                ''
                                                                    ? null
                                                                    : Math.round(
                                                                          (project.value *
                                                                              Number(
                                                                                  event
                                                                                      .target
                                                                                      .value,
                                                                              )) /
                                                                              100,
                                                                      ),
                                                        })
                                                    }
                                                    className={cn(
                                                        reefInput,
                                                        'tabular-nums',
                                                    )}
                                                />
                                            </Field>
                                            <Field
                                                id={`i-${info.key}-term`}
                                                label="Tenggat (hari)"
                                                error={field('term_days')}
                                            >
                                                <input
                                                    id={`i-${info.key}-term`}
                                                    type="number"
                                                    min={0}
                                                    max={maxTermDays}
                                                    value={row.term_days}
                                                    onChange={(event) =>
                                                        change(position, {
                                                            term_days: Number(
                                                                event.target
                                                                    .value,
                                                            ),
                                                        })
                                                    }
                                                    className={cn(
                                                        reefInput,
                                                        'tabular-nums',
                                                    )}
                                                />
                                            </Field>
                                        </div>

                                        <div className="flex flex-wrap items-center gap-3">
                                            {info.locked && (
                                                <p className="flex items-center gap-2 text-small text-ink-muted">
                                                    <Lock
                                                        aria-hidden="true"
                                                        className="size-4"
                                                    />
                                                    Sudah jatuh tempo, pemicunya
                                                    tidak bisa diubah.
                                                </p>
                                            )}
                                            <div className="ml-auto flex gap-2">
                                                <IconButton
                                                    label={`Naikkan termin ${position + 1}`}
                                                    disabled={position === 0}
                                                    onClick={() =>
                                                        move(position, -1)
                                                    }
                                                >
                                                    <ArrowUp />
                                                </IconButton>
                                                <IconButton
                                                    label={`Turunkan termin ${position + 1}`}
                                                    disabled={
                                                        position ===
                                                        rows.length - 1
                                                    }
                                                    onClick={() =>
                                                        move(position, 1)
                                                    }
                                                >
                                                    <ArrowDown />
                                                </IconButton>
                                                <IconButton
                                                    label={`Hapus termin ${position + 1}`}
                                                    disabled={rows.length === 1}
                                                    onClick={() =>
                                                        setRows(
                                                            rows.filter(
                                                                (_, index) =>
                                                                    index !==
                                                                    position,
                                                            ),
                                                            meta.filter(
                                                                (_, index) =>
                                                                    index !==
                                                                    position,
                                                            ),
                                                        )
                                                    }
                                                >
                                                    <Trash2 />
                                                </IconButton>
                                            </div>
                                        </div>
                                    </div>
                                </li>
                            );
                        })}
                    </ol>

                    <div className="flex flex-wrap gap-2">
                        {rows.length < maxInstalments && (
                            <button
                                type="button"
                                className={reefButton({ variant: 'outline' })}
                                onClick={() =>
                                    setRows(
                                        [...rows, blank()],
                                        [
                                            ...meta,
                                            { key: nextKey++, locked: false },
                                        ],
                                    )
                                }
                            >
                                <Plus aria-hidden="true" />
                                Tambah termin
                            </button>
                        )}
                        {difference !== 0 && rows.length > 0 && (
                            <button
                                type="button"
                                className={reefButton({ variant: 'outline' })}
                                onClick={balanceLast}
                            >
                                Taruh selisih di termin terakhir
                            </button>
                        )}
                    </div>
                </fieldset>

                <div className="flex flex-wrap gap-3 border-t border-line pt-6">
                    <button
                        type="submit"
                        className={reefButton()}
                        disabled={form.processing || difference !== 0}
                    >
                        {form.processing && <Spinner />}
                        Simpan rencana
                    </button>
                    <Link
                        href={show(route)}
                        className={reefButton({ variant: 'outline' })}
                    >
                        Batal
                    </Link>
                </div>
            </form>
        </>
    );
}

function Field({
    id,
    label,
    error,
    children,
}: {
    id: string;
    label: string;
    error?: string;
    children: ReactNode;
}) {
    return (
        <div className="grid content-start gap-2">
            <label htmlFor={id} className="text-small font-semibold">
                {label}
            </label>
            {children}
            <InputError message={error} />
        </div>
    );
}

function IconButton({
    label,
    disabled,
    onClick,
    children,
}: {
    label: string;
    disabled?: boolean;
    onClick: () => void;
    children: ReactNode;
}) {
    return (
        <button
            type="button"
            aria-label={label}
            title={label}
            disabled={disabled}
            onClick={onClick}
            className={cn(
                reefButton({ variant: 'outline', size: 'sm' }),
                'w-11 px-0',
            )}
        >
            {children}
        </button>
    );
}
