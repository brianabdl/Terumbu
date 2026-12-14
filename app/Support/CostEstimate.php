<?php

namespace App\Support;

use App\Enums\CostCategory;
use App\Models\CostItem;
use App\Models\Project;
use Illuminate\Support\Collection;

/**
 * The cost estimate with totals per category and overall (CST-003). Actual
 * amounts and variances are included only when asked for, so a client who
 * may not see them never receives them in the page data (CST-005,
 * AC-F07-01).
 */
final class CostEstimate
{
    /**
     * @return array<string, mixed>
     */
    public static function for(Project $project, bool $withActual): array
    {
        /** @var Collection<int, CostItem> $items */
        $items = $project->costItems()->get();

        $categories = collect(CostCategory::cases())
            ->map(fn (CostCategory $category) => self::category($category, $items->where('category', $category), $withActual))
            ->filter(fn (array $category) => $category['items'] !== [])
            ->values()
            ->all();

        return [
            'categories' => $categories,
            ...self::totals($items, $withActual),
        ];
    }

    /**
     * @param  Collection<int, CostItem>  $items
     * @return array<string, mixed>
     */
    private static function category(CostCategory $category, Collection $items, bool $withActual): array
    {
        return [
            'value' => $category->value,
            'label' => $category->label(),
            'items' => $items->map(fn (CostItem $item) => [
                'id' => $item->id,
                'description' => $item->description,
                'estimated' => $item->estimated_amount,
                ...($withActual ? ['actual' => $item->actual_amount, 'variance' => $item->variance()] : []),
            ])->values()->all(),
            ...self::totals($items, $withActual),
        ];
    }

    /**
     * Estimate total always; actual total over the items that have one,
     * and the variance over those same items (CST-003).
     *
     * @param  Collection<int, CostItem>  $items
     * @return array<string, int>
     */
    private static function totals(Collection $items, bool $withActual): array
    {
        $totals = ['estimatedTotal' => (int) $items->sum('estimated_amount')];

        if (! $withActual) {
            return $totals;
        }

        $withActuals = $items->filter(fn (CostItem $item) => $item->actual_amount !== null);

        return [
            ...$totals,
            'actualTotal' => (int) $withActuals->sum('actual_amount'),
            'actualCount' => $withActuals->count(),
            'varianceTotal' => (int) $withActuals->sum(fn (CostItem $item) => $item->variance()),
        ];
    }
}
