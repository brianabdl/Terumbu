import { ChevronDown } from 'lucide-react';
import { useState } from 'react';
import { formatRupiah, formatVariance } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { CostCategoryGroup, CostSummary } from '@/types';

/**
 * The cost estimate as a plain table with a subtotal per category; on
 * phones each category folds (F07 §8). Actual and variance columns appear
 * only when the data carries them, so the client's view follows the
 * studio's visibility setting without checking it here.
 */
export default function CostTable({ costs }: { costs: CostSummary }) {
    const withActual = costs.actualTotal !== undefined;

    return (
        <div className="grid gap-3">
            {costs.categories.map((category) => (
                <Category
                    key={category.value}
                    category={category}
                    withActual={withActual}
                />
            ))}

            <dl className="grid gap-2 rounded-panel bg-paper p-4">
                <Total
                    label="Total estimasi"
                    value={formatRupiah(costs.estimatedTotal)}
                />
                {withActual && (
                    <>
                        <Total
                            label={`Total realisasi (${costs.actualCount} item)`}
                            value={formatRupiah(costs.actualTotal ?? 0)}
                        />
                        <Total
                            label="Selisih"
                            value={formatVariance(costs.varianceTotal ?? 0)}
                        />
                    </>
                )}
            </dl>
        </div>
    );
}

function Total({ label, value }: { label: string; value: string }) {
    return (
        <div className="flex flex-wrap items-baseline justify-between gap-x-4">
            <dt className="text-ink-muted">{label}</dt>
            <dd className="font-semibold tabular-nums">{value}</dd>
        </div>
    );
}

function Category({
    category,
    withActual,
}: {
    category: CostCategoryGroup;
    withActual: boolean;
}) {
    const [open, setOpen] = useState(true);

    return (
        <section className="overflow-hidden rounded-panel border border-line bg-white">
            <h3>
                <button
                    type="button"
                    aria-expanded={open}
                    onClick={() => setOpen(!open)}
                    className="flex min-h-14 w-full items-center justify-between gap-3 px-4 text-left font-semibold focus-visible:outline-3 focus-visible:-outline-offset-3 focus-visible:outline-focus"
                >
                    <span>{category.label}</span>
                    <span className="flex items-center gap-2 tabular-nums">
                        {formatRupiah(category.estimatedTotal)}
                        <ChevronDown
                            aria-hidden="true"
                            className={cn(
                                'size-4 transition-transform duration-150 ease-reef',
                                open && 'rotate-180',
                            )}
                        />
                    </span>
                </button>
            </h3>
            {open && (
                <ul className="divide-y divide-line border-t border-line">
                    {category.items.map((item) => (
                        <li key={item.id} className="grid gap-1 px-4 py-3">
                            <div className="flex flex-wrap items-baseline justify-between gap-x-4">
                                <span>{item.description}</span>
                                <span className="font-semibold tabular-nums">
                                    {formatRupiah(item.estimated)}
                                </span>
                            </div>
                            {withActual && (
                                <p className="text-small text-ink-muted tabular-nums">
                                    {item.actual === null ||
                                    item.actual === undefined
                                        ? 'Realisasi belum diisi'
                                        : `Realisasi ${formatRupiah(item.actual)}, ${formatVariance(item.variance ?? 0).toLowerCase()}`}
                                </p>
                            )}
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
}
