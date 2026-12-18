import type { ModelViewerElement } from '@google/model-viewer';
import { Crosshair, Eye, Move3d, X } from 'lucide-react';
import { useMotionValueEvent, useReducedMotion, useScroll } from 'motion/react';
import { useEffect, useRef, useState } from 'react';
import type { MouseEvent, PointerEvent, ReactNode } from 'react';
import ModelViewerControls from '@/components/model-viewer-controls';
import StatusBadge from '@/components/status-badge';
import { reefButton } from '@/lib/reef-button';
import { cn } from '@/lib/utils';

type PinStatus = 'new' | 'in-progress' | 'extra-work';

type DemoPin = {
    id: number;
    /** Hotspot position and surface normal in model space, as "x y z". */
    position: string;
    normal: string;
    /** The camera the visitor was looking through when placing the pin. */
    orbit: string;
    target: string;
    note: string;
    status: PinStatus;
};

type Vector = { x: number; y: number; z: number };

const maxPins = 5;
const roundsAllowed = 3;
const modelSrc = '/models/house-cempaka.glb';
const posterSrc = '/images/landing/house-cempaka.webp';
const initialTheta = -31;
const initialOrbit = `${initialTheta}deg 60deg 72%`;
/** Where the scroll-driven turn starts: the house seen from its left side. */
const scrollTurnStart = -120;

/** A drag shorter than this, in pixels, still counts as a click. */
const clickTolerance = 6;

/**
 * A sample note that matches the part of the house that was clicked. The
 * model is exported Y-up, so model (x, y, z) is Blender (x, -z, y) in metres.
 */
function suggestNote({ x, y, z }: Vector): string {
    const across = x;
    const depth = -z;
    const height = y;

    if (across > 4) {
        return height > 2.6
            ? 'Kanopi carport dibuat lebih lebar.'
            : 'Lantai carport diganti batu alam.';
    }

    if (across < -5 || (across > 7.5 && depth > 3.5)) {
        return 'Pohon diganti yang tidak terlalu rimbun.';
    }

    if (height > 6) {
        return 'Kemiringan atap dibuat lebih landai.';
    }

    if (height > 3.25) {
        if (depth < -2.85 && across > -1.6) {
            return 'Balkon dibuat lebih lebar.';
        }

        if (depth < -2.8 && across <= -1.6) {
            return 'Kisi-kisi kayu diganti warna lebih gelap.';
        }

        return 'Jendela lantai atas diperlebar supaya lebih terang.';
    }

    if (height < 0.3) {
        return depth < -3.2
            ? 'Jalan setapak diganti batu alam.'
            : 'Taman depan ditambah tanaman.';
    }

    if (Math.abs(across) < 0.7 && depth < -2.3) {
        return 'Pintu depan memakai kayu yang lebih gelap.';
    }

    return 'Jendela lantai bawah dibuat lebih tinggi.';
}

function toVectorString({ x, y, z }: Vector): string {
    return `${x}m ${y}m ${z}m`;
}

function supportsWebGl(): boolean {
    try {
        const canvas = document.createElement('canvas');

        return Boolean(
            canvas.getContext('webgl2') ?? canvas.getContext('webgl'),
        );
    } catch {
        return false;
    }
}

const pinTones: Record<PinStatus, string> = {
    new: 'bg-coral text-ink',
    'in-progress': 'bg-progress text-white',
    'extra-work': 'bg-waiting text-white',
};

/**
 * Landing page demo of the headline feature: rotate the 3D design, click a
 * part to leave a revision pin, then send the request and watch the revision
 * allowance. Each pin remembers the view it was placed from. Runs entirely in
 * the browser; nothing is saved.
 */
export default function RevisionPinDemo() {
    const containerRef = useRef<HTMLDivElement>(null);
    const viewerRef = useRef<ModelViewerElement>(null);
    const pointerStart = useRef<{ x: number; y: number } | null>(null);
    const lastPinId = useRef(0);
    const hasInteracted = useRef(false);
    const prefersReducedMotion = useReducedMotion();

    const [isViewerDefined, setIsViewerDefined] = useState(false);
    const [hasNoWebGl, setHasNoWebGl] = useState(false);
    const [isModelLoaded, setIsModelLoaded] = useState(false);
    const [pins, setPins] = useState<DemoPin[]>([]);
    const [roundsUsed, setRoundsUsed] = useState(1);
    const [message, setMessage] = useState('');
    const [isHintVisible, setIsHintVisible] = useState(true);

    /**
     * Until the visitor touches the model, scrolling the demo into view turns
     * the house from its side to the front, showing that it can be rotated.
     */
    const { scrollYProgress } = useScroll({
        target: containerRef,
        offset: ['start end', 'center center'],
    });

    function turnWithScroll(progress: number) {
        const viewer = viewerRef.current;

        if (!viewer || hasInteracted.current || prefersReducedMotion) {
            return;
        }

        const theta =
            scrollTurnStart + (initialTheta - scrollTurnStart) * progress;
        viewer.cameraOrbit = `${theta}deg 60deg 72%`;
    }

    useMotionValueEvent(scrollYProgress, 'change', turnWithScroll);

    const roundsLeft = roundsAllowed - roundsUsed;
    const newPinCount = pins.filter((pin) => pin.status === 'new').length;

    /** Load the 3D viewer only when the demo comes near the screen. */
    useEffect(() => {
        const container = containerRef.current;

        if (!container) {
            return;
        }

        const observer = new IntersectionObserver(
            (entries) => {
                if (entries.some((entry) => entry.isIntersecting)) {
                    observer.disconnect();

                    if (!supportsWebGl()) {
                        setHasNoWebGl(true);

                        return;
                    }

                    void import('@google/model-viewer').then(() =>
                        setIsViewerDefined(true),
                    );
                }
            },
            { rootMargin: '400px' },
        );

        observer.observe(container);

        return () => observer.disconnect();
    }, []);

    useEffect(() => {
        const viewer = viewerRef.current;

        if (!viewer) {
            return;
        }

        const handleLoad = () => {
            setIsModelLoaded(true);
            turnWithScroll(scrollYProgress.get());
        };
        // A wheel or zoom-button move also hands the camera to the visitor,
        // so scrolling the page afterwards does not undo their zoom.
        const handleCamera = (event: Event) => {
            if (
                (event as CustomEvent<{ source: string }>).detail?.source ===
                'user-interaction'
            ) {
                markInteracted();
            }
        };
        viewer.addEventListener('load', handleLoad);
        viewer.addEventListener('camera-change', handleCamera);

        return () => {
            viewer.removeEventListener('load', handleLoad);
            viewer.removeEventListener('camera-change', handleCamera);
        };
    }, [isViewerDefined]);

    function markInteracted() {
        hasInteracted.current = true;
        setIsHintVisible(false);
    }

    function addPinAt(clientX: number, clientY: number) {
        const viewer = viewerRef.current;

        if (!viewer) {
            return;
        }

        if (pins.length >= maxPins) {
            setMessage(
                'Demo ini menampung 5 pin. Hapus satu pin untuk menaruh yang baru.',
            );

            return;
        }

        const hit = viewer.positionAndNormalFromPoint(clientX, clientY);

        if (!hit) {
            setMessage('Klik tepat pada bagian rumah untuk menaruh pin.');

            return;
        }

        lastPinId.current += 1;
        const pin: DemoPin = {
            id: lastPinId.current,
            position: toVectorString(hit.position),
            normal: toVectorString(hit.normal),
            orbit: viewer.getCameraOrbit().toString(),
            target: viewer.getCameraTarget().toString(),
            note: suggestNote(hit.position),
            status: 'new',
        };

        setPins([...pins, pin]);
        setMessage(`Pin ${pins.length + 1} ditambahkan.`);
    }

    function handlePointerDown(event: PointerEvent<ModelViewerElement>) {
        pointerStart.current = { x: event.clientX, y: event.clientY };
        markInteracted();
    }

    function handleViewerClick(event: MouseEvent<ModelViewerElement>) {
        const start = pointerStart.current;
        const isDrag =
            start !== null &&
            Math.hypot(event.clientX - start.x, event.clientY - start.y) >
                clickTolerance;

        if (!isDrag) {
            addPinAt(event.clientX, event.clientY);
        }
    }

    function addPinAtCentre() {
        const bounds = viewerRef.current?.getBoundingClientRect();

        if (bounds) {
            addPinAt(
                bounds.left + bounds.width / 2,
                bounds.top + bounds.height / 2,
            );
        }
    }

    function showPinView(pin: DemoPin, number: number) {
        const viewer = viewerRef.current;

        if (!viewer) {
            return;
        }

        viewer.cameraOrbit = pin.orbit;
        viewer.cameraTarget = pin.target;
        setMessage(`Tampilan dikembalikan ke sudut pandang pin ${number}.`);
    }

    function updateNote(id: number, note: string) {
        setPins(pins.map((pin) => (pin.id === id ? { ...pin, note } : pin)));
    }

    function removePin(id: number) {
        setPins(pins.filter((pin) => pin.id !== id));
        setMessage('Pin dihapus.');
    }

    function sendRequest() {
        const nextStatus: PinStatus =
            roundsLeft > 0 ? 'in-progress' : 'extra-work';

        setPins(
            pins.map((pin) =>
                pin.status === 'new' ? { ...pin, status: nextStatus } : pin,
            ),
        );

        if (roundsLeft > 0) {
            setRoundsUsed(roundsUsed + 1);
            setMessage(
                'Permintaan revisi dikirim. Studio membalas di setiap pin, dan satu putaran revisi terpakai.',
            );
        } else {
            setMessage(
                'Putaran revisi sudah habis, jadi permintaan ini dicatat sebagai pekerjaan tambahan yang bisa dijadikan termin baru.',
            );
        }
    }

    function resetDemo() {
        setPins([]);
        setRoundsUsed(1);

        if (viewerRef.current) {
            viewerRef.current.cameraOrbit = initialOrbit;
            viewerRef.current.cameraTarget = 'auto auto auto';
        }

        setMessage('Demo diulang dari awal.');
    }

    return (
        <div
            ref={containerRef}
            className="grid overflow-hidden rounded-sheet border border-line bg-white lg:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)]"
        >
            <div className="flex flex-col bg-paper">
                <div className="relative aspect-[4/3] w-full sm:aspect-[3/2]">
                    {isViewerDefined ? (
                        <model-viewer
                            ref={viewerRef}
                            src={modelSrc}
                            poster={posterSrc}
                            alt="Model 3D rumah tinggal Cempaka. Seret untuk memutar, klik bagian rumah untuk menaruh pin revisi."
                            camera-controls
                            disable-pan
                            camera-orbit={initialOrbit}
                            min-camera-orbit="auto 25deg 45%"
                            max-camera-orbit="auto 82deg 110%"
                            field-of-view="30deg"
                            interaction-prompt="none"
                            shadow-intensity="1"
                            shadow-softness="1"
                            exposure="1"
                            tone-mapping="none"
                            interpolation-decay="120"
                            onPointerDown={handlePointerDown}
                            onClick={handleViewerClick}
                            className="absolute inset-0 h-full w-full cursor-grab bg-paper focus-visible:outline-3 focus-visible:-outline-offset-4 focus-visible:outline-focus active:cursor-grabbing"
                        >
                            {pins.map((pin, index) => (
                                <span
                                    key={pin.id}
                                    slot={`hotspot-pin-${pin.id}`}
                                    data-position={pin.position}
                                    data-normal={pin.normal}
                                    data-visibility-attribute="visible"
                                    aria-hidden="true"
                                    className={cn(
                                        'pointer-events-none flex size-8 items-center justify-center rounded-full text-small font-bold ring-2 ring-white transition-opacity duration-150 ease-reef not-data-visible:opacity-35',
                                        pinTones[pin.status],
                                    )}
                                >
                                    {index + 1}
                                </span>
                            ))}
                        </model-viewer>
                    ) : (
                        <img
                            src={posterSrc}
                            alt={
                                hasNoWebGl
                                    ? 'Gambar rumah tinggal Cempaka, contoh desain yang bisa diberi pin revisi.'
                                    : ''
                            }
                            width={1500}
                            height={1000}
                            loading="lazy"
                            decoding="async"
                            className="absolute inset-0 h-full w-full object-contain"
                        />
                    )}

                    {hasNoWebGl && (
                        <p
                            role="status"
                            className="absolute inset-x-4 bottom-4 rounded-panel bg-white/95 px-4 py-3 text-small"
                        >
                            Perangkat ini tidak bisa membuka model 3D. Di
                            Terumbu, klien tetap bisa menulis revisi sebagai
                            catatan umum.
                        </p>
                    )}

                    {isModelLoaded && (
                        <p
                            aria-hidden="true"
                            className={cn(
                                'pointer-events-none absolute top-4 left-4 flex items-center gap-2 rounded-full bg-ink px-3 py-1.5 text-small font-semibold text-white transition-opacity duration-300 ease-reef',
                                !isHintVisible && 'opacity-0',
                            )}
                        >
                            <Move3d aria-hidden="true" className="size-4" />
                            Seret untuk memutar
                        </p>
                    )}

                    {!isModelLoaded && (
                        <p className="pointer-events-none absolute bottom-4 left-4 rounded-full bg-white px-3 py-1.5 text-small font-semibold text-ink-muted">
                            Memuat model 3D
                        </p>
                    )}
                </div>

                <div className="flex flex-wrap items-center justify-between gap-x-6 gap-y-3 border-t border-line px-5 py-4 text-small">
                    <p className="flex items-center gap-2 text-ink-muted">
                        <Move3d
                            aria-hidden="true"
                            className="size-4 shrink-0"
                        />
                        Seret untuk memutar, klik bagian rumah untuk menaruh pin
                    </p>
                    <div className="flex flex-wrap gap-2">
                        <ModelViewerControls
                            viewerRef={viewerRef}
                            disabled={!isModelLoaded}
                            onRotate={markInteracted}
                        />
                        <button
                            type="button"
                            onClick={addPinAtCentre}
                            disabled={!isModelLoaded}
                            className={reefButton({
                                variant: 'outline',
                                size: 'sm',
                            })}
                        >
                            <Crosshair aria-hidden="true" />
                            Pin di tengah tampilan
                        </button>
                    </div>
                </div>
            </div>

            <div className="flex flex-col border-t border-line lg:border-t-0 lg:border-l">
                <div className="border-b border-line px-5 py-4">
                    <div className="flex items-center justify-between gap-3">
                        <p className="font-semibold">Pin revisi</p>
                        <p className="text-small text-ink-muted tabular-nums">
                            Sisa {roundsLeft} dari {roundsAllowed} putaran
                        </p>
                    </div>
                    <div aria-hidden="true" className="mt-3 flex gap-1.5">
                        {Array.from({ length: roundsAllowed }, (_, index) => (
                            <span
                                key={index}
                                className={cn(
                                    'h-1.5 flex-1 rounded-full',
                                    index < roundsUsed ? 'bg-ink' : 'bg-line',
                                )}
                            />
                        ))}
                    </div>
                </div>

                {pins.length === 0 ? (
                    <div className="flex flex-1 flex-col items-center justify-center px-6 py-12 text-center">
                        <span
                            aria-hidden="true"
                            className="relative mb-5 flex size-16 items-center justify-center"
                        >
                            <span className="absolute inset-0 rounded-full border border-dashed border-line-strong" />
                            <span className="flex size-9 items-center justify-center rounded-full bg-coral text-body font-bold text-ink ring-2 ring-white">
                                1
                            </span>
                        </span>
                        <p className="font-semibold">Belum ada pin</p>
                        <p className="mt-1 max-w-[32ch] text-small text-ink-muted">
                            Putar modelnya, lalu klik atap, jendela, atau pintu
                            untuk menaruh pin revisi pertama.
                        </p>
                    </div>
                ) : (
                    <ol className="flex-1 divide-y divide-line">
                        {pins.map((pin, index) => (
                            <li key={pin.id} className="px-5 py-3">
                                <div className="flex items-center gap-2">
                                    <span
                                        aria-hidden="true"
                                        className={cn(
                                            'mr-1 flex size-7 shrink-0 items-center justify-center rounded-full text-small font-bold',
                                            pinTones[pin.status],
                                        )}
                                    >
                                        {index + 1}
                                    </span>
                                    <label
                                        htmlFor={`pin-note-${pin.id}`}
                                        className="min-w-0 flex-1 text-small font-semibold"
                                    >
                                        Catatan pin {index + 1}
                                    </label>
                                    <PinBadge status={pin.status} />
                                    <IconButton
                                        label={`Lihat dari sudut pandang pin ${index + 1}`}
                                        onClick={() =>
                                            showPinView(pin, index + 1)
                                        }
                                    >
                                        <Eye aria-hidden="true" />
                                    </IconButton>
                                    <IconButton
                                        label={`Hapus pin ${index + 1}`}
                                        onClick={() => removePin(pin.id)}
                                    >
                                        <X aria-hidden="true" />
                                    </IconButton>
                                </div>
                                <input
                                    id={`pin-note-${pin.id}`}
                                    value={pin.note}
                                    onChange={(event) =>
                                        updateNote(pin.id, event.target.value)
                                    }
                                    readOnly={pin.status !== 'new'}
                                    className="mt-2 h-11 w-full rounded-control border border-line-strong bg-white px-3 text-body text-ink transition-colors duration-150 ease-reef outline-none read-only:border-line read-only:bg-paper focus-visible:border-focus focus-visible:ring-3 focus-visible:ring-focus/20"
                                />
                            </li>
                        ))}
                    </ol>
                )}

                <div className="border-t border-line px-5 py-4">
                    <div className="flex flex-wrap gap-3">
                        <button
                            type="button"
                            onClick={sendRequest}
                            disabled={newPinCount === 0}
                            className={reefButton()}
                        >
                            {roundsLeft > 0
                                ? 'Kirim permintaan revisi'
                                : 'Kirim sebagai pekerjaan tambahan'}
                        </button>
                        <button
                            type="button"
                            onClick={resetDemo}
                            className={reefButton({ variant: 'outline' })}
                        >
                            Ulangi
                        </button>
                    </div>
                    <p
                        aria-live="polite"
                        className="mt-3 min-h-[1.5em] text-small text-ink-muted"
                    >
                        {message}
                    </p>
                </div>
            </div>
        </div>
    );
}

function IconButton({
    label,
    onClick,
    children,
}: {
    label: string;
    onClick: () => void;
    children: ReactNode;
}) {
    return (
        <button
            type="button"
            onClick={onClick}
            aria-label={label}
            title={label}
            className="flex size-11 shrink-0 items-center justify-center rounded-control text-ink-muted transition-colors duration-150 ease-reef hover:bg-paper hover:text-ink focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-focus [&_svg]:size-4.5"
        >
            {children}
        </button>
    );
}

function PinBadge({ status }: { status: PinStatus }) {
    if (status === 'new') {
        return <StatusBadge status="revision-requested" label="Baru" />;
    }

    if (status === 'in-progress') {
        return <StatusBadge status="in-progress" />;
    }

    return (
        <StatusBadge status="awaiting-approval" label="Pekerjaan tambahan" />
    );
}
