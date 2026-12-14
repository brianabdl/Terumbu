import type { ModelViewerElement } from '@google/model-viewer';
import { Minus, Plus, RotateCcw, RotateCw } from 'lucide-react';
import type { ReactNode, RefObject } from 'react';
import { reefButton } from '@/lib/reef-button';
import { cn } from '@/lib/utils';

type ModelViewerControlsProps = {
    viewerRef: RefObject<ModelViewerElement | null>;
    disabled?: boolean;
    /** Called with the new camera orbit after a rotate button is pressed. */
    onRotate?: (orbit: string) => void;
};

/** How far one press of a rotate button turns the model. */
const ROTATE_STEP = Math.PI / 6;

/** How many of model-viewer's keyboard zoom steps one press of a zoom button makes. */
const ZOOM_STEPS = 6;

/**
 * Buttons to rotate and zoom a `<model-viewer>`, for people who cannot or do
 * not want to drag, pinch or scroll. Zoom goes through model-viewer's own
 * `zoom()`, so it keeps the viewer's limits and counts as a user move.
 */
export default function ModelViewerControls({
    viewerRef,
    disabled = false,
    onRotate,
}: ModelViewerControlsProps) {
    const rotate = (direction: 1 | -1) => {
        const viewer = viewerRef.current;

        if (!viewer) {
            return;
        }

        const { theta, phi, radius } = viewer.getCameraOrbit();
        const orbit = `${theta + direction * ROTATE_STEP}rad ${phi}rad ${radius}m`;

        viewer.cameraOrbit = orbit;
        onRotate?.(orbit);
    };

    const zoom = (steps: number) => viewerRef.current?.zoom(steps);

    return (
        <div role="group" aria-label="Kontrol model 3D" className="flex gap-2">
            <ControlButton
                label="Putar ke kiri"
                disabled={disabled}
                onClick={() => rotate(-1)}
            >
                <RotateCcw />
            </ControlButton>
            <ControlButton
                label="Putar ke kanan"
                disabled={disabled}
                onClick={() => rotate(1)}
            >
                <RotateCw />
            </ControlButton>
            <ControlButton
                label="Perkecil"
                disabled={disabled}
                onClick={() => zoom(-ZOOM_STEPS)}
            >
                <Minus />
            </ControlButton>
            <ControlButton
                label="Perbesar"
                disabled={disabled}
                onClick={() => zoom(ZOOM_STEPS)}
            >
                <Plus />
            </ControlButton>
        </div>
    );
}

function ControlButton({
    label,
    disabled,
    onClick,
    children,
}: {
    label: string;
    disabled: boolean;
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
