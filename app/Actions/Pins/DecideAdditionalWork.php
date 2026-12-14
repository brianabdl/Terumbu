<?php

namespace App\Actions\Pins;

use App\Actions\Activity\RecordActivity;
use App\Actions\Stages\ChangeStageStatus;
use App\Enums\ActivityType;
use App\Enums\PinStatus;
use App\Models\Project;
use App\Models\RevisionPin;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Owners and admins decide a pending additional-work pin (RVA-008): waive
 * it, or decline it with a reason. Charging joins when payments exist
 * (S17, RVA-009).
 */
class DecideAdditionalWork
{
    public function __construct(private RecordActivity $recordActivity)
    {
        //
    }

    public function waive(RevisionPin $pin, User $actor): void
    {
        $this->decide($pin, 'waived', null, $actor);
    }

    public function decline(RevisionPin $pin, string $reason, User $actor): void
    {
        $this->decide($pin, 'declined', $reason, $actor);
    }

    private function decide(RevisionPin $pin, string $outcome, ?string $reason, User $actor): void
    {
        DB::transaction(function () use ($pin, $outcome, $reason, $actor) {
            $project = Project::query()->lockForUpdate()->findOrFail($pin->stage->project_id);

            if ($project->status->isTerminal()) {
                throw ValidationException::withMessages(['decision' => $project->stageWorkBlockedReason()]);
            }

            $locked = RevisionPin::query()->findOrFail($pin->id);

            if (! $locked->is_additional_work || $locked->additional_work_outcome !== 'pending' || ! $locked->status->isOpen()) {
                throw ValidationException::withMessages(['decision' => ChangeStageStatus::STALE]);
            }

            $locked->update(array_filter([
                'additional_work_outcome' => $outcome,
                'status' => $outcome === 'declined' ? PinStatus::Declined : null,
                'decline_reason' => $outcome === 'declined' ? $reason : null,
            ], fn ($value) => $value !== null));

            $this->recordActivity->handle($project, ActivityType::AdditionalWorkDecided, array_filter([
                'number' => $locked->number,
                'decision' => $outcome,
                'reason' => $reason,
            ]), $locked, $actor);

            $pin->setRawAttributes($locked->getAttributes(), true);
        });
    }
}
