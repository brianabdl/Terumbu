import {
    ArrowLeft,
    ArrowRight,
    FileBox,
    FileSpreadsheet,
    MessageCircle,
    Phone,
    Wallet,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { m, useReducedMotion } from 'motion/react';
import { useState } from 'react';
import type { KeyboardEvent } from 'react';
import { CountUp, reefEase } from '@/components/landing/motion';
import { cn } from '@/lib/utils';

const problemMoments: {
    icon: LucideIcon;
    channel: string;
    quote: string;
    cost: string;
}[] = [
        {
            icon: MessageCircle,
            channel: 'Chat',
            quote: '"Bagian depannya kurang pas, ganti ya. Yang lain juga sekalian."',
            cost: 'Revisi mengambang tanpa bagian yang jelas, tanpa batas putaran.',
        },
        {
            icon: Phone,
            channel: 'Telepon',
            quote: '"Setuju kok, lanjut saja."',
            cost: 'Persetujuan tanpa tanggal dan versi. Saat lupa, keduanya merasa benar.',
        },
        {
            icon: Wallet,
            channel: 'Transfer',
            quote: '"Progresnya sudah sampai mana ya? Saya belum lihat fotonya."',
            cost: 'Klien menahan termin karena belum bisa melihat apa yang sudah selesai.',
        },
    ];

const projectFiles: { icon: LucideIcon; name: string; place: string }[] = [
    {
        icon: FileSpreadsheet,
        name: 'RAB_Cempaka_v3.xlsx',
        place: 'Di folder lama',
    },
    {
        icon: FileSpreadsheet,
        name: 'Denah_final.xlsx',
        place: 'Di chat',
    },
    {
        icon: FileBox,
        name: 'Model_Cempaka_v2.glb',
        place: 'Di laptop staf',
    },
];

const cards = [
    {
        id: 'claim',
        label: '',
        announcement:
            '56,5% pembengkakan biaya di sebuah kontraktor besar Indonesia disebabkan oleh perubahan desain. Sumber: Ramadhan dan Waty, 2025.',
    },
    {
        id: 'chat',
        label: '',
        announcement:
            'Contoh chat, telepon, dan transfer yang tercecer tanpa catatan.',
    },
    {
        id: 'files',
        label: '',
        announcement:
            'Versi terbaru ada di mana? Spreadsheet dan file desain tersebar di folder, chat, dan laptop staf.',
    },
] as const;

type CardId = (typeof cards)[number]['id'];

const stackOffsets = [
    { y: 0, scale: 1 },
    { y: 12, scale: 0.972 },
    { y: 24, scale: 0.944 },
];

export default function ProblemCardDeck({ className }: { className?: string }) {
    const [active, setActive] = useState(0);
    const prefersReducedMotion = useReducedMotion();
    const nextCard = cards[(active + 1) % cards.length];

    const move = (step: number) => {
        setActive((current) => (current + step + cards.length) % cards.length);
    };

    const handleKeyDown = (event: KeyboardEvent<HTMLDivElement>) => {
        if (event.altKey || event.ctrlKey || event.metaKey) {
            return;
        }

        if (event.key === 'ArrowRight') {
            event.preventDefault();
            move(1);
        } else if (event.key === 'ArrowLeft') {
            event.preventDefault();
            move(-1);
        } else if (event.key === 'Home') {
            event.preventDefault();
            setActive(0);
        } else if (event.key === 'End') {
            event.preventDefault();
            setActive(cards.length - 1);
        }
    };

    return (
        <div className={cn('relative', className)} onKeyDown={handleKeyDown}>


            <div className="group/deck relative mt-4">
                <div className="grid">
                    {cards.map((card, index) => {
                        const depth =
                            (index - active + cards.length) % cards.length;
                        const isActive = depth === 0;
                        const offset = stackOffsets[depth];

                        return (
                            <m.article
                                key={card.id}
                                aria-hidden={!isActive}
                                inert={!isActive}
                                initial={false}
                                animate={{
                                    y: offset.y,
                                    scale: offset.scale,
                                }}
                                transition={
                                    prefersReducedMotion
                                        ? { duration: 0 }
                                        : { duration: 0.5, ease: reefEase }
                                }
                                style={{ zIndex: 30 - depth * 10 }}
                                className={cn(
                                    'col-start-1 row-start-1 flex h-full origin-bottom flex-col overflow-hidden rounded-sheet border p-5 transition-colors duration-150 ease-reef sm:p-7',
                                    isActive
                                        ? 'border-line-strong bg-white group-hover/deck:border-ink/40'
                                        : 'border-line-strong bg-paper',
                                )}
                            >
                                <div className="flex items-center justify-between gap-3">
                                    <p className="text-small font-semibold">
                                        {card.label}
                                    </p>
                                    <span
                                        aria-hidden="true"
                                        className="text-small text-ink-muted tabular-nums"
                                    >
                                        0{index + 1}
                                    </span>
                                </div>

                                <CardBody card={card.id} />
                            </m.article>
                        );
                    })}
                </div>

                <button
                    type="button"
                    aria-label={`Kartu ${active + 1} dari ${cards.length}: ${cards[active].label}. Tampilkan kartu berikutnya: ${nextCard.label}.`}
                    onClick={() => move(1)}
                    className="absolute inset-0 z-40 cursor-pointer rounded-sheet"
                />
            </div>

            <div className="mt-8 flex items-center justify-between gap-3">

                <div className="flex items-center gap-2">
                    <p className="text-small text-ink-muted">
                        <span className="sm:hidden">Klik kartu</span>
                        <span className="hidden sm:inline">
                            Klik kartu untuk lanjut
                        </span>
                    </p>
                </div>
            </div>

            <p aria-live="polite" aria-atomic="true" className="sr-only">
                Kartu {active + 1} dari {cards.length}: {cards[active].label}.{' '}
                {cards[active].announcement}
            </p>
        </div>
    );
}

function CardBody({ card }: { card: CardId }) {
    if (card === 'claim') {
        return (
            <>
                <div className="flex flex-1 flex-col justify-center py-7">
                    <p className="text-title font-extrabold tracking-[-0.03em] tabular-nums sm:text-display">
                        <CountUp value="56,5%" />
                    </p>
                    <p className="mt-5 max-w-[32ch] text-subheading font-semibold">
                        Pembengkakan biaya di sebuah kontraktor besar Indonesia
                        disebabkan oleh perubahan desain.
                    </p>
                </div>
                <p className="border-t border-line pt-4 text-small text-ink-muted">
                    Sumber: Ramadhan &amp; Waty, 2025
                </p>
            </>
        );
    }

    if (card === 'chat') {
        return (
            <div className="flex flex-1 flex-col justify-center gap-5 py-5 sm:gap-6 sm:py-6">
                {problemMoments.map((moment) => (
                    <div key={moment.channel} className="flex gap-3 sm:gap-4">
                        <span
                            aria-hidden="true"
                            className="flex size-9 shrink-0 items-center justify-center rounded-control bg-ink text-white sm:size-10"
                        >
                            <moment.icon
                                className="size-4"
                                strokeWidth={1.75}
                            />
                        </span>
                        <div className="min-w-0 flex-1">
                            <p className="text-small font-semibold">
                                {moment.channel}
                            </p>
                            <div className="mt-2 rounded-panel rounded-tl-sm border border-line bg-paper px-4 py-2.5 sm:py-3">
                                <p>{moment.quote}</p>
                            </div>
                            <p className="mt-2 text-small text-ink-muted">
                                {moment.cost}
                            </p>
                        </div>
                    </div>
                ))}
            </div>
        );
    }

    return (
        <>
            <div className="flex flex-1 flex-col justify-center py-5 sm:py-7">
                <h3 className="text-heading font-bold">
                    Versi terbaru ada di mana?
                </h3>

                <ul className="mt-4 grid gap-2.5 sm:mt-5">
                    {projectFiles.map((file) => (
                        <li
                            key={file.name}
                            className="flex items-center gap-3 rounded-control border border-line bg-paper px-3.5 py-2.5"
                        >
                            <span
                                aria-hidden="true"
                                className="flex size-9 shrink-0 items-center justify-center rounded-control border border-line bg-white text-ink-muted"
                            >
                                <file.icon
                                    className="size-4"
                                    strokeWidth={1.75}
                                />
                            </span>
                            <div className="flex min-w-0 flex-1 flex-col gap-0.5 sm:flex-row sm:items-center sm:justify-between sm:gap-3">
                                <p className="truncate text-small font-semibold">
                                    {file.name}
                                </p>
                                <p className="shrink-0 text-small text-ink-muted">
                                    {file.place}
                                </p>
                            </div>
                        </li>
                    ))}
                </ul>
            </div>

            <p className="border-t border-line pt-4 text-small text-ink-muted">
                Spreadsheet dan file desain tersebar di folder, chat, dan laptop
                staf. Bisa jadi tim dan klien membuka versi yang berbeda.
            </p>
        </>
    );
}
