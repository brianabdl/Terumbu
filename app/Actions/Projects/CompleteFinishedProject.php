<?php

namespace App\Actions\Projects;

use App\Actions\Activity\RecordActivity;
use App\Enums\ActivityType;
use App\Enums\ProjectStatus;
use App\Enums\StageStatus;
use App\Models\Project;

/**
 * Completes an active project once every stage is completed (PRJ-011). It is
 * never set by hand; the system records it. Call it inside the transaction
 * that completed a stage, with the project row locked.
 */
class CompleteFinishedProject
{
    public function __construct(private RecordActivity $recordActivity)
    {
        //
    }

    public function handle(Project $project): bool
    {
        $stillOpen = $project->stages()->where('status', '!=', StageStatus::Completed)->exists();

        if ($project->status !== ProjectStatus::Active || $stillOpen || ! $project->stages()->exists()) {
            return false;
        }

        $project->update([
            'status' => ProjectStatus::Completed,
            'status_reason' => null,
            'completed_at' => now(),
        ]);

        $this->recordActivity->handle($project, ActivityType::ProjectCompleted, subject: $project);

        return true;
    }
}
