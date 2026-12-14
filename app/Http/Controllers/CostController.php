<?php

namespace App\Http\Controllers;

use App\Actions\Costs\ChangeCostVisibility;
use App\Actions\Costs\SaveCostItems;
use App\Enums\CostCategory;
use App\Enums\CostVisibility;
use App\Http\Requests\Costs\SaveCostItemsRequest;
use App\Models\CostItem;
use App\Models\Project;
use App\Models\Team;
use App\Support\CostEstimate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * *Biaya* (F07): the cost estimate and what the client sees of it. Every
 * member reads it; owners and admins edit it (03).
 */
class CostController extends Controller
{
    public function edit(Request $request, Team $currentTeam, Project $project): Response
    {
        Gate::authorize('view', $project);

        return Inertia::render('projects/costs', [
            'project' => ['id' => $project->id, 'title' => $project->title, 'value' => $project->value],
            'items' => $project->costItems->map(fn (CostItem $item) => [
                'id' => $item->id,
                'category' => $item->category->value,
                'description' => $item->description,
                'estimatedAmount' => $item->estimated_amount,
                'actualAmount' => $item->actual_amount,
            ])->values(),
            'summary' => CostEstimate::for($project, withActual: true),
            'categories' => CostCategory::options(),
            'visibility' => $project->cost_visibility->value,
            'visibilityOptions' => array_map(
                fn (CostVisibility $option) => ['value' => $option->value, 'label' => $option->label()],
                CostVisibility::cases(),
            ),
            'canManage' => $request->user()->can('manageCosts', $project),
            'maxItems' => SaveCostItemsRequest::MAX_ITEMS,
        ]);
    }

    public function update(SaveCostItemsRequest $request, Team $currentTeam, Project $project, SaveCostItems $save): RedirectResponse
    {
        Gate::authorize('manageCosts', $project);

        $save->handle($project, $request->items(), $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Rincian biaya disimpan.']);

        return back();
    }

    public function visibility(Request $request, Team $currentTeam, Project $project, ChangeCostVisibility $change): RedirectResponse
    {
        Gate::authorize('manageCosts', $project);

        $input = $request->validate(['visibility' => ['required', Rule::enum(CostVisibility::class)]]);

        $change->handle($project, CostVisibility::from($input['visibility']), $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Tampilan biaya untuk klien diubah.']);

        return back();
    }
}
