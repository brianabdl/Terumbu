<?php

namespace App\Actions\Payments;

use App\Actions\Activity\RecordActivity;
use App\Actions\Stages\ChangeStageStatus;
use App\Enums\ActivityType;
use App\Models\Instalment;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Cancels an instalment that has no valid payment, with a reason the client
 * reads (PAY-014). The plan then no longer adds up to the project value
 * until it is rebalanced.
 */
class CancelInstalment
{
    public function __construct(private RecordActivity $recordActivity)
    {
        //
    }

    public function handle(Instalment $instalment, string $reason, User $actor): void
    {
        DB::transaction(function () use ($instalment, $reason, $actor) {
            $project = Project::query()->lockForUpdate()->findOrFail($instalment->project_id);
            $locked = Instalment::query()->findOrFail($instalment->id);

            if ($locked->isCancelled() || $project->status->isTerminal()) {
                throw ValidationException::withMessages(['reason' => $project->status->isTerminal() ? (string) $project->stageWorkBlockedReason() : ChangeStageStatus::STALE]);
            }

            $locked->update(['cancelled_at' => now(), 'cancel_reason' => $reason]);

            $this->recordActivity->handle($project, ActivityType::InstalmentCancelled, [
                'label' => $locked->label,
                'reason' => $reason,
            ], $locked, $actor);

            $instalment->setRawAttributes($locked->getAttributes(), true);
        });
    }
}
