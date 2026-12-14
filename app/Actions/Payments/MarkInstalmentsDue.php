<?php

namespace App\Actions\Payments;

use App\Actions\Activity\RecordActivity;
use App\Enums\ActivityType;
use App\Enums\InstalmentKind;
use App\Models\Instalment;
use App\Models\Project;

/**
 * Writes `instalment.due` once for each planned instalment whose trigger has
 * been reached: the project start date, or the stage's approval (PAY-006).
 * Safe to call again; it is called when a stage is approved, when the plan
 * is saved and by the daily schedule for start dates.
 */
class MarkInstalmentsDue
{
    public function __construct(private RecordActivity $recordActivity)
    {
        //
    }

    public function handle(Project $project): int
    {
        $project->load('instalments.stage');
        $marked = 0;

        foreach ($project->instalments as $instalment) {
            $instalment->setRelation('project', $project);

            if ($instalment->isCancelled() || $instalment->due_recorded_at !== null || $instalment->kind !== InstalmentKind::Planned) {
                continue;
            }

            $due = $instalment->dueDate();

            if ($due === null) {
                continue;
            }

            $instalment->update(['due_recorded_at' => now()]);
            $this->recordActivity->handle($project, ActivityType::InstalmentDue, [
                'label' => $instalment->label,
                'amount' => $instalment->amount,
                'due_date' => $due->toDateString(),
            ], $instalment);
            $marked++;
        }

        return $marked;
    }

    /**
     * Every active or on-hold project, for the daily run.
     */
    public function everywhere(): int
    {
        return Project::query()
            ->whereHas('instalments', fn ($query) => $query->whereNull('due_recorded_at')->whereNull('cancelled_at'))
            ->get()
            ->sum(fn (Project $project) => $this->handle($project));
    }
}
