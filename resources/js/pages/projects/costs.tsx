import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { ArrowDown, ArrowUp, Plus, Trash2 } from 'lucide-react';
import type { FormEvent, ReactNode } from 'react';
import { useState } from 'react';
import CostTable from '@/components/cost-table';
import InputError from '@/components/input-error';
import PageHeader from '@/components/page-header';
import RupiahInput from '@/components/rupiah-input';
import { Spinner } from '@/components/ui/spinner';
import { formatRupiah } from '@/lib/format';
import { reefButton } from '@/lib/reef-button';
import { reefInput } from '@/lib/reef-input';
import { cn } from '@/lib/utils';
import { show } from '@/routes/projects';
import {
    update,
    visibility as changeVisibility,
} from '@/routes/projects/costs';
import type { CostSummary, Option } from '@/types';

type Row = {
    id: number | null;
    category: string;
    description: string;
    estimated_amount: number | null;
    actual_amount: number | null;
};

type Props = {
    project: { id: number; title: string; value: number };
    items: {
        id: number;
        category: string;
        description: string;
        estimatedAmount: number;
        actualAmount: number | null;
    }[];
    summary: CostSummary;
    categories: Option[];
    visibility: string;
    visibilityOptions: Option[];
    canManage: boolean;
    maxItems: number;
};

let nextKey = 0;

/**
 * *Biaya* (F07): the cost estimate per work item with totals and variance,
 * and how much of it the client sees. Members read it; owners and admins
 * edit it. The estimate need not equal the project value, and the
 * difference is for the studio only.
 */
export default function ProjectCosts({
    project,
    items,
    summary,
    categories,
    visibility,
    visibilityOptions,
    canManage,
    maxItems,
}: Props) {
    const { currentTeam } = usePage().props;
    const route = {
        current_team: currentTeam?.slug ?? '',
        project: project.id,
    };
    const blank = (): Row => ({
        id: null,
        category: categories[0]?.value ?? 'structure',
        description: '',
        estimated_amount: null,
        actual_amount: null,
    });

    const form = useForm<{ items: Row[] }>({
        items: items.map((item) => ({
            id: item.id,
            category: item.category,
            description: item.description,
            estimated_amount: item.estimatedAmount,
            actual_amount: item.actualAmount,
        })),
    });
    const [keys, setKeys] = useState<number[]>(() =>
        items.map(() => nextKey++),
    );
    const errors = form.errors as Record<string, string | undefined>;
    const rows = form.data.items;
    const estimateTotal = rows.reduce(
        (sum, row) => sum + (row.estimated_amount ?? 0),
        0,
    );

    const setRows = (next: Row[], nextKeys: number[]) => {
        setKeys(nextKeys);
        form.setData('items', next);
    };
    const change = (position: number, changes: Partial<Row>) =>
        form.setData(
            'items',
            rows.map((row, index) =>
                index === position ? { ...row, ...changes } : row,
            ),
        );
    const move = (position: number, offset: -1 | 1) => {
        const nextRows = [...rows];
        const nextKeys = [...keys];
        const [row] = nextRows.splice(position, 1);
        const [key] = nextKeys.splice(position, 1);
        nextRows.splice(position + offset, 0, row);
        nextKeys.splice(position + offset, 0, key);
        setRows(nextRows, nextKeys);
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.submit(update(route), { preserveScroll: true });
    };

    return (
        <>
            <Head title={`Biaya: ${project.title}`} />

            <Link
                href={show(route)}
                className="text-small font-semibold text-ink-muted underline decoration-line-strong underline-offset-4 hover:text-ink"
            >
                {project.title}
            </Link>

            <div className="mt-4">
                <PageHeader
                    title="Biaya"
                    description="Rincian estimasi biaya (RAB) per pekerjaan, dengan realisasi bila sudah ada. Anda memilih seberapa banyak yang dilihat klien."
                />
            </div>

            {canManage && (
                <div className="mt-8 grid max-w-xl gap-2">
                    <label
                        htmlFor="visibility"
                        className="text-small font-semibold"
                    >
                        Yang dilihat klien
                    </label>
                    <select
                        id="visibility"
                        value={visibility}
                        onChange={(event) =>
                            router.patch(
                                changeVisibility(route).url,
                                { visibility: event.target.value },
                                { preserveScroll: true },
                            )
                        }
                        className={reefInput}
                    >
                        {visibilityOptions.map((option) => (
                            <option key={option.value} value={option.value}>
                                {option.label}
                            </option>
                        ))}
                    </select>
                    <p className="text-small text-ink-muted">
                        Realisasi biaya memperlihatkan margin, jadi bawaannya
                        hanya estimasi.
                    </p>
                </div>
            )}

            {canManage ? (
                <form onSubmit={submit} className="mt-8 grid max-w-3xl gap-6">
                    <InputError message={errors.items} />

                    {rows.length === 0 && (
                        <p className="rounded-panel border border-line bg-paper px-4 py-6 text-center text-ink-muted">
                            Belum ada rincian biaya. Tambahkan pekerjaan
                            pertama.
                        </p>
                    )}

                    <ol className="grid gap-3">
                        {rows.map((row, position) => {
                            const key = keys[position];
                            const field = (name: string) =>
                                errors[`items.${position}.${name}`];

                            return (
                                <li
                                    key={key}
                                    className="grid gap-4 rounded-panel border border-line p-4"
                                    data-test="cost-row"
                                >
                                    <div className="grid gap-4 sm:grid-cols-[14rem_minmax(0,1fr)]">
                                        <Field
                                            id={`c-${key}-cat`}
                                            label="Kategori"
                                        >
                                            <select
                                                id={`c-${key}-cat`}
                                                value={row.category}
                                                onChange={(event) =>
                                                    change(position, {
                                                        category:
                                                            event.target.value,
                                                    })
                                                }
                                                className={reefInput}
                                            >
                                                {categories.map((category) => (
                                                    <option
                                                        key={category.value}
                                                        value={category.value}
                                                    >
                                                        {category.label}
                                                    </option>
                                                ))}
                                            </select>
                                        </Field>
                                        <Field
                                            id={`c-${key}-desc`}
                                            label="Pekerjaan"
                                            error={field('description')}
                                        >
                                            <input
                                                id={`c-${key}-desc`}
                                                value={row.description}
                                                onChange={(event) =>
                                                    change(position, {
                                                        description:
                                                            event.target.value,
                                                    })
                                                }
                                                maxLength={200}
                                                required
                                                placeholder="Pondasi dan sloof"
                                                className={reefInput}
                                            />
                                        </Field>
                                    </div>
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <Field
                                            id={`c-${key}-est`}
                                            label="Estimasi"
                                            error={field('estimated_amount')}
                                        >
                                            <RupiahInput
                                                id={`c-${key}-est`}
                                                value={row.estimated_amount}
                                                onChange={(amount) =>
                                                    change(position, {
                                                        estimated_amount:
                                                            amount,
                                                    })
                                                }
                                                invalid={Boolean(
                                                    field('estimated_amount'),
                                                )}
                                            />
                                        </Field>
                                        <Field
                                            id={`c-${key}-act`}
                                            label="Realisasi (boleh kosong)"
                                            error={field('actual_amount')}
                                        >
                                            <RupiahInput
                                                id={`c-${key}-act`}
                                                value={row.actual_amount}
                                                onChange={(amount) =>
                                                    change(position, {
                                                        actual_amount: amount,
                                                    })
                                                }
                                                invalid={Boolean(
                                                    field('actual_amount'),
                                                )}
                                            />
                                        </Field>
                                    </div>
                                    <div className="ml-auto flex gap-2">
                                        <IconButton
                                            label={`Naikkan pekerjaan ${position + 1}`}
                                            disabled={position === 0}
                                            onClick={() => move(position, -1)}
                                        >
                                            <ArrowUp />
                                        </IconButton>
                                        <IconButton
                                            label={`Turunkan pekerjaan ${position + 1}`}
                                            disabled={
                                                position === rows.length - 1
                                            }
                                            onClick={() => move(position, 1)}
                                        >
                                            <ArrowDown />
                                        </IconButton>
                                        <IconButton
                                            label={`Hapus pekerjaan ${position + 1}`}
                                            onClick={() =>
                                                setRows(
                                                    rows.filter(
                                                        (_, index) =>
                                                            index !== position,
                                                    ),
                                                    keys.filter(
                                                        (_, index) =>
                                                            index !== position,
                                                    ),
                                                )
                                            }
                                        >
                                            <Trash2 />
                                        </IconButton>
                                    </div>
                                </li>
                            );
                        })}
                    </ol>

                    {rows.length < maxItems && (
                        <button
                            type="button"
                            className={cn(
                                reefButton({ variant: 'outline' }),
                                'w-fit',
                            )}
                            onClick={() =>
                                setRows(
                                    [...rows, blank()],
                                    [...keys, nextKey++],
                                )
                            }
                        >
                            <Plus aria-hidden="true" />
                            Tambah pekerjaan
                        </button>
                    )}

                    <p className="rounded-panel bg-paper px-4 py-3 text-small tabular-nums">
                        Total estimasi {formatRupiah(estimateTotal)}. Nilai
                        proyek {formatRupiah(project.value)}.{' '}
                        {estimateTotal === project.value
                            ? 'Sama dengan nilai proyek.'
                            : 'Selisihnya hanya terlihat oleh studio, karena nilai proyek bisa memuat biaya lain.'}
                    </p>

                    <div className="flex flex-wrap gap-3 border-t border-line pt-6">
                        <button
                            type="submit"
                            className={reefButton()}
                            disabled={form.processing}
                        >
                            {form.processing && <Spinner />}
                            Simpan rincian biaya
                        </button>
                        <Link
                            href={show(route)}
                            className={reefButton({ variant: 'outline' })}
                        >
                            Kembali
                        </Link>
                    </div>
                </form>
            ) : (
                <div className="mt-8 max-w-3xl">
                    <p className="mb-4 text-small text-ink-muted">
                        Hanya pemilik dan admin yang bisa mengubah rincian
                        biaya.
                    </p>
                    {summary.categories.length > 0 ? (
                        <CostTable costs={summary} />
                    ) : (
                        <p className="rounded-panel border border-line bg-paper px-4 py-6 text-center text-ink-muted">
                            Belum ada rincian biaya.
                        </p>
                    )}
                </div>
            )}

            {canManage && summary.categories.length > 0 && (
                <section
                    className="mt-12 max-w-3xl"
                    aria-labelledby="cost-summary"
                >
                    <h2
                        id="cost-summary"
                        className="mb-4 text-heading font-bold"
                    >
                        Ringkasan tersimpan
                    </h2>
                    <CostTable costs={summary} />
                </section>
            )}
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
