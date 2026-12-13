import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { ArrowDown, ArrowUp, Lock, Plus, Trash2 } from 'lucide-react';
import type { FormEvent, ReactNode } from 'react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import PageHeader from '@/components/page-header';
import StatusBadge from '@/components/status-badge';
import { Spinner } from '@/components/ui/spinner';
import { reefButton } from '@/lib/reef-button';
import { reefInput } from '@/lib/reef-input';
import { cn } from '@/lib/utils';
import { show } from '@/routes/projects';
import { update } from '@/routes/projects/stages';
import type { CategoryOption, StageKindValue, StageStatusValue } from '@/types';

type Props = {
    project: { id: number; code: string; title: string };
    stages: {
        id: number;
        name: string;
        kind: StageKindValue;
        requiresApproval: boolean;
        revisionAllowance: number | null;
        dueDate: string | null;
        status: StageStatusValue;
        statusLabel: string;
    }[];
    kinds: CategoryOption[];
    maxStages: number;
    blockedReason: string | null;
};

type StageInput = {
    id: number | null;
    name: string;
    kind: StageKindValue;
    requires_approval: boolean;
    revision_allowance: number | null;
    due_date: string | null;
};

/** What the server knows about a row that the form does not send back. */
type RowInfo = {
    key: number;
    status: StageStatusValue;
    statusLabel: string;
    savedKind: StageKindValue | null;
};

const DEFAULT_ALLOWANCE = 3;

let nextKey = 0;

/**
 * A project's own stage plan (STG-004, STG-005). Stages not started yet can
 * be added, renamed, moved and removed; started and completed stages stay
 * where they are, and only the due date of an unfinished stage changes.
 * The client sees what changed in the project history.
 */
export default function ProjectStages({
    project,
    stages,
    kinds,
    maxStages,
    blockedReason,
}: Props) {
    const { currentTeam } = usePage().props;
    const route = {
        current_team: currentTeam?.slug ?? '',
        project: project.id,
    };

    const form = useForm<{ stages: StageInput[] }>({
        stages: stages.map((stage) => ({
            id: stage.id,
            name: stage.name,
            kind: stage.kind,
            requires_approval: stage.requiresApproval,
            revision_allowance: stage.revisionAllowance,
            due_date: stage.dueDate,
        })),
    });
    const [info, setInfo] = useState<RowInfo[]>(() =>
        stages.map((stage) => ({
            key: nextKey++,
            status: stage.status,
            statusLabel: stage.statusLabel,
            savedKind: stage.kind,
        })),
    );
    const errors = form.errors as Record<string, string | undefined>;
    const savedAllowance = new Map(
        stages.map((stage) => [stage.id, stage.revisionAllowance]),
    );

    const setRows = (rows: StageInput[], rowInfo: RowInfo[]) => {
        setInfo(rowInfo);
        form.setData('stages', rows);
    };

    const change = (position: number, changes: Partial<StageInput>) => {
        form.setData(
            'stages',
            form.data.stages.map((row, current) => {
                if (current !== position) {
                    return row;
                }

                const updated = { ...row, ...changes };

                if (changes.kind) {
                    updated.revision_allowance =
                        changes.kind === 'design'
                            ? (row.revision_allowance ?? DEFAULT_ALLOWANCE)
                            : null;
                }

                return updated;
            }),
        );
    };

    const move = (position: number, offset: -1 | 1) => {
        const rows = [...form.data.stages];
        const rowInfo = [...info];
        const [row] = rows.splice(position, 1);
        const [meta] = rowInfo.splice(position, 1);
        rows.splice(position + offset, 0, row);
        rowInfo.splice(position + offset, 0, meta);
        setRows(rows, rowInfo);
    };

    const remove = (position: number) =>
        setRows(
            form.data.stages.filter((_, index) => index !== position),
            info.filter((_, index) => index !== position),
        );

    const add = () =>
        setRows(
            [
                ...form.data.stages,
                {
                    id: null,
                    name: '',
                    kind: 'other',
                    requires_approval: false,
                    revision_allowance: null,
                    due_date: null,
                },
            ],
            [
                ...info,
                {
                    key: nextKey++,
                    status: 'pending',
                    statusLabel: 'Belum mulai',
                    savedKind: null,
                },
            ],
        );

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.submit(update(route));
    };

    return (
        <>
            <Head title={`Atur tahap: ${project.title}`} />

            <Link
                href={show(route)}
                className="text-small font-semibold text-ink-muted underline decoration-line-strong underline-offset-4 hover:text-ink"
            >
                {project.title}
            </Link>

            <div className="mt-4">
                <PageHeader
                    title="Atur tahap"
                    description="Tahap yang belum dimulai bisa ditambah, diganti nama, dipindah dan dihapus. Tahap yang sudah dimulai tetap di urutannya. Klien melihat perubahan ini di riwayat proyek."
                />
            </div>

            {blockedReason && (
                <p
                    role="status"
                    className="mt-6 max-w-3xl rounded-panel border border-line bg-paper px-4 py-3 font-semibold"
                >
                    {blockedReason}
                </p>
            )}

            <form onSubmit={submit} className="mt-8 grid max-w-3xl gap-8">
                <fieldset className="grid gap-3">
                    <legend className="sr-only">Tahap proyek</legend>
                    <InputError message={errors.stages} />

                    <ol className="grid gap-3">
                        {form.data.stages.map((row, position) => {
                            const meta = info[position];
                            const locked = meta.status !== 'pending';
                            const finished = meta.status === 'completed';
                            const allowanceEditable =
                                row.kind === 'design' &&
                                meta.savedKind !== 'design';
                            const field = (name: string) =>
                                errors[`stages.${position}.${name}`];

                            return (
                                <li
                                    key={meta.key}
                                    className={cn(
                                        'grid gap-4 rounded-panel border border-line p-4 sm:grid-cols-[2.5rem_minmax(0,1fr)]',
                                        locked && 'bg-paper',
                                    )}
                                    data-test="project-stage-row"
                                >
                                    <span
                                        aria-hidden="true"
                                        className="flex size-10 items-center justify-center rounded-full border border-line bg-white font-semibold tabular-nums"
                                    >
                                        {position + 1}
                                    </span>

                                    <div className="grid gap-4">
                                        {locked ? (
                                            <div className="flex flex-wrap items-start justify-between gap-3">
                                                <div className="min-w-0">
                                                    <p className="font-semibold">
                                                        {row.name}
                                                    </p>
                                                    <p className="mt-1 flex items-center gap-2 text-small text-ink-muted">
                                                        <Lock
                                                            aria-hidden="true"
                                                            className="size-4"
                                                        />
                                                        {finished
                                                            ? 'Sudah selesai, tidak bisa diubah.'
                                                            : 'Sudah dimulai. Hanya tenggatnya yang bisa diubah.'}
                                                    </p>
                                                </div>
                                                <StatusBadge
                                                    status={
                                                        finished
                                                            ? 'done'
                                                            : meta.status ===
                                                                'awaiting_approval'
                                                              ? 'awaiting-approval'
                                                              : 'in-progress'
                                                    }
                                                    label={meta.statusLabel}
                                                />
                                            </div>
                                        ) : (
                                            <div className="grid gap-4 sm:grid-cols-[minmax(0,1fr)_12rem]">
                                                <Field
                                                    id={`stage-${meta.key}-name`}
                                                    label={`Nama tahap ${position + 1}`}
                                                    error={field('name')}
                                                >
                                                    <input
                                                        id={`stage-${meta.key}-name`}
                                                        value={row.name}
                                                        onChange={(event) =>
                                                            change(position, {
                                                                name: event
                                                                    .target
                                                                    .value,
                                                            })
                                                        }
                                                        required
                                                        maxLength={100}
                                                        placeholder="Pekerjaan kolam"
                                                        aria-invalid={
                                                            field('name')
                                                                ? true
                                                                : undefined
                                                        }
                                                        className={reefInput}
                                                    />
                                                </Field>
                                                <Field
                                                    id={`stage-${meta.key}-kind`}
                                                    label="Jenis"
                                                >
                                                    <select
                                                        id={`stage-${meta.key}-kind`}
                                                        value={row.kind}
                                                        onChange={(event) =>
                                                            change(position, {
                                                                kind: event
                                                                    .target
                                                                    .value as StageKindValue,
                                                            })
                                                        }
                                                        className={reefInput}
                                                    >
                                                        {kinds.map((kind) => (
                                                            <option
                                                                key={kind.value}
                                                                value={
                                                                    kind.value
                                                                }
                                                            >
                                                                {kind.label}
                                                            </option>
                                                        ))}
                                                    </select>
                                                </Field>
                                            </div>
                                        )}

                                        <div className="flex flex-wrap items-end gap-x-6 gap-y-3">
                                            {!finished && (
                                                <Field
                                                    id={`stage-${meta.key}-due`}
                                                    label="Tenggat (boleh kosong)"
                                                    error={field('due_date')}
                                                >
                                                    <input
                                                        id={`stage-${meta.key}-due`}
                                                        type="date"
                                                        value={
                                                            row.due_date ?? ''
                                                        }
                                                        onChange={(event) =>
                                                            change(position, {
                                                                due_date:
                                                                    event.target
                                                                        .value ||
                                                                    null,
                                                            })
                                                        }
                                                        className={cn(
                                                            reefInput,
                                                            'w-48',
                                                        )}
                                                    />
                                                </Field>
                                            )}

                                            {!locked && (
                                                <label className="flex min-h-11 cursor-pointer items-center gap-3">
                                                    <input
                                                        type="checkbox"
                                                        checked={
                                                            row.requires_approval
                                                        }
                                                        onChange={(event) =>
                                                            change(position, {
                                                                requires_approval:
                                                                    event.target
                                                                        .checked,
                                                            })
                                                        }
                                                        className="size-5 accent-ink"
                                                    />
                                                    Perlu persetujuan klien
                                                </label>
                                            )}

                                            {!locked &&
                                                row.kind === 'design' &&
                                                (allowanceEditable ? (
                                                    <label className="flex min-h-11 items-center gap-3">
                                                        Jatah revisi
                                                        <input
                                                            type="number"
                                                            min={0}
                                                            max={10}
                                                            value={
                                                                row.revision_allowance ??
                                                                0
                                                            }
                                                            onChange={(event) =>
                                                                change(
                                                                    position,
                                                                    {
                                                                        revision_allowance:
                                                                            Number(
                                                                                event
                                                                                    .target
                                                                                    .value,
                                                                            ),
                                                                    },
                                                                )
                                                            }
                                                            className={cn(
                                                                reefInput,
                                                                'h-11 w-20 tabular-nums',
                                                            )}
                                                        />
                                                        putaran
                                                    </label>
                                                ) : (
                                                    <p className="flex min-h-11 items-center text-ink-muted tabular-nums">
                                                        Jatah revisi{' '}
                                                        {row.id === null
                                                            ? 0
                                                            : (savedAllowance.get(
                                                                  row.id,
                                                              ) ?? 0)}{' '}
                                                        putaran
                                                    </p>
                                                ))}

                                            {!locked && (
                                                <div className="ml-auto flex gap-2">
                                                    <IconButton
                                                        label={`Naikkan tahap ${position + 1}`}
                                                        disabled={
                                                            position === 0
                                                        }
                                                        onClick={() =>
                                                            move(position, -1)
                                                        }
                                                    >
                                                        <ArrowUp />
                                                    </IconButton>
                                                    <IconButton
                                                        label={`Turunkan tahap ${position + 1}`}
                                                        disabled={
                                                            position ===
                                                            form.data.stages
                                                                .length -
                                                                1
                                                        }
                                                        onClick={() =>
                                                            move(position, 1)
                                                        }
                                                    >
                                                        <ArrowDown />
                                                    </IconButton>
                                                    <IconButton
                                                        label={`Hapus tahap ${position + 1}`}
                                                        disabled={
                                                            form.data.stages
                                                                .length === 1
                                                        }
                                                        onClick={() =>
                                                            remove(position)
                                                        }
                                                    >
                                                        <Trash2 />
                                                    </IconButton>
                                                </div>
                                            )}
                                        </div>
                                        <InputError
                                            message={field(
                                                'revision_allowance',
                                            )}
                                        />
                                    </div>
                                </li>
                            );
                        })}
                    </ol>

                    {form.data.stages.length < maxStages && (
                        <button
                            type="button"
                            className={reefButton({
                                variant: 'outline',
                                className: 'w-fit',
                            })}
                            onClick={add}
                        >
                            <Plus aria-hidden="true" />
                            Tambah tahap
                        </button>
                    )}
                </fieldset>

                <div className="flex flex-wrap gap-3 border-t border-line pt-6">
                    <button
                        type="submit"
                        className={reefButton()}
                        disabled={form.processing || blockedReason !== null}
                    >
                        {form.processing && <Spinner />}
                        Simpan rencana tahap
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
