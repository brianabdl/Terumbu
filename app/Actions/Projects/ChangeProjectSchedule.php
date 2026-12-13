<?php

namespace App\Actions\Projects;

use App\Actions\Activity\RecordActivity;
use App\Enums\ActivityType;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Changes to a project's target date or value. Both need a reason and show
 * in the client's history, so no change happens quietly (PRJ-012, PRJ-013,
 * D-009).
 */
class ChangeProjectSchedule
{
    public function __construct(private RecordActivity $recordActivity)
    {
        //
    }

    public function changeTargetDate(Project $project, string $targetDate, string $reason, User $actor): void
    {
        DB::transaction(function () use ($project, $targetDate, $reason, $actor) {
            $old = $project->target_date->toDateString();
            $project->update(['target_date' => $targetDate]);

            $this->recordActivity->handle($project, ActivityType::ProjectTargetDateChanged, [
                'old' => $old,
                'new' => $project->target_date->toDateString(),
                'reason' => $reason,
            ], $project, $actor);
        });
    }

    public function changeValue(Project $project, int $value, string $reason, User $actor): void
    {
        DB::transaction(function () use ($project, $value, $reason, $actor) {
            $old = $project->value;
            $project->update(['value' => $value]);

            $this->recordActivity->handle($project, ActivityType::ProjectValueChanged, [
                'old' => $old,
                'new' => $value,
                'reason' => $reason,
            ], $project, $actor);
        });
    }
}
