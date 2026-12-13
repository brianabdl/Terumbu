import { useEffect, useRef } from 'react';

/** Snow shows from 1 December to 6 January, then switches itself off. */
function isHolidaySeason(today: Date): boolean {
    const month = today.getMonth();

    return month === 11 || (month === 0 && today.getDate() <= 6);
}

function shouldShowSnow(): boolean {
    if (typeof window === 'undefined') {
        return false;
    }

    const prefersReducedMotion = window.matchMedia(
        '(prefers-reduced-motion: reduce)',
    ).matches;

    return isHolidaySeason(new Date()) && !prefersReducedMotion;
}

type CrystalShape = {
    /** Where along each arm the side branches sit, from 0 (centre) to 1 (tip). */
    branchesAt: number[];
    /** Branch length as a share of the arm. */
    branchLength: number;
    /** Branch angle away from the arm, in degrees. */
    branchAngle: number;
};

const crystalShapes: CrystalShape[] = [
    { branchesAt: [0.45, 0.7], branchLength: 0.28, branchAngle: 45 },
    { branchesAt: [0.35, 0.6, 0.82], branchLength: 0.2, branchAngle: 60 },
    { branchesAt: [0.55], branchLength: 0.38, branchAngle: 40 },
];

/**
 * Draws a six-armed ice crystal on a small canvas, so the flakes need no
 * image files.
 */
function drawCrystal({
    branchesAt,
    branchLength,
    branchAngle,
}: CrystalShape): HTMLCanvasElement {
    const size = 64;
    const canvas = document.createElement('canvas');
    canvas.width = size;
    canvas.height = size;
    const context = canvas.getContext('2d');

    if (!context) {
        return canvas;
    }

    const arm = size / 2 - 3;
    const spread = (branchAngle * Math.PI) / 180;
    context.translate(size / 2, size / 2);
    context.strokeStyle = '#ffffff';
    context.lineCap = 'round';
    context.lineWidth = 3;

    for (let index = 0; index < 6; index++) {
        context.beginPath();
        context.moveTo(0, 0);
        context.lineTo(0, -arm);

        for (const position of branchesAt) {
            const y = -arm * position;
            const length = arm * branchLength * (1.15 - position * 0.4);
            context.moveTo(0, y);
            context.lineTo(
                -Math.sin(spread) * length,
                y - Math.cos(spread) * length,
            );
            context.moveTo(0, y);
            context.lineTo(
                Math.sin(spread) * length,
                y - Math.cos(spread) * length,
            );
        }

        context.stroke();
        context.rotate(Math.PI / 3);
    }

    return canvas;
}

type Flake = {
    x: number;
    y: number;
    size: number;
    fallSpeed: number;
    drift: number;
    rotation: number;
    spin: number;
    opacity: number;
    crystal: HTMLCanvasElement;
};

const flakeCount = 55;

function randomBetween(min: number, max: number): number {
    return min + Math.random() * (max - min);
}

/**
 * Flakes start spread over the whole area, so the hero opens mid-snowfall
 * instead of waiting for the first flakes to fall in from the top.
 */
function createFlake(
    width: number,
    height: number,
    crystals: HTMLCanvasElement[],
): Flake {
    return {
        x: randomBetween(0, width),
        y: randomBetween(0, height),
        size: randomBetween(14, 32),
        fallSpeed: randomBetween(18, 55),
        drift: randomBetween(-12, 30),
        rotation: randomBetween(0, Math.PI * 2),
        spin: randomBetween(-0.8, 0.8),
        opacity: randomBetween(0.35, 0.85),
        crystal: crystals[Math.floor(Math.random() * crystals.length)],
    };
}

/**
 * Light crystal snowfall behind the hero during the holidays. Place it
 * inside a `relative` container; the content after it stacks on top.
 */
export default function SeasonalSnowfall() {
    const canvasRef = useRef<HTMLCanvasElement>(null);

    useEffect(() => {
        const canvas = canvasRef.current;
        const context = canvas?.getContext('2d');

        if (!canvas || !context || !shouldShowSnow()) {
            return;
        }

        const crystals = crystalShapes.map(drawCrystal);
        let width = 0;
        let height = 0;
        let flakes: Flake[] = [];

        const resize = () => {
            const ratio = window.devicePixelRatio || 1;
            width = canvas.offsetWidth;
            height = canvas.offsetHeight;
            canvas.width = width * ratio;
            canvas.height = height * ratio;
            context.setTransform(ratio, 0, 0, ratio, 0, 0);

            if (flakes.length === 0) {
                flakes = Array.from({ length: flakeCount }, () =>
                    createFlake(width, height, crystals),
                );
            }
        };

        const observer = new ResizeObserver(resize);
        observer.observe(canvas);
        resize();

        let frame = 0;
        let lastTime = performance.now();

        const draw = (time: number) => {
            const seconds = Math.min((time - lastTime) / 1000, 0.1);
            lastTime = time;
            context.clearRect(0, 0, width, height);

            for (const flake of flakes) {
                flake.y += flake.fallSpeed * seconds;
                flake.x += flake.drift * seconds;
                flake.rotation += flake.spin * seconds;

                if (flake.y - flake.size > height) {
                    flake.y = -flake.size;
                    flake.x = randomBetween(0, width);
                }

                if (flake.x - flake.size > width) {
                    flake.x = -flake.size;
                } else if (flake.x + flake.size < 0) {
                    flake.x = width + flake.size;
                }

                context.save();
                context.globalAlpha = flake.opacity;
                context.translate(flake.x, flake.y);
                context.rotate(flake.rotation);
                context.drawImage(
                    flake.crystal,
                    -flake.size / 2,
                    -flake.size / 2,
                    flake.size,
                    flake.size,
                );
                context.restore();
            }

            frame = requestAnimationFrame(draw);
        };

        frame = requestAnimationFrame(draw);

        return () => {
            cancelAnimationFrame(frame);
            observer.disconnect();
        };
    }, []);

    return (
        <canvas
            ref={canvasRef}
            aria-hidden="true"
            className="pointer-events-none absolute inset-0 h-full w-full"
        />
    );
}
