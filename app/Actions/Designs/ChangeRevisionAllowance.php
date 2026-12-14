<?php

namespace App\Actions\Designs;

use App\Actions\Activity\RecordActivity;
use App\Enums\ActivityType;
use App\Enums\StageKind;
use App\Enums\StageStatus;
use App\Models\Project;
use App\Models\Stage;
use App\Models\User;
use App\Support\RevisionRounds;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Owners and admins change a design stage's allowance with a reason the
 * client reads, until the stage is completed and never below the rounds
 * already used (RVA-001).
 */
class ChangeRevisionAllowance
{
    public function __construct(private RecordActivity $recordActivity)
    {
        //
    }

    public function handle(Stage $stage, int $allowance, string $reason, User $actor): void
    {
        DB::transaction(function () use ($stage, $allowance, $reason, $actor) {
            $project = Project::query()->lockForUpdate()->findOrFail($stage->project_id);
            $locked = Stage::query()->findOrFail($stage->id);
            $blocked = $project->stageWorkBlockedReason();

            if ($blocked !== null || $locked->kind !== StageKind::Design || $locked->status === StageStatus::Completed) {
                throw ValidationException::withMessages(['allowance' => $blocked ?? 'Jatah revisi tidak bisa diubah lagi di tahap ini.']);
            }

            $used = RevisionRounds::for($locked)['used'];

            if ($allowance < $used) {
                throw ValidationException::withMessages(['allowance' => "Jatah tidak bisa lebih kecil dari putaran yang sudah terpakai ({$used})."]);
            }

            $old = (int) $locked->revision_allowance;
            $locked->update(['revision_allowance' => $allowance]);

            $this->recordActivity->handle($project, ActivityType::AllowanceChanged, [
                'stage' => $locked->name,
                'old' => $old,
                'new' => $allowance,
                'reason' => $reason,
            ], $locked, $actor);

            $stage->setRawAttributes($locked->getAttributes(), true);
        });
    }
}
