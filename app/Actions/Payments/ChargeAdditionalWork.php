<?php

namespace App\Actions\Payments;

use App\Actions\Activity\RecordActivity;
use App\Actions\Stages\ChangeStageStatus;
use App\Enums\ActivityType;
use App\Enums\InstalmentKind;
use App\Models\Project;
use App\Models\RevisionPin;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Turns a pending additional-work pin into a due instalment outside the
 * plan's balance check (RVA-008, RVA-009, D-019). It raises the plan
 * total and is due on creation.
 */
class ChargeAdditionalWork
{
    public const int MIN_AMOUNT = 10_000;

    public function __construct(
        private RecordActivity $recordActivity,
        private MarkInstalmentsDue $markInstalmentsDue,
    ) {
        //
    }

    public function handle(RevisionPin $pin, int $amount, User $actor): void
    {
        DB::transaction(function () use ($pin, $amount, $actor) {
            $project = Project::query()->lockForUpdate()->findOrFail($pin->stage->project_id);
            $locked = RevisionPin::query()->findOrFail($pin->id);

            if ($project->status->isTerminal()) {
                throw ValidationException::withMessages(['amount' => (string) $project->stageWorkBlockedReason()]);
            }

            if (! $locked->is_additional_work || $locked->additional_work_outcome !== 'pending' || ! $locked->status->isOpen()) {
                throw ValidationException::withMessages(['amount' => ChangeStageStatus::STALE]);
            }

            if ($amount < self::MIN_AMOUNT || $amount > $project->value) {
                throw ValidationException::withMessages(['amount' => 'Jumlah antara Rp10.000 dan nilai proyek.']);
            }

            $instalment = $project->instalments()->create([
                'position' => (int) $project->instalments()->max('position') + 1,
                'label' => "Pekerjaan tambahan: pin #{$locked->number}",
                'amount' => $amount,
                'term_days' => 7,
                'kind' => InstalmentKind::AdditionalWork,
                'revision_pin_id' => $locked->id,
            ]);

            $locked->update(['additional_work_outcome' => 'charged']);

            $this->recordActivity->handle($project, ActivityType::AdditionalWorkDecided, [
                'number' => $locked->number,
                'decision' => 'charged',
                'amount' => $amount,
            ], $locked, $actor);

            $this->markInstalmentsDue->handle($project);

            $pin->setRawAttributes($locked->getAttributes(), true);
            unset($instalment);
        });
    }
}
