import { useState } from 'react';
import { cn } from '@/lib/utils';

type ReefMeterProps = {
    done: number;
    total: number;
    size?: 'sm' | 'lg';
    unit?: string;
    className?: string;
};

/**
 * The reef progress meter (DESIGN.md section 6): one segment per stage,
 * filled in coral as stages finish, the way a reef grows piece by piece.
 * Segments finished after the first render grow in from the left;
 * reduced-motion users see them appear without motion.
 */
export default function ReefMeter({
    done,
    total,
    size = 'lg',
    unit = 'tahap',
    className,
}: ReefMeterProps) {
    const finished = Math.min(Math.max(done, 0), total);
    const [doneOnFirstRender] = useState(finished);
    const label = `${finished} dari ${total} ${unit}`;

    return (
        <div className={cn('flex items-center gap-3', className)}>
            <div
                role="img"
                aria-label={`${label} selesai`}
                className={cn(
                    'flex min-w-0 flex-1 gap-1',
                    size === 'lg' ? 'h-2.5' : 'h-2',
                )}
            >
                {Array.from({ length: total }, (_, index) => (
                    <span
                        key={index}
                        className="relative flex-1 overflow-hidden rounded-full bg-line"
                    >
                        {index < finished && (
                            <span
                                className={cn(
                                    'absolute inset-0 origin-left rounded-full bg-coral',
                                    index >= doneOnFirstRender &&
                                        'motion-safe:animate-reef-grow',
                                )}
                                style={{
                                    animationDelay: `${Math.max(index - doneOnFirstRender, 0) * 120}ms`,
                                }}
                            />
                        )}
                    </span>
                ))}
            </div>
            <span
                aria-hidden="true"
                className={cn(
                    'shrink-0 font-semibold tabular-nums',
                    size === 'lg' ? 'text-body' : 'text-small',
                )}
            >
                {label}
            </span>
        </div>
    );
}
