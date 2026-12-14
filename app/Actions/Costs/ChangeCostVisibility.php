<?php

namespace App\Actions\Costs;

use App\Actions\Activity\RecordActivity;
use App\Enums\ActivityType;
use App\Enums\CostVisibility;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Chooses how much of the cost estimate the client sees (CST-004, D-014).
 * The change is written internally, since it is the studio's own decision.
 */
class ChangeCostVisibility
{
    public function __construct(private RecordActivity $recordActivity)
    {
        //
    }

    public function handle(Project $project, CostVisibility $visibility, User $actor): void
    {
        DB::transaction(function () use ($project, $visibility, $actor) {
            $locked = Project::query()->lockForUpdate()->findOrFail($project->id);

            if ($locked->cost_visibility === $visibility) {
                return;
            }

            $locked->update(['cost_visibility' => $visibility]);

            $this->recordActivity->handle($locked, ActivityType::CostVisibilityChanged, [
                'from' => $project->cost_visibility->label(),
                'to' => $visibility->label(),
            ], $locked, $actor);

            $project->setRawAttributes($locked->getAttributes(), true);
        });
    }
}
