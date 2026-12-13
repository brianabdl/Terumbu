<?php

namespace App\Actions\Projects;

use App\Actions\Activity\RecordActivity;
use App\Enums\ActivityType;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Gives the project a new code so the old one stops working, and signs the
 * client out of every device (PRJ-015, TRK-014).
 */
class RotateProjectCode
{
    public function __construct(private RecordActivity $recordActivity)
    {
        //
    }

    public function handle(Project $project, User $actor): void
    {
        DB::transaction(function () use ($project, $actor) {
            $project->update(['code' => Project::generateCode()]);
            $project->trackerSessions()->delete();

            $this->recordActivity->handle($project, ActivityType::ProjectCodeRotated, [], $project, $actor);
        });
    }
}
