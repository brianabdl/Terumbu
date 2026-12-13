import { useEffect, useState } from 'react';
import ReefMeter from '@/components/reef-meter';
import { reefButton } from '@/lib/reef-button';
import { cn } from '@/lib/utils';

const totalStages = 7;

/**
 * Phone-sized preview of the client tracker for a fictional project: where
 * the project is, and the one thing the client can do next. On load the
 * reef meter fills one stage, the page's single orchestrated moment
 * (DESIGN.md section 7).
 */
export default function HeroTrackerCard({ className }: { className?: string }) {
    const [stagesDone, setStagesDone] = useState(3);

    useEffect(() => {
        const timer = window.setTimeout(() => setStagesDone(4), 1500);

        return () => window.clearTimeout(timer);
    }, []);

    return (
        <figure
            className={cn(
                'w-full max-w-92 rounded-sheet bg-white p-5 text-ink',
                className,
            )}
        >
            <figcaption className="sr-only">
                Contoh halaman proyek yang dibuka klien dari tautan WhatsApp.
            </figcaption>

            <p className="text-small text-ink-muted">Studio Ruang Lapang</p>
            <p className="mt-1 text-heading font-bold">Rumah tinggal Cempaka</p>

            <ReefMeter
                done={stagesDone}
                total={totalStages}
                size="sm"
                className="mt-4"
            />

            <div className="relative mt-5 overflow-hidden rounded-panel bg-paper">
                <img
                    src="/images/landing/house-cempaka.webp"
                    alt="Model 3D rumah dengan dua pin revisi"
                    width={1500}
                    height={1000}
                    className="block h-auto w-full"
                />
                <PinDot className="top-[30%] left-[50%]" number={1} />
                <PinDot className="top-[50%] left-[56%]" number={2} />
            </div>

            <p className="mt-4 font-semibold">
                Desain 3D versi 2 siap ditinjau
            </p>

            <div aria-hidden="true" className="mt-4 grid grid-cols-2 gap-2">
                <span
                    className={cn(
                        reefButton({ size: 'sm' }),
                        'pointer-events-none px-3',
                    )}
                >
                    Setujui desain
                </span>
                <span
                    className={cn(
                        reefButton({ variant: 'outline', size: 'sm' }),
                        'pointer-events-none px-3',
                    )}
                >
                    Minta revisi
                </span>
            </div>
        </figure>
    );
}

function PinDot({ number, className }: { number: number; className: string }) {
    return (
        <span
            aria-hidden="true"
            className={cn(
                'absolute flex size-7 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full bg-success text-small font-bold text-white ring-2 ring-white',
                className,
            )}
        >
            {number}
        </span>
    );
}
