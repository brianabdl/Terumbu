import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { Box, Images, Lock, Upload } from 'lucide-react';
import type { FormEvent } from 'react';
import { useRef, useState } from 'react';
import ConfirmDialog from '@/components/confirm-dialog';
import DesignViewer from '@/components/design-viewer';
import type {
    DesignViewerHandle,
    PickedPoint,
} from '@/components/design-viewer';
import InputError from '@/components/input-error';
import PageHeader from '@/components/page-header';
import PinComposer from '@/components/pin-composer';
import PinPanel, { pinMarkers } from '@/components/pin-panel';
import ReasonDialog from '@/components/reason-dialog';
import RupiahInput from '@/components/rupiah-input';
import ShareButton from '@/components/share-dialog';
import StatusBadge from '@/components/status-badge';
import { Spinner } from '@/components/ui/spinner';
import VersionSwitcher, { versionBadge } from '@/components/version-switcher';
import { formatDateTime } from '@/lib/format';
import { reefButton } from '@/lib/reef-button';
import { reefInput } from '@/lib/reef-input';
import { cn } from '@/lib/utils';
import { show } from '@/routes/projects';
import { allowance as changeAllowance } from '@/routes/stages';
import {
    decision as pinDecision,
    messages as pinMessages,
    status as pinStatus,
    store as pinStore,
} from '@/routes/stages/pins';
import { destroy, publish, store } from '@/routes/stages/versions';
import type {
    DesignVersionView,
    PinItem,
    RevisionRounds,
    ShareMessage,
} from '@/types';

type Props = {
    project: { id: number; code: string; title: string; status: string };
    stage: {
        id: number;
        name: string;
        status: string;
        statusLabel: string;
        revisionAllowance: number | null;
    };
    versions: DesignVersionView[];
    selectedId: number | null;
    hasPublished: boolean;
    canWork: boolean;
    maxImages: number;
    share: { number: string; message: ShareMessage } | null;
    pins: PinItem[];
    canPin: boolean;
    rounds: RevisionRounds;
    impact: string;
    canManageRevisions: boolean;
};

/**
 * A design stage for the studio (F04): see each version, upload a draft,
 * check it, then send it to the client. Published versions stay as they
 * were sent (DRV-003).
 */
export default function ProjectDesign({
    project,
    stage,
    versions,
    selectedId,
    hasPublished,
    canWork,
    maxImages,
    share,
    pins,
    canPin,
    rounds,
    impact,
    canManageRevisions,
}: Props) {
    const { currentTeam } = usePage().props;
    const route = {
        current_team: currentTeam?.slug ?? '',
        project: project.id,
        stage: stage.id,
    };
    const [currentId, setCurrentId] = useState(selectedId);
    const [deleting, setDeleting] = useState(false);
    const viewerRef = useRef<DesignViewerHandle>(null);
    const [selectedPin, setSelectedPin] = useState<number | null>(null);
    const [pickMode, setPickMode] = useState(false);
    const [draft, setDraft] = useState<PickedPoint | null>(null);
    const [declining, setDeclining] = useState<PinItem | null>(null);
    const [editingAllowance, setEditingAllowance] = useState(false);
    const [decliningWork, setDecliningWork] = useState<PinItem | null>(null);
    const [chargingWork, setChargingWork] = useState<PinItem | null>(null);
    const [filter, setFilter] = useState<{ status: string; version: string }>({
        status: 'all',
        version: 'all',
    });
    const version =
        versions.find((item) => item.id === currentId) ?? versions[0];
    const selectPin = (pin: PinItem) => {
        const opening = pin.id !== selectedPin;
        setSelectedPin(opening ? pin.id : null);

        if (opening && pin.versionId !== version?.id) {
            setCurrentId(pin.versionId);
        } else if (opening && pin.camera) {
            viewerRef.current?.showView(pin.camera);
        }
    };
    const visiblePins = pins.filter(
        (pin) =>
            (filter.status === 'all' || pin.status === filter.status) &&
            (filter.version === 'all' ||
                String(pin.versionId) === filter.version),
    );
    const previous = version?.number
        ? versions.find((item) => item.number === (version.number ?? 0) - 1)
        : undefined;

    return (
        <>
            <Head title={`${stage.name}: ${project.title}`} />

            <Link
                href={show({
                    current_team: route.current_team,
                    project: project.id,
                })}
                className="text-small font-semibold text-ink-muted underline decoration-line-strong underline-offset-4 hover:text-ink"
            >
                {project.title}
            </Link>

            <div className="mt-4">
                <PageHeader
                    title={stage.name}
                    description="Unggah model 3D atau gambar sebagai draf, periksa, lalu kirim ke klien untuk ditinjau. Versi yang sudah dikirim tidak bisa diubah atau dihapus."
                    actions={
                        share && (
                            <ShareButton
                                message={share.message}
                                number={share.number}
                                route={{
                                    current_team: route.current_team,
                                    project: project.id,
                                }}
                                variant="outline"
                            />
                        )
                    }
                />
            </div>

            <div className="mt-8 grid gap-8 lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]">
                <section
                    aria-label="Versi desain"
                    className="grid content-start gap-4"
                >
                    {version ? (
                        <>
                            <VersionSwitcher
                                versions={versions}
                                selectedId={version.id}
                                onSelect={setCurrentId}
                            />
                            <DesignViewer
                                key={version.id}
                                ref={viewerRef}
                                version={version}
                                markers={pinMarkers(
                                    pins,
                                    version.id,
                                    selectedPin,
                                )}
                                pickMode={pickMode}
                                onPick={(picked) => {
                                    setPickMode(false);
                                    setDraft(picked);
                                }}
                                onMarkerSelect={(id) => {
                                    const pin = pins.find(
                                        (item) => item.id === id,
                                    );

                                    if (pin) {
                                        selectPin(pin);
                                    }
                                }}
                            />
                            {canWork &&
                                canPin &&
                                version.status === 'in_review' && (
                                    <button
                                        type="button"
                                        aria-pressed={pickMode}
                                        onClick={() => setPickMode(!pickMode)}
                                        className={cn(
                                            reefButton({
                                                variant: 'outline',
                                                size: 'sm',
                                            }),
                                            'w-fit',
                                        )}
                                    >
                                        <Lock aria-hidden="true" />
                                        {pickMode
                                            ? 'Batal menandai'
                                            : 'Tambah catatan internal'}
                                    </button>
                                )}
                            <div className="flex flex-wrap items-center gap-3">
                                <h2 className="text-heading font-bold">
                                    {version.label}
                                </h2>
                                <StatusBadge
                                    status={versionBadge[version.status]}
                                    label={version.statusLabel}
                                />
                                {version.roundLabel && (
                                    <span className="text-small font-semibold text-ink-muted">
                                        {version.roundLabel}
                                    </span>
                                )}
                            </div>
                            <p className="text-small text-ink-muted">
                                Diunggah {version.authorName},{' '}
                                {formatDateTime(version.createdAt)}
                                {version.publishedAt &&
                                    `. Dikirim ${formatDateTime(version.publishedAt)}`}
                            </p>
                            {version.number !== null && version.number > 1 && (
                                <ChangesPanel
                                    version={version}
                                    previous={previous}
                                />
                            )}
                        </>
                    ) : (
                        <div className="grid place-items-center gap-3 rounded-sheet border border-line bg-paper px-6 py-16 text-center">
                            <Box
                                aria-hidden="true"
                                className="size-8 text-ink-muted"
                            />
                            <p className="max-w-[40ch]">
                                Belum ada versi desain. Unggah model 3D atau
                                gambar untuk mulai meninjau bersama klien.
                            </p>
                        </div>
                    )}
                </section>

                <aside className="grid content-start gap-6">
                    <section
                        aria-label="Jatah revisi"
                        className="flex flex-wrap items-center justify-between gap-3 rounded-panel border border-line p-4"
                    >
                        <p className="font-semibold tabular-nums">
                            {rounds.label}
                        </p>
                        {canManageRevisions && stage.status !== 'completed' && (
                            <button
                                type="button"
                                onClick={() => setEditingAllowance(true)}
                                className={reefButton({
                                    variant: 'outline',
                                    size: 'sm',
                                })}
                            >
                                Ubah jatah
                            </button>
                        )}
                    </section>
                    <section
                        aria-labelledby="pins-heading"
                        className="grid gap-4"
                    >
                        <h2
                            id="pins-heading"
                            className="text-heading font-bold"
                        >
                            Revisi ({pins.length})
                        </h2>
                        <PinFilters
                            pins={pins}
                            versions={versions}
                            filter={filter}
                            onChange={setFilter}
                        />
                        <PinPanel
                            pins={visiblePins}
                            selectedId={selectedPin}
                            onSelect={selectPin}
                            empty="Belum ada revisi. Klien menandai bagian desain yang ingin diubah setelah versi dikirim."
                            messageAction={(pin) =>
                                pinMessages({ ...route, revisionPin: pin.id })
                            }
                            actions={(pin) =>
                                canWork &&
                                pin.answeredIn === null &&
                                (pin.status === 'open' ||
                                    pin.status === 'in_progress') ? (
                                    <div className="flex flex-wrap gap-2">
                                        {pin.status === 'open' && (
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    router.visit(
                                                        pinStatus({
                                                            ...route,
                                                            revisionPin: pin.id,
                                                        }),
                                                        {
                                                            data: {
                                                                status: 'in_progress',
                                                            },
                                                            preserveScroll: true,
                                                        },
                                                    )
                                                }
                                                className={reefButton({
                                                    variant: 'outline',
                                                    size: 'sm',
                                                })}
                                            >
                                                Kerjakan
                                            </button>
                                        )}
                                        <button
                                            type="button"
                                            onClick={() =>
                                                router.visit(
                                                    pinStatus({
                                                        ...route,
                                                        revisionPin: pin.id,
                                                    }),
                                                    {
                                                        data: {
                                                            status: 'done',
                                                        },
                                                        preserveScroll: true,
                                                    },
                                                )
                                            }
                                            className={reefButton({
                                                size: 'sm',
                                            })}
                                        >
                                            Tandai selesai
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => setDeclining(pin)}
                                            className={reefButton({
                                                variant: 'outline',
                                                size: 'sm',
                                            })}
                                        >
                                            Tolak
                                        </button>
                                    </div>
                                ) : null
                            }
                        />
                    </section>
                    {canWork && version?.status === 'draft' && (
                        <PublishCard
                            impact={impact}
                            version={version}
                            noteRequired={hasPublished}
                            action={publish({
                                ...route,
                                designVersion: version.id,
                            })}
                            onDelete={() => setDeleting(true)}
                        />
                    )}
                    {canWork &&
                        project.status !== 'completed' &&
                        project.status !== 'cancelled' &&
                        stage.status !== 'completed' && (
                            <UploadCard
                                action={store(route)}
                                maxImages={maxImages}
                            />
                        )}
                </aside>
            </div>

            {draft && version && (
                <PinComposer
                    title="Catatan internal"
                    description="Hanya terlihat oleh tim studio, tidak pernah oleh klien, dan tidak dihitung sebagai revisi."
                    action={pinStore({ ...route, designVersion: version.id })}
                    point={draft.point}
                    camera={draft.view}
                    submitLabel="Simpan catatan"
                    onClose={() => setDraft(null)}
                />
            )}

            {chargingWork && (
                <ReasonDialog
                    open
                    onOpenChange={(open) => !open && setChargingWork(null)}
                    title={`Tagih pekerjaan tambahan #${chargingWork.number}`}
                    description="Termin tambahan langsung jatuh tempo dan menambah total pembayaran. Klien melihat keputusan ini."
                    confirmLabel="Tagih pekerjaan tambahan"
                    action={pinDecision({
                        ...route,
                        revisionPin: chargingWork.id,
                    })}
                    askReason={false}
                    initial={{ decision: 'charge', amount: null }}
                    renderFields={({ data, setData, errors }) => (
                        <div className="grid gap-2">
                            <label
                                htmlFor="charge-amount"
                                className="text-small font-semibold"
                            >
                                Jumlah ditagih
                            </label>
                            <RupiahInput
                                id="charge-amount"
                                value={
                                    data.amount === null
                                        ? null
                                        : Number(data.amount)
                                }
                                onChange={(amount) => setData('amount', amount)}
                                invalid={Boolean(errors.amount)}
                            />
                            <InputError message={errors.amount} />
                        </div>
                    )}
                />
            )}

            {decliningWork && (
                <ReasonDialog
                    open
                    onOpenChange={(open) => !open && setDecliningWork(null)}
                    title={`Tolak pekerjaan tambahan #${decliningWork.number}?`}
                    description="Klien membaca alasannya di pin ini."
                    confirmLabel="Tolak pekerjaan tambahan"
                    action={pinDecision({
                        ...route,
                        revisionPin: decliningWork.id,
                    })}
                    initial={{ decision: 'decline' }}
                />
            )}

            {editingAllowance && (
                <ReasonDialog
                    open
                    onOpenChange={(open) => !open && setEditingAllowance(false)}
                    title="Ubah jatah revisi"
                    description="Klien melihat perubahan ini di riwayat proyek. Jatah tidak bisa lebih kecil dari putaran yang sudah terpakai."
                    confirmLabel="Simpan jatah"
                    action={changeAllowance(route)}
                    initial={{ allowance: rounds.allowance }}
                    renderFields={({ data, setData, errors }) => (
                        <div className="grid gap-2">
                            <label
                                htmlFor="new-allowance"
                                className="text-small font-semibold"
                            >
                                Jatah revisi (putaran)
                            </label>
                            <input
                                id="new-allowance"
                                type="number"
                                min={rounds.used}
                                max={10}
                                value={Number(data.allowance ?? 0)}
                                onChange={(event) =>
                                    setData(
                                        'allowance',
                                        Number(event.target.value),
                                    )
                                }
                                className={cn(reefInput, 'w-28 tabular-nums')}
                            />
                            <InputError message={errors.allowance} />
                        </div>
                    )}
                />
            )}

            {declining && (
                <ReasonDialog
                    open
                    onOpenChange={(open) => !open && setDeclining(null)}
                    title={`Tolak revisi #${declining.number}?`}
                    description="Klien membaca alasannya di pin ini dan bisa membukanya lagi sebelum versi berikutnya."
                    confirmLabel="Tolak revisi"
                    action={pinStatus({ ...route, revisionPin: declining.id })}
                    initial={{ status: 'declined' }}
                />
            )}

            {version && (
                <ConfirmDialog
                    open={deleting}
                    onOpenChange={setDeleting}
                    title="Hapus draf ini?"
                    description="Draf dan filenya dihapus. Klien belum pernah melihatnya."
                    confirmLabel="Hapus draf"
                    action={destroy({ ...route, designVersion: version.id })}
                    danger
                />
            )}
        </>
    );
}

function ChangesPanel({
    version,
    previous,
}: {
    version: DesignVersionView;
    previous?: DesignVersionView;
}) {
    return (
        <section
            aria-label={`Perubahan dari ${previous?.label ?? 'versi sebelumnya'}`}
            className="rounded-panel border border-line bg-white p-5"
        >
            <h3 className="font-semibold">
                Perubahan dari{' '}
                {previous?.label.toLowerCase() ?? 'versi sebelumnya'}
            </h3>
            <p className="mt-2 whitespace-pre-line">{version.changeNote}</p>
        </section>
    );
}

function PublishCard({
    impact,
    version,
    noteRequired,
    action,
    onDelete,
}: {
    impact: string;
    version: DesignVersionView;
    noteRequired: boolean;
    action: ReturnType<typeof publish>;
    onDelete: () => void;
}) {
    const form = useForm({ change_note: version.changeNote ?? '' });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.submit(action, { preserveScroll: true });
    };

    return (
        <form
            onSubmit={submit}
            className="grid gap-4 rounded-sheet border border-line bg-white p-5"
        >
            <h2 className="text-subheading font-semibold">
                Kirim draf ke klien
            </h2>
            <p className="text-small text-ink-muted">
                Klien bisa memutar desain, menandai bagian yang ingin diubah,
                lalu menyetujuinya. Tahap ini menunggu persetujuan klien setelah
                dikirim.
            </p>
            <p className="rounded-panel bg-paper px-4 py-3 text-small font-semibold">
                {impact}
            </p>
            <div className="grid gap-2">
                <label
                    htmlFor="change-note"
                    className="text-small font-semibold"
                >
                    Apa yang berubah
                    {noteRequired ? '' : ' (boleh kosong untuk versi pertama)'}
                </label>
                <textarea
                    id="change-note"
                    value={form.data.change_note}
                    onChange={(event) =>
                        form.setData('change_note', event.target.value)
                    }
                    maxLength={500}
                    rows={3}
                    required={noteRequired}
                    placeholder="Atap dibuat lebih landai, jendela depan diperlebar."
                    className={cn(reefInput, 'h-auto py-3')}
                />
                <InputError message={form.errors.change_note} />
            </div>
            <div className="flex flex-wrap gap-2">
                <button
                    type="submit"
                    className={reefButton()}
                    disabled={form.processing}
                >
                    {form.processing && <Spinner />}
                    Kirim ke klien
                </button>
                <button
                    type="button"
                    onClick={onDelete}
                    className={reefButton({ variant: 'outline' })}
                >
                    Hapus draf
                </button>
            </div>
        </form>
    );
}

function UploadCard({
    action,
    maxImages,
}: {
    action: ReturnType<typeof store>;
    maxImages: number;
}) {
    const form = useForm<{
        kind: 'model' | 'images';
        model: File | null;
        poster: File | null;
        images: File[];
    }>({ kind: 'model', model: null, poster: null, images: [] });
    const errors = form.errors as Record<string, string | undefined>;
    const imageError = Object.entries(errors).find(([key]) =>
        key.startsWith('images'),
    )?.[1];

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.submit(action, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    };

    return (
        <form
            onSubmit={submit}
            className="grid gap-4 rounded-sheet border border-line bg-paper p-5"
        >
            <h2 className="text-subheading font-semibold">Unggah versi baru</h2>

            <div
                role="radiogroup"
                aria-label="Jenis desain"
                className="grid grid-cols-2 gap-2"
            >
                {(
                    [
                        ['model', 'Model 3D', Box],
                        ['images', 'Gambar', Images],
                    ] as const
                ).map(([value, label, Icon]) => (
                    <button
                        key={value}
                        type="button"
                        role="radio"
                        aria-checked={form.data.kind === value}
                        onClick={() => form.setData('kind', value)}
                        className={cn(
                            'flex min-h-12 items-center justify-center gap-2 rounded-control border font-semibold',
                            form.data.kind === value
                                ? 'border-ink bg-ink text-white'
                                : 'border-line-strong bg-white',
                        )}
                    >
                        <Icon aria-hidden="true" className="size-4" />
                        {label}
                    </button>
                ))}
            </div>

            {form.data.kind === 'model' ? (
                <>
                    <div className="grid gap-2">
                        <label
                            htmlFor="model-file"
                            className="text-small font-semibold"
                        >
                            File GLB (glTF biner), maksimal 20 MB
                        </label>
                        <input
                            id="model-file"
                            type="file"
                            accept=".glb,model/gltf-binary"
                            onChange={(event) =>
                                form.setData(
                                    'model',
                                    event.target.files?.[0] ?? null,
                                )
                            }
                            className={cn(reefInput, 'h-auto py-2.5')}
                        />
                        <InputError message={errors.model} />
                    </div>
                    <div className="grid gap-2">
                        <label
                            htmlFor="poster-file"
                            className="text-small font-semibold"
                        >
                            Gambar sampul (boleh kosong)
                        </label>
                        <input
                            id="poster-file"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            onChange={(event) =>
                                form.setData(
                                    'poster',
                                    event.target.files?.[0] ?? null,
                                )
                            }
                            className={cn(reefInput, 'h-auto py-2.5')}
                        />
                        <p className="text-small text-ink-muted">
                            Tampil selagi model dimuat, dan di ponsel yang tidak
                            bisa membuka 3D.
                        </p>
                        <InputError message={errors.poster} />
                    </div>
                </>
            ) : (
                <div className="grid gap-2">
                    <label
                        htmlFor="image-files"
                        className="text-small font-semibold"
                    >
                        Gambar JPG, PNG atau WebP, 1 sampai {maxImages}
                    </label>
                    <input
                        id="image-files"
                        type="file"
                        multiple
                        accept="image/jpeg,image/png,image/webp"
                        onChange={(event) =>
                            form.setData(
                                'images',
                                Array.from(event.target.files ?? []).slice(
                                    0,
                                    maxImages,
                                ),
                            )
                        }
                        className={cn(reefInput, 'h-auto py-2.5')}
                    />
                    <InputError message={imageError} />
                </div>
            )}

            {form.progress && (
                <div
                    role="progressbar"
                    aria-label="Mengunggah"
                    aria-valuenow={form.progress.percentage ?? 0}
                    aria-valuemin={0}
                    aria-valuemax={100}
                    className="h-1.5 overflow-hidden rounded-full bg-line"
                >
                    <div
                        className="h-full bg-ink"
                        style={{ width: `${form.progress.percentage ?? 0}%` }}
                    />
                </div>
            )}

            <button
                type="submit"
                className={cn(
                    reefButton({ variant: 'outline' }),
                    'w-full bg-white',
                )}
                disabled={form.processing}
            >
                {form.processing ? <Spinner /> : <Upload aria-hidden="true" />}
                Unggah draf
            </button>
        </form>
    );
}

const STATUS_FILTERS = [
    ['all', 'Semua'],
    ['open', 'Baru'],
    ['in_progress', 'Dikerjakan'],
    ['done', 'Selesai'],
    ['declined', 'Ditolak'],
    ['withdrawn', 'Ditarik'],
] as const;

/** Filters by status and version, each with its count (DRV-026). */
function PinFilters({
    pins,
    versions,
    filter,
    onChange,
}: {
    pins: PinItem[];
    versions: DesignVersionView[];
    filter: { status: string; version: string };
    onChange: (filter: { status: string; version: string }) => void;
}) {
    if (pins.length === 0) {
        return null;
    }

    const published = versions.filter((version) => version.number !== null);

    return (
        <div className="grid gap-2">
            <div
                role="group"
                aria-label="Saring status revisi"
                className="flex flex-wrap gap-2"
            >
                {STATUS_FILTERS.map(([value, label]) => {
                    const count =
                        value === 'all'
                            ? pins.length
                            : pins.filter((pin) => pin.status === value).length;
                    const active = filter.status === value;

                    return (
                        <button
                            key={value}
                            type="button"
                            aria-pressed={active}
                            onClick={() =>
                                onChange({ ...filter, status: value })
                            }
                            className={cn(
                                'min-h-11 rounded-full border px-3 text-small font-semibold tabular-nums',
                                active
                                    ? 'border-ink bg-ink text-white'
                                    : 'border-line-strong bg-white',
                            )}
                        >
                            {label} {count}
                        </button>
                    );
                })}
            </div>
            {published.length > 1 && (
                <label className="flex items-center gap-2 text-small font-semibold">
                    Versi
                    <select
                        value={filter.version}
                        onChange={(event) =>
                            onChange({ ...filter, version: event.target.value })
                        }
                        className={cn(reefInput, 'h-11 w-auto')}
                    >
                        <option value="all">Semua versi ({pins.length})</option>
                        {published.map((version) => (
                            <option key={version.id} value={String(version.id)}>
                                {version.label} (
                                {
                                    pins.filter(
                                        (pin) => pin.versionId === version.id,
                                    ).length
                                }
                                )
                            </option>
                        ))}
                    </select>
                </label>
            )}
        </div>
    );
}
