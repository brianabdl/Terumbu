import { m, useReducedMotion, useScroll, useTransform } from 'motion/react';
import type { MotionValue } from 'motion/react';
import { useRef } from 'react';
import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

/**
 * Maps scroll progress to a style value. With reduced motion every value is
 * pinned to its resting (last) state, so nothing moves while scrolling.
 */
function useScrollValue<T extends number | string>(
    progress: MotionValue<number>,
    input: number[],
    output: T[],
): MotionValue<T> {
    const prefersReducedMotion = useReducedMotion();
    const resting = output[output.length - 1];

    return useTransform(
        progress,
        input,
        prefersReducedMotion ? output.map(() => resting) : output,
    );
}

/**
 * The dark hero band. As the visitor scrolls past it, its content sinks and
 * fades a little and the band's bottom corners round off, so the page below
 * appears to slide over it.
 */
export function HeroBand({
    background,
    children,
}: {
    background: ReactNode;
    children: ReactNode;
}) {
    const ref = useRef<HTMLDivElement>(null);
    const { scrollYProgress } = useScroll({
        target: ref,
        offset: ['start start', 'end start'],
    });
    const corner = useScrollValue(scrollYProgress, [0, 0.6], [0, 48]);
    const sink = useScrollValue(scrollYProgress, [0, 1], [0, 140]);
    const fade = useScrollValue(scrollYProgress, [0, 0.8], [1, 0.25]);
    const shrink = useScrollValue(scrollYProgress, [0, 1], [1, 0.95]);

    return (
        <m.div
            ref={ref}
            style={{
                borderBottomLeftRadius: corner,
                borderBottomRightRadius: corner,
            }}
            className="relative overflow-hidden bg-ink bg-drafting-grid text-white"
        >
            {background}
            <m.div
                style={{ y: sink, opacity: fade, scale: shrink }}
                className="origin-top"
            >
                {children}
            </m.div>
        </m.div>
    );
}

/** Slides content in from the left as it scrolls up into view. */
export function ScrollSlide({
    children,
    className,
}: {
    children: ReactNode;
    className?: string;
}) {
    const ref = useRef<HTMLDivElement>(null);
    const { scrollYProgress } = useScroll({
        target: ref,
        offset: ['start end', 'center 0.65'],
    });
    const x = useScrollValue(scrollYProgress, [0, 1], [-56, 0]);
    const opacity = useScrollValue(scrollYProgress, [0, 1], [0.15, 1]);

    return (
        <m.div ref={ref} style={{ x, opacity }} className={className}>
            {children}
        </m.div>
    );
}

/**
 * Steps joined by one rule that is drawn as the visitor scrolls through the
 * section. Each step lights up when the line reaches it.
 */
export function ScrollSteps({
    steps,
}: {
    steps: { title: string; text: string }[];
}) {
    const ref = useRef<HTMLOListElement>(null);
    const { scrollYProgress } = useScroll({
        target: ref,
        offset: ['start 0.85', 'end 0.55'],
    });

    return (
        <ol ref={ref} className="mt-14 grid gap-10 md:grid-cols-3 md:gap-8">
            {steps.map((step, index) => (
                <ScrollStep
                    key={step.title}
                    progress={scrollYProgress}
                    index={index}
                    count={steps.length}
                    title={step.title}
                    text={step.text}
                />
            ))}
        </ol>
    );
}

function ScrollStep({
    progress,
    index,
    count,
    title,
    text,
}: {
    progress: MotionValue<number>;
    index: number;
    count: number;
    title: string;
    text: string;
}) {
    const start = index / count;
    const end = (index + 1) / count;
    const line = useScrollValue(progress, [start, end], [0, 1]);
    const presence = useScrollValue(
        progress,
        [start, start + (end - start) * 0.6],
        [0.3, 1],
    );
    const lift = useScrollValue(progress, [start, end], [16, 0]);

    return (
        <li>
            <span aria-hidden="true" className="block h-0.5 bg-line-strong">
                <m.span
                    style={{ scaleX: line }}
                    className="block h-full origin-left bg-ink"
                />
            </span>
            <m.div style={{ opacity: presence, y: lift }}>
                <p className="mt-6 text-small font-semibold text-ink-muted tabular-nums">
                    Langkah {index + 1}
                </p>
                <h3 className="mt-2 text-heading font-bold">{title}</h3>
                <p className="mt-3 text-ink-muted">{text}</p>
            </m.div>
        </li>
    );
}

/**
 * Tips a panel up from a slight backward lean and grows it to full size as
 * it scrolls in, like a drawing being laid flat on the desk.
 */
export function ScrollLayFlat({
    children,
    className,
    lean = 14,
}: {
    children: ReactNode;
    className?: string;
    lean?: number;
}) {
    const ref = useRef<HTMLDivElement>(null);
    const { scrollYProgress } = useScroll({
        target: ref,
        offset: ['start end', 'start 0.35'],
    });
    const rotateX = useScrollValue(scrollYProgress, [0, 1], [lean, 0]);
    const scale = useScrollValue(scrollYProgress, [0, 1], [0.9, 1]);
    const opacity = useScrollValue(scrollYProgress, [0, 0.5], [0.3, 1]);

    return (
        <div ref={ref} className={cn('[perspective:1400px]', className)}>
            <m.div
                style={{ rotateX, scale, opacity }}
                className="origin-bottom"
            >
                {children}
            </m.div>
        </div>
    );
}

/** Moves content vertically at a different speed from the page. */
export function ScrollParallax({
    children,
    distance,
    className,
}: {
    children: ReactNode;
    /** Pixels travelled across the whole pass; positive starts lower. */
    distance: number;
    className?: string;
}) {
    const ref = useRef<HTMLDivElement>(null);
    const { scrollYProgress } = useScroll({
        target: ref,
        offset: ['start end', 'end start'],
    });
    const y = useScrollValue(
        scrollYProgress,
        [0, 1],
        [distance / 2, -distance / 2],
    );

    return (
        <m.div ref={ref} style={{ y }} className={className}>
            {children}
        </m.div>
    );
}

/**
 * The closing navy band: its drafting grid slides while the visitor scrolls,
 * and the content scales up to full size as the band arrives.
 */
export function ScrollGridBand({
    children,
    labelledBy,
}: {
    children: ReactNode;
    labelledBy: string;
}) {
    const ref = useRef<HTMLElement>(null);
    const { scrollYProgress } = useScroll({
        target: ref,
        offset: ['start end', 'end end'],
    });
    const gridShift = useScrollValue(
        scrollYProgress,
        [0, 1],
        ['0px -120px', '0px 0px'],
    );
    const scale = useScrollValue(scrollYProgress, [0, 1], [0.94, 1]);

    return (
        <m.section
            ref={ref}
            aria-labelledby={labelledBy}
            style={{ backgroundPosition: gridShift }}
            className="overflow-hidden bg-ink bg-drafting-grid text-white"
        >
            <m.div style={{ scale }}>{children}</m.div>
        </m.section>
    );
}
