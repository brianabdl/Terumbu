<?php

namespace App\Actions\Stages;

use App\Actions\Activity\RecordActivity;
use App\Actions\Projects\CompleteFinishedProject;
use App\Enums\ActivityType;
use App\Enums\StageKind;
use App\Enums\StageStatus;
use App\Models\Project;
use App\Models\Stage;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Saves a project's stage plan from the full ordered list (STG-004, STG-005).
 * Pending stages can be added, renamed, changed, moved and removed. Started
 * and completed stages stay, in the same order among themselves; only the
 * due date of an unfinished stage changes. One `stage.plan_changed` event
 * tells the client what changed.
 */
class UpdateProjectStages
{
    public function __construct(
        private RecordActivity $recordActivity,
        private CompleteFinishedProject $completeFinishedProject,
    ) {
        //
    }

    /**
     * @param  array<int, array{id?: int|null, name: string, kind: string, requires_approval?: bool, revision_allowance?: int|null, due_date?: string|null}>  $rows
     */
    public function handle(Project $project, array $rows, User $actor): void
    {
        DB::transaction(function () use ($project, $rows, $actor) {
            $locked = Project::query()->lockForUpdate()->findOrFail($project->id);

            $blocked = $locked->stageWorkBlockedReason();

            if ($blocked !== null) {
                throw ValidationException::withMessages(['stages' => $blocked]);
            }

            /** @var Collection<int, Stage> $stages */
            $stages = $locked->stages()->withCount('updates')->get()->keyBy('id');
            $rows = array_values($rows);
            $keptIds = collect($rows)->pluck('id')->filter()->map(fn ($id) => (int) $id)->values();

            $this->ensureKnown($stages, $keptIds);
            $removed = $stages->except($keptIds->all());
            $this->ensureRemovable($removed);
            $this->ensureLinkedStagesStayGated($locked, $rows, $removed);
            $this->ensureStartedOrderKept($stages, $keptIds);

            $changes = ['added' => [], 'removed' => $removed->pluck('name')->values()->all(), 'renamed' => [], 'changed' => [], 'due_dates' => 0];

            $removed->each(fn (Stage $stage) => $stage->delete());

            foreach ($rows as $index => $row) {
                $existing = isset($row['id']) ? $stages->get((int) $row['id']) : null;
                $position = $index + 1;

                if ($existing === null) {
                    $kind = StageKind::from($row['kind']);
                    $locked->stages()->create([
                        'position' => $position,
                        'name' => $row['name'],
                        'kind' => $kind,
                        'requires_approval' => (bool) ($row['requires_approval'] ?? false),
                        'revision_allowance' => $kind === StageKind::Design ? (int) ($row['revision_allowance'] ?? 0) : null,
                        'due_date' => $row['due_date'] ?? null,
                    ]);
                    $changes['added'][] = $row['name'];

                    continue;
                }

                $changes = $this->applyRow($existing, $row, $position, $changes);
            }

            $oldOrder = $stages->sortBy('position')->keys()->intersect($keptIds)->values();
            $changes['reordered'] = $oldOrder->all() !== $keptIds->all();

            $changes = array_filter($changes);

            if ($changes !== []) {
                $this->recordActivity->handle($locked, ActivityType::StagePlanChanged, $changes, $locked, $actor);
            }

            $this->completeFinishedProject->handle($locked);
        });
    }

    /**
     * @param  array{id?: int|null, name: string, kind: string, requires_approval?: bool, revision_allowance?: int|null, due_date?: string|null}  $row
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function applyRow(Stage $stage, array $row, int $position, array $changes): array
    {
        $stage->position = $position;

        if ($stage->status === StageStatus::Pending) {
            $kind = StageKind::from($row['kind']);

            if ($row['name'] !== $stage->name) {
                $changes['renamed'][] = [$stage->name, $row['name']];
            }

            if ($kind !== $stage->kind || (bool) ($row['requires_approval'] ?? false) !== $stage->requires_approval) {
                $changes['changed'][] = $row['name'];
            }

            $stage->revision_allowance = match (true) {
                $kind !== StageKind::Design => null,
                $stage->kind === StageKind::Design => $stage->revision_allowance,
                default => (int) ($row['revision_allowance'] ?? 0),
            };
            $stage->name = $row['name'];
            $stage->kind = $kind;
            $stage->requires_approval = (bool) ($row['requires_approval'] ?? false);
        }

        if ($stage->status !== StageStatus::Completed) {
            $dueDate = $row['due_date'] ?? null;

            if ($dueDate !== $stage->due_date?->toDateString()) {
                $changes['due_dates']++;
            }

            $stage->due_date = $dueDate === null ? null : Carbon::parse($dueDate);
        }

        $stage->save();

        return $changes;
    }

    /**
     * Every kept stage must still belong to this project; otherwise the page
     * was out of date.
     *
     * @param  Collection<int, Stage>  $stages
     * @param  Collection<int, int>  $keptIds
     */
    private function ensureKnown(Collection $stages, Collection $keptIds): void
    {
        if ($keptIds->duplicates()->isNotEmpty() || $keptIds->contains(fn (int $id) => ! $stages->has($id))) {
            throw ValidationException::withMessages(['stages' => ChangeStageStatus::STALE]);
        }
    }

    /**
     * @param  Collection<int, Stage>  $removed
     */
    private function ensureRemovable(Collection $removed): void
    {
        foreach ($removed as $stage) {
            if ($stage->status !== StageStatus::Pending) {
                throw ValidationException::withMessages([
                    'stages' => "Tahap \"{$stage->name}\" sudah dimulai, jadi tidak bisa dihapus.",
                ]);
            }

            if ($stage->updates_count > 0) {
                throw ValidationException::withMessages([
                    'stages' => "Tahap \"{$stage->name}\" sudah punya kabar untuk klien, jadi tidak bisa dihapus.",
                ]);
            }
        }
    }

    /**
     * A stage that triggers an instalment must stay approval-gated and
     * cannot be removed (STG-009, D-004).
     *
     * @param  array<int, array{id?: int|null, requires_approval?: bool}>  $rows
     * @param  Collection<int, Stage>  $removed
     */
    private function ensureLinkedStagesStayGated(Project $project, array $rows, Collection $removed): void
    {
        $linked = $project->instalments()->whereNull('cancelled_at')->whereNotNull('stage_id')->pluck('stage_id')->map(fn ($id) => (int) $id);
        $message = 'Tahap ini terhubung ke termin pembayaran, jadi tetap perlu persetujuan klien.';

        if ($removed->contains(fn (Stage $stage) => $linked->contains($stage->id))) {
            throw ValidationException::withMessages(['stages' => 'Tahap ini terhubung ke termin pembayaran, jadi tidak bisa dihapus. Ubah rencana pembayaran dulu.']);
        }

        foreach ($rows as $row) {
            if (isset($row['id']) && $linked->contains((int) $row['id']) && empty($row['requires_approval'])) {
                throw ValidationException::withMessages(['stages' => $message]);
            }
        }
    }

    /**
     * Started and completed stages keep their order among themselves
     * (STG-004); pending stages may move around them.
     *
     * @param  Collection<int, Stage>  $stages
     * @param  Collection<int, int>  $keptIds
     */
    private function ensureStartedOrderKept(Collection $stages, Collection $keptIds): void
    {
        $started = fn (int $id) => $stages->get($id)?->status !== StageStatus::Pending;

        $before = $stages->sortBy('position')->keys()->filter($started)->values()->all();
        $after = $keptIds->filter($started)->values()->all();

        if ($before !== $after) {
            throw ValidationException::withMessages([
                'stages' => 'Urutan tahap yang sudah dimulai tidak bisa diubah.',
            ]);
        }
    }
}
