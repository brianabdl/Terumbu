import type { ModelViewerElement } from '@google/model-viewer';
import { Minus, Plus } from 'lucide-react';
import { useEffect, useImperativeHandle, useRef, useState } from 'react';
import type { PointerEvent, Ref } from 'react';
import ModelViewerControls from '@/components/model-viewer-controls';
import { reefButton } from '@/lib/reef-button';
import { cn } from '@/lib/utils';
import type {
    CameraView,
    DesignPoint,
    DesignVersionView,
    SavedView,
    ViewerMarker,
} from '@/types';

export type DesignViewerHandle = {
    /** Move to a saved view: a pin's camera or a preset (DRV-008, DRV-016). */
    showView: (view: CameraView) => void;
    /** Where the viewer looks now, to store with a pin (DRV-012). */
    currentView: () => CameraView | null;
};

export type PickedPoint = { point: DesignPoint; view: CameraView };

type DesignViewerProps = {
    version: DesignVersionView;
    markers?: ViewerMarker[];
    /** In pin mode a tap places a point instead of selecting nothing. */
    pickMode?: boolean;
    onPick?: (picked: PickedPoint) => void;
    onMarkerSelect?: (id: number) => void;
    onMessage?: (message: string) => void;
    /** Called when the person moves the camera, to keep a second viewer in step (DRV-029). */
    onCameraChange?: (view: CameraView) => void;
    ref?: Ref<DesignViewerHandle>;
};

/** A drag shorter than this, in pixels, still counts as a tap. */
const TAP_TOLERANCE = 6;

const FALLBACK =
    'Model 3D tidak bisa dibuka di perangkat ini. Revisi tetap bisa ditulis sebagai catatan umum.';

function prefersReducedMotion(): boolean {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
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

/**
 * Shows one design version (F04): a 3D model through `<model-viewer>`,
 * loaded only when this component mounts (NFR-PERF-007), or a set of
 * images with zoom, pan and a thumbnail strip (DRV-010). Both kinds share
 * the same marker, point and camera shapes so pins work the same way.
 */
export default function DesignViewer(props: DesignViewerProps) {
    return props.version.kind === 'model' ? (
        <ModelStage {...props} />
    ) : (
        <ImageStage {...props} />
    );
}

/**
 * Front, side and top, derived from the model's bounds by model-viewer's
 * automatic framing, then the studio's own named views (DRV-006).
 */
const PRESETS: SavedView[] = [
    {
        name: 'Depan',
        orbit: '0deg 75deg auto',
        target: 'auto auto auto',
        fov: 'auto',
    },
    {
        name: 'Samping',
        orbit: '90deg 75deg auto',
        target: 'auto auto auto',
        fov: 'auto',
    },
    {
        name: 'Atas',
        orbit: '0deg 0deg auto',
        target: 'auto auto auto',
        fov: 'auto',
    },
];

function ModelStage({
    version,
    markers = [],
    pickMode = false,
    onPick,
    onMarkerSelect,
    onMessage,
    onCameraChange,
    ref,
}: DesignViewerProps) {
    const viewerRef = useRef<ModelViewerElement>(null);
    const pointerStart = useRef<{ x: number; y: number } | null>(null);
    const [defined, setDefined] = useState(false);
    const [failed, setFailed] = useState(false);

    useEffect(() => {
        if (!supportsWebGl()) {
            setFailed(true);

            return;
        }

        void import('@google/model-viewer')
            .then(() => setDefined(true))
            .catch(() => setFailed(true));
    }, []);

    useEffect(() => {
        const viewer = viewerRef.current;

        if (!viewer) {
            return;
        }

        const handleError = () => setFailed(true);
        // Only moves made by the person are passed on, so two viewers kept
        // in step never echo each other.
        const handleCamera = (event: Event) => {
            if (
                (event as CustomEvent<{ source: string }>).detail?.source !==
                    'user-interaction' ||
                !onCameraChange
            ) {
                return;
            }

            onCameraChange({
                type: 'model',
                orbit: viewer.getCameraOrbit().toString(),
                target: viewer.getCameraTarget().toString(),
                fov: `${viewer.getFieldOfView()}deg`,
            });
        };
        viewer.addEventListener('error', handleError);
        viewer.addEventListener('camera-change', handleCamera);

        return () => {
            viewer.removeEventListener('error', handleError);
            viewer.removeEventListener('camera-change', handleCamera);
        };
    }, [defined, onCameraChange]);

    const showView = (view: CameraView) => {
        const viewer = viewerRef.current;

        if (!viewer || view.type !== 'model') {
            return;
        }

        viewer.cameraOrbit = view.orbit;
        viewer.cameraTarget = view.target;
        viewer.fieldOfView = view.fov;

        if (prefersReducedMotion()) {
            viewer.jumpCameraToGoal();
        }
    };

    useImperativeHandle(ref, () => ({
        showView,
        currentView: () => {
            const viewer = viewerRef.current;

            return viewer
                ? {
                      type: 'model',
                      orbit: viewer.getCameraOrbit().toString(),
                      target: viewer.getCameraTarget().toString(),
                      fov: `${viewer.getFieldOfView()}deg`,
                  }
                : null;
        },
    }));

    const handleTap = (clientX: number, clientY: number) => {
        const viewer = viewerRef.current;

        if (!viewer || !pickMode || !onPick) {
            return;
        }

        const hit = viewer.positionAndNormalFromPoint(clientX, clientY);

        if (!hit) {
            onMessage?.('Ketuk bagian model yang ingin diubah.');

            return;
        }

        const vector = ({ x, y, z }: { x: number; y: number; z: number }) =>
            `${x}m ${y}m ${z}m`;

        onPick({
            point: {
                type: 'model',
                position: vector(hit.position),
                normal: vector(hit.normal),
            },
            view: {
                type: 'model',
                orbit: viewer.getCameraOrbit().toString(),
                target: viewer.getCameraTarget().toString(),
                fov: `${viewer.getFieldOfView()}deg`,
            },
        });
    };

    if (failed || !version.modelUrl) {
        return (
            <div className="grid gap-3">
                {version.posterUrl && (
                    <img
                        src={version.posterUrl}
                        alt={`Gambar sampul ${version.label}`}
                        className="aspect-[4/3] w-full rounded-panel bg-paper object-contain"
                    />
                )}
                <p
                    role="status"
                    className="rounded-panel border border-line bg-paper px-4 py-3"
                >
                    {FALLBACK}
                </p>
            </div>
        );
    }

    const views = [...PRESETS, ...version.savedViews];

    return (
        <div className="grid gap-3">
            <div
                className={cn(
                    'relative aspect-[4/3] w-full overflow-hidden rounded-panel bg-paper',
                    pickMode && 'ring-3 ring-coral',
                )}
            >
                {defined ? (
                    <model-viewer
                        ref={viewerRef}
                        src={version.modelUrl}
                        poster={version.posterUrl ?? undefined}
                        alt={`Model 3D ${version.label}. Seret untuk memutar, cubit atau gulir untuk memperbesar.`}
                        camera-controls
                        field-of-view="30deg"
                        interaction-prompt="none"
                        shadow-intensity="1"
                        tone-mapping="neutral"
                        interpolation-decay="120"
                        className="size-full"
                        style={{ cursor: pickMode ? 'crosshair' : 'grab' }}
                        onPointerDown={(event: PointerEvent) => {
                            pointerStart.current = {
                                x: event.clientX,
                                y: event.clientY,
                            };
                        }}
                        onClick={(event) => {
                            const start = pointerStart.current;

                            if (
                                start === null ||
                                Math.hypot(
                                    event.clientX - start.x,
                                    event.clientY - start.y,
                                ) <= TAP_TOLERANCE
                            ) {
                                handleTap(event.clientX, event.clientY);
                            }
                        }}
                    >
                        {markers.map((marker) =>
                            marker.point.type === 'model' ? (
                                <button
                                    key={marker.id}
                                    type="button"
                                    slot={`hotspot-${marker.id}`}
                                    data-position={marker.point.position}
                                    data-normal={marker.point.normal}
                                    aria-label={marker.label}
                                    onClick={(event) => {
                                        event.stopPropagation();
                                        onMarkerSelect?.(marker.id);
                                    }}
                                    className={cn(
                                        'flex size-8 items-center justify-center rounded-full text-small font-bold ring-2 ring-white transition-opacity duration-150 ease-reef not-data-visible:opacity-35 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-focus',
                                        marker.tone,
                                        marker.selected && 'ring-4 ring-ink',
                                    )}
                                >
                                    {marker.number}
                                </button>
                            ) : null,
                        )}
                    </model-viewer>
                ) : (
                    version.posterUrl && (
                        <img
                            src={version.posterUrl}
                            alt=""
                            className="size-full object-contain"
                        />
                    )
                )}
            </div>

            <div className="flex flex-wrap items-center justify-between gap-3">
                <div
                    role="group"
                    aria-label="Sudut pandang"
                    className="flex flex-wrap gap-2"
                >
                    {views.map((view) => (
                        <button
                            key={view.name}
                            type="button"
                            onClick={() => showView({ type: 'model', ...view })}
                            className={reefButton({
                                variant: 'outline',
                                size: 'sm',
                            })}
                        >
                            {view.name}
                        </button>
                    ))}
                </div>
                <ModelViewerControls
                    viewerRef={viewerRef}
                    disabled={!defined}
                    onRotate={(orbit) => {
                        const viewer = viewerRef.current;

                        if (viewer && onCameraChange) {
                            onCameraChange({
                                type: 'model',
                                orbit,
                                target: viewer.getCameraTarget().toString(),
                                fov: `${viewer.getFieldOfView()}deg`,
                            });
                        }
                    }}
                />
            </div>
        </div>
    );
}

const MAX_ZOOM = 4;

function ImageStage({
    version,
    markers = [],
    pickMode = false,
    onPick,
    onMarkerSelect,
    ref,
}: DesignViewerProps) {
    const [index, setIndex] = useState(0);
    const [zoom, setZoom] = useState(1);
    const [pan, setPan] = useState({ x: 0, y: 0 });
    const wrapperRef = useRef<HTMLDivElement>(null);
    const pointers = useRef(new Map<number, { x: number; y: number }>());
    const gesture = useRef<{
        moved: number;
        pinch: number | null;
        zoom: number;
    }>({ moved: 0, pinch: null, zoom: 1 });

    const image = version.images[index] ?? version.images[0];

    const clampZoom = (value: number) => Math.min(MAX_ZOOM, Math.max(1, value));
    const setView = (nextZoom: number, nextPan = pan) => {
        const zoomed = clampZoom(nextZoom);
        const limit = (zoomed - 1) * 50;

        setZoom(zoomed);
        setPan({
            x: Math.max(-limit, Math.min(limit, zoomed === 1 ? 0 : nextPan.x)),
            y: Math.max(-limit, Math.min(limit, zoomed === 1 ? 0 : nextPan.y)),
        });
    };

    const showView = (view: CameraView) => {
        if (view.type !== 'image') {
            return;
        }

        setIndex(Math.min(view.image, version.images.length - 1));
        setZoom(clampZoom(view.zoom));
        setPan({ x: view.x, y: view.y });
    };

    useImperativeHandle(ref, () => ({
        showView,
        currentView: () => ({
            type: 'image',
            image: index,
            zoom,
            x: pan.x,
            y: pan.y,
        }),
    }));

    if (!image) {
        return null;
    }

    const handleDown = (event: PointerEvent<HTMLDivElement>) => {
        event.currentTarget.setPointerCapture(event.pointerId);
        pointers.current.set(event.pointerId, {
            x: event.clientX,
            y: event.clientY,
        });
        gesture.current = { moved: 0, pinch: null, zoom };
    };

    const handleMove = (event: PointerEvent<HTMLDivElement>) => {
        const previous = pointers.current.get(event.pointerId);

        if (!previous) {
            return;
        }

        pointers.current.set(event.pointerId, {
            x: event.clientX,
            y: event.clientY,
        });
        const points = [...pointers.current.values()];

        if (points.length === 2) {
            const distance = Math.hypot(
                points[0].x - points[1].x,
                points[0].y - points[1].y,
            );
            gesture.current.pinch ??= distance;
            gesture.current.moved = TAP_TOLERANCE + 1;
            setView((gesture.current.zoom * distance) / gesture.current.pinch);

            return;
        }

        const dx = event.clientX - previous.x;
        const dy = event.clientY - previous.y;
        gesture.current.moved += Math.hypot(dx, dy);
        const box = wrapperRef.current?.parentElement?.getBoundingClientRect();

        if (zoom > 1 && box) {
            setView(zoom, {
                x: pan.x + (dx / box.width) * 100,
                y: pan.y + (dy / box.height) * 100,
            });
        }
    };

    const handleUp = (event: PointerEvent<HTMLDivElement>) => {
        const wasTap =
            pointers.current.size === 1 &&
            gesture.current.moved <= TAP_TOLERANCE;
        pointers.current.delete(event.pointerId);

        if (!wasTap || !pickMode || !onPick || !wrapperRef.current) {
            return;
        }

        const rect = wrapperRef.current.getBoundingClientRect();
        const x = (event.clientX - rect.left) / rect.width;
        const y = (event.clientY - rect.top) / rect.height;

        if (x < 0 || x > 1 || y < 0 || y > 1) {
            return;
        }

        onPick({
            point: { type: 'image', image: index, x, y },
            view: { type: 'image', image: index, zoom, x: pan.x, y: pan.y },
        });
    };

    const wide = image.width / image.height >= 4 / 3;

    return (
        <div className="grid gap-3">
            <div
                className={cn(
                    'relative flex aspect-[4/3] w-full touch-none items-center justify-center overflow-hidden rounded-panel bg-paper select-none',
                    pickMode
                        ? 'cursor-crosshair ring-3 ring-coral'
                        : zoom > 1 && 'cursor-grab',
                )}
                onPointerDown={handleDown}
                onPointerMove={handleMove}
                onPointerUp={handleUp}
                onPointerCancel={(event) =>
                    pointers.current.delete(event.pointerId)
                }
                onWheel={(event) =>
                    setView(zoom * (event.deltaY < 0 ? 1.15 : 1 / 1.15))
                }
            >
                <div
                    ref={wrapperRef}
                    className="relative"
                    style={{
                        aspectRatio: `${image.width} / ${image.height}`,
                        width: wide ? '100%' : undefined,
                        height: wide ? undefined : '100%',
                        transform: `translate(${pan.x}%, ${pan.y}%) scale(${zoom})`,
                    }}
                >
                    <img
                        src={image.url}
                        alt={`${version.label}, gambar ${index + 1} dari ${version.images.length}`}
                        draggable={false}
                        className="size-full"
                    />
                    {markers.map((marker) =>
                        marker.point.type === 'image' &&
                        marker.point.image === index ? (
                            <button
                                key={marker.id}
                                type="button"
                                aria-label={marker.label}
                                onPointerDown={(event) =>
                                    event.stopPropagation()
                                }
                                onPointerUp={(event) => event.stopPropagation()}
                                onClick={() => onMarkerSelect?.(marker.id)}
                                className={cn(
                                    'absolute flex size-8 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full text-small font-bold ring-2 ring-white focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-focus',
                                    marker.tone,
                                    marker.selected && 'ring-4 ring-ink',
                                )}
                                style={{
                                    left: `${marker.point.x * 100}%`,
                                    top: `${marker.point.y * 100}%`,
                                    scale: `${1 / zoom}`,
                                }}
                            >
                                {marker.number}
                            </button>
                        ) : null,
                    )}
                </div>
            </div>

            <div className="flex flex-wrap items-center justify-between gap-3">
                {version.images.length > 1 ? (
                    <ul aria-label="Gambar" className="flex flex-wrap gap-2">
                        {version.images.map((item, position) => (
                            <li key={item.id}>
                                <button
                                    type="button"
                                    aria-label={`Gambar ${position + 1}`}
                                    aria-pressed={position === index}
                                    onClick={() => {
                                        setIndex(position);
                                        setView(1, { x: 0, y: 0 });
                                    }}
                                    className={cn(
                                        'block overflow-hidden rounded-control border-2 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-focus',
                                        position === index
                                            ? 'border-ink'
                                            : 'border-transparent',
                                    )}
                                >
                                    <img
                                        src={item.thumbnailUrl}
                                        alt=""
                                        className="size-14 bg-paper object-cover"
                                    />
                                </button>
                            </li>
                        ))}
                    </ul>
                ) : (
                    <span />
                )}
                <div className="flex gap-2">
                    <button
                        type="button"
                        aria-label="Perkecil"
                        disabled={zoom <= 1}
                        onClick={() => setView(zoom / 1.5)}
                        className={cn(
                            reefButton({ variant: 'outline', size: 'sm' }),
                            'w-11 px-0',
                        )}
                    >
                        <Minus />
                    </button>
                    <button
                        type="button"
                        aria-label="Perbesar"
                        disabled={zoom >= MAX_ZOOM}
                        onClick={() => setView(zoom * 1.5)}
                        className={cn(
                            reefButton({ variant: 'outline', size: 'sm' }),
                            'w-11 px-0',
                        )}
                    >
                        <Plus />
                    </button>
                </div>
            </div>
        </div>
    );
}
