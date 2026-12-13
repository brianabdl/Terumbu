<?php

namespace App\Actions\Projects;

use App\Actions\Activity\RecordActivity;
use App\Enums\ActivityType;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Hold, resume and cancel (02 §3.1, PRJ-009, PRJ-010). Completion is never
 * set by hand: it follows the last stage (PRJ-011).
 */
class ChangeProjectStatus
{
    public function __construct(private RecordActivity $recordActivity)
    {
        //
    }

    public function putOnHold(Project $project, string $reason, User $actor): void
    {
        $this->transition($project, [ProjectStatus::Active], ProjectStatus::OnHold, $reason, ActivityType::ProjectPutOnHold, $actor);
    }

    public function resume(Project $project, User $actor): void
    {
        $this->transition($project, [ProjectStatus::OnHold], ProjectStatus::Active, null, ActivityType::ProjectResumed, $actor);
    }

    public function cancel(Project $project, string $reason, User $actor): void
    {
        $this->transition($project, [ProjectStatus::Active, ProjectStatus::OnHold], ProjectStatus::Cancelled, $reason, ActivityType::ProjectCancelled, $actor);
    }

    /**
     * @param  array<int, ProjectStatus>  $from
     */
    private function transition(Project $project, array $from, ProjectStatus $to, ?string $reason, ActivityType $event, User $actor): void
    {
        DB::transaction(function () use ($project, $from, $to, $reason, $event, $actor) {
            $locked = Project::query()->lockForUpdate()->findOrFail($project->id);

            if (! in_array($locked->status, $from, true)) {
                throw ValidationException::withMessages([
                    'status' => 'Status proyek baru saja berubah. Muat ulang halaman untuk melihat yang terbaru.',
                ]);
            }

            $locked->update([
                'status' => $to,
                'status_reason' => $reason,
                'cancelled_at' => $to === ProjectStatus::Cancelled ? now() : null,
            ]);

            $this->recordActivity->handle($locked, $event, array_filter(['reason' => $reason]), $locked, $actor);

            $project->setRawAttributes($locked->getAttributes(), true);
        });
    }
}
