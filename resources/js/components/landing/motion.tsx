import {
    LazyMotion,
    m,
    MotionConfig,
    useInView,
    useMotionValue,
    useReducedMotion,
    useTransform,
} from 'motion/react';
import type { Variants } from 'motion/react';
import { useEffect, useRef } from 'react';
import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

/** The product's response curve (DESIGN.md section 9). */
export const reefEase = [0.2, 0.8, 0.2, 1] as const;

const loadFeatures = () =>
    import('@/components/landing/motion-features').then(
        (module) => module.default,
    );

/** Sections animate once, when a third of them is on screen. */
const inView = { once: true, amount: 0.3 } as const;

/**
 * Loads only the DOM animation features and follows the visitor's
 * reduced-motion setting for every animation inside it.
 */
export function LandingMotion({ children }: { children: ReactNode }) {
    return (
        <LazyMotion features={loadFeatures} strict>
            <MotionConfig reducedMotion="user" transition={{ ease: reefEase }}>
                {children}
            </MotionConfig>
        </LazyMotion>
    );
}

const riseVariants: Variants = {
    hidden: { opacity: 0, y: 24 },
    shown: { opacity: 1, y: 0, transition: { duration: 0.7, ease: reefEase } },
};

/** Fades and lifts its content in when it scrolls into view. */
export function Reveal({
    children,
    className,
    delay = 0,
}: {
    children: ReactNode;
    className?: string;
    delay?: number;
}) {
    return (
        <m.div
            className={className}
            variants={riseVariants}
            initial="hidden"
            whileInView="shown"
            viewport={inView}
            transition={{ delay }}
        >
            {children}
        </m.div>
    );
}

/** A list whose items arrive one after another. Pair with StaggerItem. */
export function StaggerList({
    as = 'ul',
    children,
    className,
    gap = 0.12,
}: {
    as?: 'ul' | 'ol' | 'dl' | 'div';
    children: ReactNode;
    className?: string;
    gap?: number;
}) {
    const Component = m[as];

    return (
        <Component
            className={className}
            initial="hidden"
            whileInView="shown"
            viewport={inView}
            variants={{ shown: { transition: { staggerChildren: gap } } }}
        >
            {children}
        </Component>
    );
}

export function StaggerItem({
    as = 'li',
    children,
    className,
}: {
    as?: 'li' | 'div';
    children: ReactNode;
    className?: string;
}) {
    const Component = m[as];

    return (
        <Component className={className} variants={riseVariants}>
            {children}
        </Component>
    );
}

/**
 * A rule drawn from left to right, like a line on a drawing sheet. Use inside
 * a StaggerItem or Reveal so it plays with its content.
 */
export function DrawnRule({ className }: { className?: string }) {
    return (
        <m.span
            aria-hidden="true"
            className={cn('block origin-left', className)}
            variants={{
                hidden: { scaleX: 0 },
                shown: {
                    scaleX: 1,
                    transition: { duration: 0.9, ease: reefEase },
                },
            }}
        />
    );
}

/**
 * A heading whose words rise out of a mask one after another. Screen readers
 * get the plain sentence.
 */
export function WordReveal({
    text,
    playOnLoad = false,
    delay = 0,
}: {
    text: string;
    playOnLoad?: boolean;
    delay?: number;
}) {
    const words = text.split(' ');
    const trigger = playOnLoad
        ? { animate: 'shown' }
        : { whileInView: 'shown', viewport: inView };

    return (
        <>
            <span className="sr-only">{text}</span>
            <m.span
                aria-hidden="true"
                initial="hidden"
                {...trigger}
                variants={{
                    shown: {
                        transition: {
                            staggerChildren: 0.05,
                            delayChildren: delay,
                        },
                    },
                }}
            >
                {words.map((word, index) => (
                    <span
                        key={`${word}-${index}`}
                        className="inline-block overflow-hidden pb-[0.08em] align-bottom"
                    >
                        <m.span
                            className="inline-block"
                            variants={{
                                hidden: { y: '110%' },
                                shown: {
                                    y: '0%',
                                    transition: {
                                        duration: 0.8,
                                        ease: reefEase,
                                    },
                                },
                            }}
                        >
                            {word}
                        </m.span>
                        {index < words.length - 1 && ' '}
                    </span>
                ))}
            </m.span>
        </>
    );
}

/**
 * Counts up to a figure written the Indonesian way ("56,5%", "12 dari 14",
 * "1,8") when it scrolls into view. Only the first number moves; the rest
 * of the text stays as written.
 */
export function CountUp({ value }: { value: string }) {
    const ref = useRef<HTMLSpanElement>(null);
    const isVisible = useInView(ref, inView);
    const prefersReducedMotion = useReducedMotion();
    const progress = useMotionValue(prefersReducedMotion ? 1 : 0);

    const digits = /\d+(?:,\d+)?/.exec(value)?.[0];
    const decimals = digits?.split(',')[1]?.length ?? 0;
    const target = digits ? Number(digits.replace(',', '.')) : 0;

    const shown = useTransform(progress, (current) =>
        digits
            ? value.replace(
                  digits,
                  (target * current).toLocaleString('id-ID', {
                      minimumFractionDigits: decimals,
                      maximumFractionDigits: decimals,
                  }),
              )
            : value,
    );

    useEffect(() => {
        if (!isVisible) {
            return;
        }

        if (prefersReducedMotion) {
            progress.set(1);

            return;
        }

        const duration = 1400;
        const startedAt = performance.now();
        let frame = requestAnimationFrame(function step(now) {
            const elapsed = Math.min((now - startedAt) / duration, 1);
            progress.set(1 - Math.pow(1 - elapsed, 3));

            if (elapsed < 1) {
                frame = requestAnimationFrame(step);
            }
        });

        return () => cancelAnimationFrame(frame);
    }, [isVisible, prefersReducedMotion, progress]);

    return (
        <span ref={ref}>
            <span className="sr-only">{value}</span>
            <m.span aria-hidden="true">{shown}</m.span>
        </span>
    );
}
