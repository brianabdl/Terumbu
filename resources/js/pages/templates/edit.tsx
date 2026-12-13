import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { ArrowDown, ArrowUp, Plus, Trash2 } from 'lucide-react';
import type { FormEvent, ReactNode } from 'react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import PageHeader from '@/components/page-header';
import { Spinner } from '@/components/ui/spinner';
import { reefButton } from '@/lib/reef-button';
import { reefInput } from '@/lib/reef-input';
import { cn } from '@/lib/utils';
import { index, store, update } from '@/routes/templates';
import type {
    CategoryOption,
    StageKindValue,
    TemplateStageInput,
} from '@/types';

type Props = {
    template: {
        id: number;
        name: string;
        isArchived: boolean;
        stages: {
            id: number;
            name: string;
            kind: StageKindValue;
            requiresApproval: boolean;
            revisionAllowance: number | null;
        }[];
    } | null;
    kinds: CategoryOption[];
    canManage: boolean;
};

type StageRow = TemplateStageInput & { key: number };

const DEFAULT_ALLOWANCE = 3;
const MAX_STAGES = 20;

let nextKey = 0;

const newStage = (): StageRow => ({
    key: nextKey++,
    name: '',
    kind: 'other',
    requires_approval: false,
    revision_allowance: null,
});

/**
 * Create or edit a template: a name and its stages in order (STG-002).
 * Each stage has a kind, whether the client must approve it, and for design
 * stages the agreed number of revision rounds.
 */
export default function TemplateEdit({ template, kinds, canManage }: Props) {
    const { currentTeam } = usePage().props;
    const studio = currentTeam?.slug ?? '';

    const form = useForm<{ name: string; stages: TemplateStageInput[] }>({
        name: template?.name ?? '',
        stages: template?.stages.map((stage) => ({
            name: stage.name,
            kind: stage.kind,
            requires_approval: stage.requiresApproval,
            revision_allowance: stage.revisionAllowance,
        })) ?? [
            {
                name: '',
                kind: 'other',
                requires_approval: false,
                revision_allowance: null,
            },
        ],
    });

    // Stable keys so inputs keep focus while rows move.
    const [keys, setKeys] = useState<number[]>(() =>
        form.data.stages.map(() => nextKey++),
    );
    const errors = form.errors as Record<string, string | undefined>;

    const rows: StageRow[] = form.data.stages.map((stage, position) => ({
        ...stage,
        key: keys[position],
    }));

    const setRows = (next: StageRow[]) => {
        setKeys(next.map((row) => row.key));
        form.setData(
            'stages',
            next.map(({ key: _key, ...stage }) => stage),
        );
    };

    const changeStage = (position: number, change: Partial<StageRow>) => {
        setRows(
            rows.map((row, current) => {
                if (current !== position) {
                    return row;
                }

                const updated = { ...row, ...change };

                if (change.kind) {
                    updated.revision_allowance =
                        change.kind === 'design'
                            ? (row.revision_allowance ?? DEFAULT_ALLOWANCE)
                            : null;
                }

                return updated;
            }),
        );
    };

    const move = (position: number, offset: -1 | 1) => {
        const next = [...rows];
        const [row] = next.splice(position, 1);
        next.splice(position + offset, 0, row);
        setRows(next);
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();

        if (template) {
            form.submit(
                update({ current_team: studio, stageTemplate: template.id }),
            );
        } else {
            form.submit(store({ current_team: studio }));
        }
    };

    const readOnly = !canManage;

    return (
        <>
            <Head title={template ? template.name : 'Buat template'} />

            <PageHeader
                title={template ? template.name : 'Buat template'}
                description="Tahap disalin ke setiap proyek baru dan bisa diubah per proyek. Tahap yang perlu persetujuan menahan tahap berikutnya sampai klien menyetujuinya."
            />

            <form onSubmit={submit} className="mt-8 grid max-w-3xl gap-8">
                <div className="grid gap-2">
                    <label
                        htmlFor="template-name"
                        className="text-small font-semibold"
                    >
                        Nama template
                    </label>
                    <input
                        id="template-name"
                        value={form.data.name}
                        onChange={(event) =>
                            form.setData('name', event.target.value)
                        }
                        required
                        readOnly={readOnly}
                        placeholder="Renovasi dapur"
                        aria-invalid={errors.name ? true : undefined}
                        className={cn(reefInput, 'max-w-md')}
                    />
                    <InputError message={errors.name} />
                </div>

                <fieldset className="grid gap-3">
                    <legend className="mb-1 text-subheading font-semibold">
                        Tahap
                    </legend>
                    <InputError message={errors.stages} />

                    <ol className="grid gap-3">
                        {rows.map((row, position) => (
                            <li
                                key={row.key}
                                className="grid gap-4 rounded-panel border border-line p-4 sm:grid-cols-[2.5rem_minmax(0,1fr)]"
                                data-test="template-stage-row"
                            >
                                <span
                                    aria-hidden="true"
                                    className="flex size-10 items-center justify-center rounded-full bg-paper font-semibold tabular-nums"
                                >
                                    {position + 1}
                                </span>

                                <div className="grid gap-4">
                                    <div className="grid gap-4 sm:grid-cols-[minmax(0,1fr)_12rem]">
                                        <div className="grid content-start gap-2">
                                            <label
                                                htmlFor={`stage-${row.key}-name`}
                                                className="text-small font-semibold"
                                            >
                                                Nama tahap {position + 1}
                                            </label>
                                            <input
                                                id={`stage-${row.key}-name`}
                                                value={row.name}
                                                onChange={(event) =>
                                                    changeStage(position, {
                                                        name: event.target
                                                            .value,
                                                    })
                                                }
                                                required
                                                readOnly={readOnly}
                                                placeholder="Pekerjaan struktur"
                                                aria-invalid={
                                                    errors[
                                                        `stages.${position}.name`
                                                    ]
                                                        ? true
                                                        : undefined
                                                }
                                                className={reefInput}
                                            />
                                            <InputError
                                                message={
                                                    errors[
                                                        `stages.${position}.name`
                                                    ]
                                                }
                                            />
                                        </div>

                                        <div className="grid content-start gap-2">
                                            <label
                                                htmlFor={`stage-${row.key}-kind`}
                                                className="text-small font-semibold"
                                            >
                                                Jenis
                                            </label>
                                            <select
                                                id={`stage-${row.key}-kind`}
                                                value={row.kind}
                                                disabled={readOnly}
                                                onChange={(event) =>
                                                    changeStage(position, {
                                                        kind: event.target
                                                            .value as StageKindValue,
                                                    })
                                                }
                                                className={reefInput}
                                            >
                                                {kinds.map((kind) => (
                                                    <option
                                                        key={kind.value}
                                                        value={kind.value}
                                                    >
                                                        {kind.label}
                                                    </option>
                                                ))}
                                            </select>
                                        </div>
                                    </div>

                                    <div className="flex flex-wrap items-center gap-x-6 gap-y-3">
                                        <label className="flex min-h-11 cursor-pointer items-center gap-3">
                                            <input
                                                type="checkbox"
                                                checked={row.requires_approval}
                                                disabled={readOnly}
                                                onChange={(event) =>
                                                    changeStage(position, {
                                                        requires_approval:
                                                            event.target
                                                                .checked,
                                                    })
                                                }
                                                className="size-5 accent-ink"
                                            />
                                            Perlu persetujuan klien
                                        </label>

                                        {row.kind === 'design' && (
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
                                                    readOnly={readOnly}
                                                    onChange={(event) =>
                                                        changeStage(position, {
                                                            revision_allowance:
                                                                Number(
                                                                    event.target
                                                                        .value,
                                                                ),
                                                        })
                                                    }
                                                    className={cn(
                                                        reefInput,
                                                        'h-11 w-20 tabular-nums',
                                                    )}
                                                />
                                                putaran
                                            </label>
                                        )}

                                        {!readOnly && (
                                            <div className="ml-auto flex gap-2">
                                                <IconButton
                                                    label={`Naikkan tahap ${position + 1}`}
                                                    disabled={position === 0}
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
                                                        rows.length - 1
                                                    }
                                                    onClick={() =>
                                                        move(position, 1)
                                                    }
                                                >
                                                    <ArrowDown />
                                                </IconButton>
                                                <IconButton
                                                    label={`Hapus tahap ${position + 1}`}
                                                    onClick={() =>
                                                        setRows(
                                                            rows.filter(
                                                                (_, current) =>
                                                                    current !==
                                                                    position,
                                                            ),
                                                        )
                                                    }
                                                >
                                                    <Trash2 />
                                                </IconButton>
                                            </div>
                                        )}
                                    </div>
                                    <InputError
                                        message={
                                            errors[
                                                `stages.${position}.revision_allowance`
                                            ]
                                        }
                                    />
                                </div>
                            </li>
                        ))}
                    </ol>

                    {!readOnly && rows.length < MAX_STAGES && (
                        <button
                            type="button"
                            className={reefButton({
                                variant: 'outline',
                                className: 'w-fit',
                            })}
                            onClick={() => setRows([...rows, newStage()])}
                        >
                            <Plus aria-hidden="true" />
                            Tambah tahap
                        </button>
                    )}
                </fieldset>

                <div className="flex flex-wrap gap-3 border-t border-line pt-6">
                    {!readOnly && (
                        <button
                            type="submit"
                            className={reefButton()}
                            disabled={form.processing}
                        >
                            {form.processing && <Spinner />}
                            Simpan template
                        </button>
                    )}
                    <Link
                        href={index({ current_team: studio })}
                        className={reefButton({ variant: 'outline' })}
                    >
                        {readOnly ? 'Kembali' : 'Batal'}
                    </Link>
                </div>
            </form>
        </>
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
