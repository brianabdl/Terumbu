import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft, Crosshair, NotebookPen } from 'lucide-react';
import type { FormEvent } from 'react';
import { useRef, useState } from 'react';
import DesignViewer from '@/components/design-viewer';
import type {
    DesignViewerHandle,
    PickedPoint,
} from '@/components/design-viewer';
import PinComposer from '@/components/pin-composer';
import PinPanel, { pinMarkers } from '@/components/pin-panel';
import StageDecisionSheet from '@/components/stage-decision-sheet';
import StatusBadge from '@/components/status-badge';
import StudioMark from '@/components/studio-mark';
import { Spinner } from '@/components/ui/spinner';
import VersionSwitcher, { versionBadge } from '@/components/version-switcher';
import { formatDate } from '@/lib/format';
import { reefButton } from '@/lib/reef-button';
import { reefInput } from '@/lib/reef-input';
import { cn } from '@/lib/utils';
import { show } from '@/routes/tracker';
import { messages, reopen, store, withdraw } from '@/routes/tracker/pins';
import { approve } from '@/routes/tracker/stages';
import type {
    CameraView,
    DesignPoint,
    DesignVersionView,
    PinItem,
    RevisionRounds,
} from '@/types';

type Props = {
    studio: { name: string; logoUrl: string | null };
    project: { code: string; title: string; status: string };
    stage: { id: number; name: string; status: string; statusLabel: string };
    versions: DesignVersionView[];
    selectedId: number | null;
    /** Present only while the client can approve the version in review. */
    approvalStatement: string | null;
    canPin: boolean;
    pins: PinItem[];
    rounds: RevisionRounds;
};

type Draft = { point: DesignPoint | null; camera: CameraView | null };

/**
 * The client's design review (F04): rotate the version in review, tap the
 * part to change and say what, follow each request's answer, and approve
 * the design when it is right. Earlier versions open read-only.
 */
export default function TrackerDesign({
    studio,
    project,
    stage,
    versions,
    selectedId,
    approvalStatement,
    canPin,
    pins,
    rounds,
}: Props) {
    const viewerRef = useRef<DesignViewerHandle>(null);
    const [currentId, setCurrentId] = useState(selectedId);
    const [approving, setApproving] = useState(false);
    const [pickMode, setPickMode] = useState(false);
    const [draft, setDraft] = useState<Draft | null>(null);
    const [selectedPin, setSelectedPin] = useState<number | null>(null);
    const [hint, setHint] = useState('');
    const [comparing, setComparing] = useState(false);
    const [phoneSide, setPhoneSide] = useState<'current' | 'previous'>(
        'current',
    );
    const compareRef = useRef<DesignViewerHandle>(null);
    const version =
        versions.find((item) => item.id === currentId) ?? versions[0];
    const reviewing = version?.status === 'in_review';
    const versionPins = version
        ? pins.filter((pin) => pin.versionId === version.id)
        : [];
    const previous = version?.number
        ? versions.find((item) => item.number === (version.number ?? 0) - 1)
        : undefined;
    const openPins = versionPins.filter(
        (pin) => pin.status === 'open' || pin.status === 'in_progress',
    );

    const selectPin = (pin: PinItem) => {
        setSelectedPin(pin.id === selectedPin ? null : pin.id);

        if (pin.camera && pin.id !== selectedPin) {
            viewerRef.current?.showView(pin.camera);
        }
    };

    const picked = ({ point, view }: PickedPoint) => {
        setPickMode(false);
        setHint('');
        setDraft({ point, camera: view });
    };

    return (
        <>
            <Head title={`${stage.name}: ${project.title}`} />

            <main className="mx-auto grid max-w-[1100px] gap-4 px-3 pt-3 sm:px-5 sm:pt-10">
                <header className="flex items-center justify-between gap-3 px-2">
                    <Link
                        href={show({ code: project.code })}
                        className="flex min-h-11 items-center gap-2 font-semibold underline decoration-line-strong underline-offset-4"
                    >
                        <ArrowLeft aria-hidden="true" className="size-4" />
                        {project.title}
                    </Link>
                    <span className="flex items-center gap-2">
                        <StudioMark
                            name={studio.name}
                            logoUrl={studio.logoUrl}
                            className="size-8"
                        />
                        <span className="sr-only">{studio.name}</span>
                    </span>
                </header>

                {version ? (
                    <div className="grid gap-4 lg:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)]">
                        <article className="grid content-start gap-4 rounded-sheet border border-line bg-white p-4 sm:p-6">
                            <h1 className="text-heading font-bold">
                                {stage.name}
                            </h1>
                            <VersionSwitcher
                                versions={versions}
                                selectedId={version.id}
                                onSelect={setCurrentId}
                            />
                            {previous && (
                                <div className="flex flex-wrap items-center gap-3">
                                    <label className="flex min-h-11 cursor-pointer items-center gap-2 font-semibold">
                                        <input
                                            type="checkbox"
                                            checked={comparing}
                                            onChange={(event) => {
                                                setComparing(
                                                    event.target.checked,
                                                );
                                                setPickMode(false);
                                            }}
                                            className="size-5 accent-ink"
                                        />
                                        Bandingkan dengan{' '}
                                        {previous.label.toLowerCase()}
                                    </label>
                                    {comparing && (
                                        <div
                                            role="group"
                                            aria-label="Versi yang ditampilkan"
                                            className="flex gap-2 md:hidden"
                                        >
                                            {(
                                                ['current', 'previous'] as const
                                            ).map((side) => (
                                                <button
                                                    key={side}
                                                    type="button"
                                                    aria-pressed={
                                                        phoneSide === side
                                                    }
                                                    onClick={() =>
                                                        setPhoneSide(side)
                                                    }
                                                    className={cn(
                                                        'min-h-11 rounded-full border px-4 text-small font-semibold',
                                                        phoneSide === side
                                                            ? 'border-ink bg-ink text-white'
                                                            : 'border-line-strong bg-white',
                                                    )}
                                                >
                                                    {side === 'current'
                                                        ? version.label
                                                        : previous.label}
                                                </button>
                                            ))}
                                        </div>
                                    )}
                                </div>
                            )}
                            {comparing && previous ? (
                                <div className="grid gap-3 md:grid-cols-2">
                                    <div
                                        className={cn(
                                            'grid gap-2',
                                            phoneSide !== 'previous' &&
                                                'max-md:hidden',
                                        )}
                                    >
                                        <p className="text-small font-semibold">
                                            {previous.label}
                                        </p>
                                        <DesignViewer
                                            key={`compare-${previous.id}`}
                                            ref={compareRef}
                                            version={previous}
                                            markers={pinMarkers(
                                                pins,
                                                previous.id,
                                                null,
                                            )}
                                            onCameraChange={(view) =>
                                                viewerRef.current?.showView(
                                                    view,
                                                )
                                            }
                                        />
                                    </div>
                                    <div
                                        className={cn(
                                            'grid gap-2',
                                            phoneSide !== 'current' &&
                                                'max-md:hidden',
                                        )}
                                    >
                                        <p className="text-small font-semibold">
                                            {version.label}
                                        </p>
                                        <DesignViewer
                                            key={`compare-${version.id}`}
                                            ref={viewerRef}
                                            version={version}
                                            markers={pinMarkers(
                                                pins,
                                                version.id,
                                                selectedPin,
                                            )}
                                            onCameraChange={(view) =>
                                                compareRef.current?.showView(
                                                    view,
                                                )
                                            }
                                        />
                                    </div>
                                </div>
                            ) : (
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
                                    onPick={picked}
                                    onMarkerSelect={(id) => {
                                        const pin = pins.find(
                                            (item) => item.id === id,
                                        );

                                        if (pin) {
                                            selectPin(pin);
                                        }
                                    }}
                                    onMessage={setHint}
                                />
                            )}
                            <p
                                role="status"
                                aria-live="polite"
                                className={cn(
                                    'text-small font-semibold',
                                    !hint && !pickMode && 'sr-only',
                                )}
                            >
                                {hint ||
                                    (pickMode
                                        ? 'Ketuk bagian desain yang ingin diubah.'
                                        : '')}
                            </p>

                            <div className="flex flex-wrap items-center gap-3">
                                <h2 className="text-subheading font-semibold">
                                    {version.label}
                                </h2>
                                <StatusBadge
                                    status={versionBadge[version.status]}
                                    label={version.statusLabel}
                                />
                                {version.publishedAt && (
                                    <span className="text-small text-ink-muted">
                                        Dikirim{' '}
                                        {formatDate(version.publishedAt)}
                                    </span>
                                )}
                            </div>
                            {version.changeNote && (
                                <section className="rounded-panel border border-line bg-paper p-4">
                                    <h3 className="font-semibold">
                                        Perubahan dari versi{' '}
                                        {(version.number ?? 1) - 1}
                                    </h3>
                                    <p className="mt-2 whitespace-pre-line">
                                        {version.changeNote}
                                    </p>
                                    {pins.some(
                                        (pin) =>
                                            pin.answeredIn === version.number,
                                    ) && (
                                        <ul className="mt-3 grid gap-1 text-small">
                                            {pins
                                                .filter(
                                                    (pin) =>
                                                        pin.answeredIn ===
                                                        version.number,
                                                )
                                                .map((pin) => (
                                                    <li key={pin.id}>
                                                        #{pin.number} {pin.note}
                                                        :{' '}
                                                        <span className="font-semibold">
                                                            {pin.statusLabel.toLowerCase()}
                                                        </span>
                                                    </li>
                                                ))}
                                        </ul>
                                    )}
                                </section>
                            )}

                            {reviewing && canPin ? (
                                <div className="grid gap-3 sm:grid-cols-2">
                                    {approvalStatement && (
                                        <button
                                            type="button"
                                            onClick={() => setApproving(true)}
                                            className={cn(
                                                reefButton(),
                                                'w-full',
                                            )}
                                        >
                                            Setujui desain
                                        </button>
                                    )}
                                    <button
                                        type="button"
                                        aria-pressed={pickMode}
                                        onClick={() => {
                                            setPickMode(!pickMode);
                                            setHint('');
                                        }}
                                        className={cn(
                                            reefButton({ variant: 'outline' }),
                                            'w-full',
                                        )}
                                    >
                                        <Crosshair aria-hidden="true" />
                                        {pickMode
                                            ? 'Selesai menandai'
                                            : 'Tandai revisi'}
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() =>
                                            setDraft({
                                                point: null,
                                                camera:
                                                    viewerRef.current?.currentView() ??
                                                    null,
                                            })
                                        }
                                        className="flex min-h-11 items-center gap-2 font-semibold underline decoration-line-strong underline-offset-4 sm:col-span-2"
                                    >
                                        <NotebookPen
                                            aria-hidden="true"
                                            className="size-4"
                                        />
                                        Tulis catatan umum tanpa menandai
                                    </button>
                                </div>
                            ) : (
                                !reviewing && (
                                    <p className="text-small text-ink-muted">
                                        Versi ini hanya untuk dilihat. Revisi
                                        dan persetujuan dilakukan di versi
                                        terbaru.
                                    </p>
                                )
                            )}
                        </article>

                        <section
                            aria-labelledby="pins-heading"
                            className="grid content-start gap-4 rounded-sheet border border-line bg-white p-4 sm:p-6"
                        >
                            <h2
                                id="pins-heading"
                                className="text-heading font-bold"
                            >
                                Revisi {version.label.toLowerCase()} (
                                {versionPins.length})
                            </h2>
                            <PinPanel
                                pins={versionPins}
                                selectedId={selectedPin}
                                onSelect={selectPin}
                                empty="Belum ada revisi di versi ini."
                                messageAction={(pin) =>
                                    messages({
                                        code: project.code,
                                        pin: pin.id,
                                    })
                                }
                                actions={(pin) => (
                                    <ClientPinActions
                                        pin={pin}
                                        code={project.code}
                                        reviewing={reviewing && canPin}
                                    />
                                )}
                            />
                        </section>
                    </div>
                ) : (
                    <p className="rounded-sheet border border-line bg-white py-16 text-center text-ink-muted">
                        Studio belum mengirim desain untuk tahap ini.
                    </p>
                )}
            </main>

            {draft && version && (
                <PinComposer
                    title={draft.point ? 'Tandai revisi' : 'Catatan umum'}
                    description={
                        draft.point
                            ? 'Studio melihat bagian ini dari sudut pandang yang sama dengan Anda.'
                            : 'Catatan tanpa titik, untuk permintaan yang tidak menunjuk satu bagian.'
                    }
                    action={store({ code: project.code, stage: stage.id })}
                    point={draft.point}
                    camera={draft.camera}
                    designVersionId={version.id}
                    warning={
                        rounds.left === 0
                            ? 'Jatah revisi sudah habis. Revisi ini dicatat sebagai pekerjaan tambahan dan studio bisa mengenakan biaya.'
                            : null
                    }
                    submitLabel={
                        rounds.left === 0
                            ? 'Lanjutkan sebagai pekerjaan tambahan'
                            : 'Kirim revisi'
                    }
                    onClose={() => setDraft(null)}
                />
            )}

            {approving && approvalStatement && (
                <StageDecisionSheet
                    mode="approve"
                    stageName={stage.name}
                    statement={approvalStatement}
                    action={approve({ code: project.code, stage: stage.id })}
                    openPins={openPins.map(
                        (pin) => `#${pin.number} ${pin.note}`,
                    )}
                    onClose={() => setApproving(false)}
                />
            )}
        </>
    );
}

function ClientPinActions({
    pin,
    code,
    reviewing,
}: {
    pin: PinItem;
    code: string;
    reviewing: boolean;
}) {
    const form = useForm({ body: '' });

    if (!pin.isOwn || !reviewing) {
        return null;
    }

    if (pin.status === 'open') {
        return (
            <button
                type="button"
                onClick={() =>
                    router.post(
                        withdraw({ code, pin: pin.id }).url,
                        {},
                        { preserveScroll: true },
                    )
                }
                className={cn(
                    reefButton({ variant: 'outline', size: 'sm' }),
                    'w-fit',
                )}
            >
                Tarik revisi ini
            </button>
        );
    }

    if (
        (pin.status === 'done' || pin.status === 'declined') &&
        pin.answeredIn === null
    ) {
        const submit = (event: FormEvent) => {
            event.preventDefault();
            form.submit(reopen({ code, pin: pin.id }), {
                preserveScroll: true,
                onSuccess: () => form.reset(),
            });
        };

        return (
            <form
                onSubmit={submit}
                className="grid gap-2 rounded-panel bg-paper p-3"
            >
                <label
                    htmlFor={`reopen-${pin.id}`}
                    className="text-small font-semibold"
                >
                    Belum sesuai? Buka lagi dengan catatan
                </label>
                <textarea
                    id={`reopen-${pin.id}`}
                    value={form.data.body}
                    onChange={(event) =>
                        form.setData('body', event.target.value)
                    }
                    maxLength={1000}
                    rows={2}
                    className={cn(reefInput, 'h-auto bg-white py-3')}
                />
                <button
                    type="submit"
                    disabled={form.processing || form.data.body.trim() === ''}
                    className={cn(
                        reefButton({ variant: 'outline', size: 'sm' }),
                        'w-fit',
                    )}
                >
                    {form.processing && <Spinner />}
                    Buka lagi
                </button>
            </form>
        );
    }

    return null;
}
