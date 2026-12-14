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
 * image files. Each arm is stroked twice: a wide outline in `edgeColor`
 * that shows on the white sections, then a white core that shows on the
 * dark hero.
 */
function drawCrystal(
    { branchesAt, branchLength, branchAngle }: CrystalShape,
    edgeColor: string,
): HTMLCanvasElement {
    const size = 64;
    const canvas = document.createElement('canvas');
    canvas.width = size;
    canvas.height = size;
    const context = canvas.getContext('2d');

    if (!context) {
        return canvas;
    }

    const arm = size / 2 - 4;
    const spread = (branchAngle * Math.PI) / 180;
    context.translate(size / 2, size / 2);
    context.lineCap = 'round';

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

        context.strokeStyle = edgeColor;
        context.lineWidth = 6;
        context.stroke();
        context.strokeStyle = '#ffffff';
        context.lineWidth = 3;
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

/** How many flakes fill one screen's worth of page. */
const flakesPerScreen = 55;
/** Upper bound, so a very long page stays cheap to animate. */
const maxFlakes = 600;

function randomBetween(min: number, max: number): number {
    return min + Math.random() * (max - min);
}

/**
 * Flakes start spread over the whole page, so it opens mid-snowfall instead
 * of waiting for the first flakes to fall in from the top.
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
 * Light crystal snowfall over the whole landing page during the holidays.
 * Place it as the first child of the page container. Flakes live in page
 * coordinates: they fall from above the header down to the footer and
 * scroll with the content. Only the viewport-sized canvas is fixed, which
 * keeps it small however long the page is, and it ignores the pointer.
 */
export default function SeasonalSnowfall() {
    const canvasRef = useRef<HTMLCanvasElement>(null);

    useEffect(() => {
        const canvas = canvasRef.current;
        const context = canvas?.getContext('2d');

        if (!canvas || !context || !shouldShowSnow()) {
            return;
        }

        const edgeColor =
            getComputedStyle(document.documentElement)
                .getPropertyValue('--color-ink-muted')
                .trim() || '#56657a';
        const crystals = crystalShapes.map((shape) =>
            drawCrystal(shape, edgeColor),
        );
        const page = canvas.parentElement ?? document.documentElement;
        let width = 0;
        let viewportHeight = 0;
        let pageHeight = 0;
        let flakes: Flake[] = [];

        const resize = () => {
            const ratio = window.devicePixelRatio || 1;
            width = canvas.offsetWidth;
            viewportHeight = canvas.offsetHeight;
            pageHeight = Math.max(page.offsetHeight, viewportHeight);
            canvas.width = width * ratio;
            canvas.height = viewportHeight * ratio;
            context.setTransform(ratio, 0, 0, ratio, 0, 0);

            const count = Math.min(
                Math.round((flakesPerScreen * pageHeight) / viewportHeight),
                maxFlakes,
            );

            while (flakes.length < count) {
                flakes.push(createFlake(width, pageHeight, crystals));
            }

            flakes.length = count;
        };

        const observer = new ResizeObserver(resize);
        observer.observe(canvas);
        observer.observe(page);
        resize();

        let frame = 0;
        let lastTime = performance.now();

        const draw = (time: number) => {
            const seconds = Math.min((time - lastTime) / 1000, 0.1);
            lastTime = time;
            const pageTop = page.getBoundingClientRect().top;
            context.clearRect(0, 0, width, viewportHeight);

            for (const flake of flakes) {
                flake.y += flake.fallSpeed * seconds;
                flake.x += flake.drift * seconds;
                flake.rotation += flake.spin * seconds;

                if (flake.y - flake.size > pageHeight) {
                    flake.y = -flake.size;
                    flake.x = randomBetween(0, width);
                }

                if (flake.x - flake.size > width) {
                    flake.x = -flake.size;
                } else if (flake.x + flake.size < 0) {
                    flake.x = width + flake.size;
                }

                const screenY = flake.y + pageTop;

                if (
                    screenY + flake.size < 0 ||
                    screenY - flake.size > viewportHeight
                ) {
                    continue;
                }

                context.save();
                context.globalAlpha = flake.opacity;
                context.translate(flake.x, screenY);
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
            className="pointer-events-none fixed inset-0 z-10 h-full w-full"
        />
    );
}
