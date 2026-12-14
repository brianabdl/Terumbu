<?php

namespace App\Actions\Costs;

use App\Actions\Activity\RecordActivity;
use App\Actions\Stages\ChangeStageStatus;
use App\Enums\ActivityType;
use App\Enums\CostCategory;
use App\Enums\CostVisibility;
use App\Models\CostItem;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Saves the cost estimate from the full ordered list (CST-001) and writes
 * one summarised event for the save (CST-006). The event carries counts and
 * the estimate total only, never an actual amount, so it is safe to show
 * the client whenever any cost is shown.
 */
class SaveCostItems
{
    public function __construct(private RecordActivity $recordActivity)
    {
        //
    }

    /**
     * @param  array<int, array{id?: int|null, category: string, description: string, estimated_amount: int, actual_amount?: int|null}>  $rows
     */
    public function handle(Project $project, array $rows, User $actor): void
    {
        DB::transaction(function () use ($project, $rows, $actor) {
            $locked = Project::query()->lockForUpdate()->findOrFail($project->id);
            $existing = $locked->costItems()->get()->keyBy('id');
            $rows = array_values($rows);
            $keptIds = collect($rows)->pluck('id')->filter()->map(fn ($id) => (int) $id);

            if ($keptIds->duplicates()->isNotEmpty() || $keptIds->contains(fn (int $id) => ! $existing->has($id))) {
                throw ValidationException::withMessages(['items' => ChangeStageStatus::STALE]);
            }

            $changed = $existing->except($keptIds->all())->count();
            $existing->except($keptIds->all())->each(fn (CostItem $item) => $item->delete());

            foreach ($rows as $index => $row) {
                $attributes = [
                    'position' => $index + 1,
                    'category' => CostCategory::from($row['category']),
                    'description' => $row['description'],
                    'estimated_amount' => (int) $row['estimated_amount'],
                    'actual_amount' => isset($row['actual_amount']) ? (int) $row['actual_amount'] : null,
                ];
                $current = isset($row['id']) ? $existing->get((int) $row['id']) : null;

                if ($current === null) {
                    $locked->costItems()->create($attributes);
                    $changed++;

                    continue;
                }

                $current->fill($attributes);
                $changed += $current->isDirty() ? 1 : 0;
                $current->save();
            }

            if ($changed === 0) {
                return;
            }

            $this->recordActivity->handle($locked, ActivityType::CostUpdated, [
                'items' => count($rows),
                'estimate' => (int) collect($rows)->sum('estimated_amount'),
            ], $locked, $actor, clientVisible: $locked->cost_visibility !== CostVisibility::Hidden);
        });
    }
}
