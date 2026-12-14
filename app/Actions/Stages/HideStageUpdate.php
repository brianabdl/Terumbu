<?php

namespace App\Actions\Stages;

use App\Actions\Activity\RecordActivity;
use App\Actions\Stages\ChangeStageStatus as Stale;
use App\Enums\ActivityType;
use App\Models\StageUpdate;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Hides an update posted by mistake with a reason (SIT-005). It leaves the
 * tracker but stays in the studio's own view and history.
 */
class HideStageUpdate
{
    public function __construct(private RecordActivity $recordActivity)
    {
        //
    }

    public function handle(StageUpdate $update, string $reason, User $actor): void
    {
        DB::transaction(function () use ($update, $reason, $actor) {
            $locked = StageUpdate::query()->with('stage.project')->lockForUpdate()->findOrFail($update->id);

            if ($locked->isHidden()) {
                throw ValidationException::withMessages(['reason' => Stale::STALE]);
            }

            $name = $this->recordActivity->actorName($locked->stage->project, $actor);
            $locked->update(['hidden_at' => now(), 'hidden_by_name' => $name, 'hidden_reason' => $reason]);

            $this->recordActivity->handle($locked->stage->project, ActivityType::SiteUpdateHidden, [
                'stage' => $locked->stage->name,
                'reason' => $reason,
            ], $locked, $actor);
        });
    }
}
