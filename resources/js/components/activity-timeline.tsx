import { Link, router } from '@inertiajs/react';
import { formatDate, formatTime } from '@/lib/format';
import { reefButton } from '@/lib/reef-button';
import { cn } from '@/lib/utils';
import type { Option, Paginated, TimelineItem } from '@/types';

type ActivityTimelineProps = {
    history: Paginated<TimelineItem>;
    categories: Option[];
    activeCategory: string | null;
};

/**
 * *Riwayat*: the project's dated record, newest first and grouped by day
 * (F13, ACT-006). Sentences come from the server's snapshot of each event.
 */
export default function ActivityTimeline({
    history,
    categories,
    activeCategory,
}: ActivityTimelineProps) {
    const days = groupByDay(history.data);

    const filter = (category: string | null) => {
        router.reload({
            data: { kategori: category ?? undefined, riwayat: undefined },
            only: ['history', 'historyCategory'],
        });
    };

    return (
        <div className="grid gap-6">
            <div
                role="group"
                aria-label="Saring riwayat"
                className="flex flex-wrap gap-2"
            >
                {[{ value: null, label: 'Semua' }, ...categories].map(
                    (category) => {
                        const active = category.value === activeCategory;

                        return (
                            <button
                                key={category.label}
                                type="button"
                                aria-pressed={active}
                                onClick={() => filter(category.value)}
                                className={cn(
                                    'min-h-11 rounded-full border px-4 text-small font-semibold transition-colors duration-150 ease-reef',
                                    active
                                        ? 'border-ink bg-ink text-white'
                                        : 'border-line-strong bg-white text-ink hover:border-ink',
                                )}
                            >
                                {category.label}
                            </button>
                        );
                    },
                )}
            </div>

            {days.length === 0 ? (
                <p className="text-ink-muted">Belum ada riwayat di sini.</p>
            ) : (
                <ol className="grid gap-8">
                    {days.map(([day, items]) => (
                        <li key={day}>
                            <h3 className="mb-3 text-small font-semibold text-ink-muted">
                                {day}
                            </h3>
                            <ol className="grid gap-4 border-l-2 border-line pl-5">
                                {items.map((item) => (
                                    <li key={item.id} className="relative">
                                        <span
                                            aria-hidden="true"
                                            className="absolute top-2 -left-[1.6875rem] size-3 rounded-full border-2 border-white bg-ink"
                                        />
                                        <p>{item.sentence}</p>
                                        <p className="text-small text-ink-muted tabular-nums">
                                            <time dateTime={item.occurredAt}>
                                                {formatTime(item.occurredAt)}
                                            </time>
                                        </p>
                                    </li>
                                ))}
                            </ol>
                        </li>
                    ))}
                </ol>
            )}

            {history.last_page > 1 && (
                <nav
                    aria-label="Halaman riwayat"
                    className="flex items-center gap-3"
                >
                    {history.prev_page_url && (
                        <Link
                            href={history.prev_page_url}
                            only={['history']}
                            preserveScroll
                            className={reefButton({
                                variant: 'outline',
                                size: 'sm',
                            })}
                        >
                            Lebih baru
                        </Link>
                    )}
                    <span className="text-small text-ink-muted tabular-nums">
                        Halaman {history.current_page} dari {history.last_page}
                    </span>
                    {history.next_page_url && (
                        <Link
                            href={history.next_page_url}
                            only={['history']}
                            preserveScroll
                            className={reefButton({
                                variant: 'outline',
                                size: 'sm',
                            })}
                        >
                            Lebih lama
                        </Link>
                    )}
                </nav>
            )}
        </div>
    );
}

function groupByDay(items: TimelineItem[]): [string, TimelineItem[]][] {
    const groups = new Map<string, TimelineItem[]>();

    for (const item of items) {
        const day = formatDate(item.occurredAt);
        groups.set(day, [...(groups.get(day) ?? []), item]);
    }

    return [...groups.entries()];
}
