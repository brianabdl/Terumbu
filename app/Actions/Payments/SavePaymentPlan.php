<?php

namespace App\Actions\Payments;

use App\Actions\Activity\RecordActivity;
use App\Actions\Stages\ChangeStageStatus;
use App\Enums\ActivityType;
use App\Enums\InstalmentKind;
use App\Enums\StageStatus;
use App\Models\Instalment;
use App\Models\Project;
use App\Models\Stage;
use App\Models\User;
use App\Support\PaymentPlan;
use App\Support\Rupiah;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Saves the planned instalments from the full ordered list (PAY-001 to
 * PAY-005, PAY-013). The plan must add up to the project value; linking a
 * stage makes it approval-gated (STG-009, D-004). Cancelled and
 * additional-work instalments are not part of this list and stay as they
 * are.
 */
class SavePaymentPlan
{
    public function __construct(
        private RecordActivity $recordActivity,
        private MarkInstalmentsDue $markInstalmentsDue,
    ) {
        //
    }

    /**
     * @param  array<int, array{id?: int|null, label: string, amount: int, stage_id?: int|null, term_days?: int|null}>  $rows
     */
    public function handle(Project $project, array $rows, User $actor): void
    {
        DB::transaction(function () use ($project, $rows, $actor) {
            $locked = Project::query()->lockForUpdate()->findOrFail($project->id);
            $blocked = $locked->stageWorkBlockedReason();

            if ($blocked !== null && $locked->status->isTerminal()) {
                throw ValidationException::withMessages(['instalments' => $blocked]);
            }

            $rows = array_values($rows);
            $existing = $locked->instalments()
                ->where('kind', InstalmentKind::Planned)
                ->whereNull('cancelled_at')
                ->get()
                ->keyBy('id');
            /** @var Collection<int, Stage> $stages */
            $stages = $locked->stages()->get()->keyBy('id');

            $this->ensureBalanced($locked, $rows);
            $this->ensureKnown($existing, $rows);
            $this->ensureStages($stages, $rows, $existing);

            $keptIds = collect($rows)->pluck('id')->filter()->map(fn ($id) => (int) $id);
            $removed = $existing->except($keptIds->all());
            $changes = ['added' => [], 'changed' => [], 'removed' => $removed->pluck('label')->values()->all()];

            $this->ensureNothingPaidIsLost($removed, $rows, $existing);
            $removed->each(fn (Instalment $instalment) => $instalment->delete());

            foreach ($rows as $index => $row) {
                $attributes = [
                    'position' => $index + 1,
                    'label' => $row['label'],
                    'amount' => (int) $row['amount'],
                    'stage_id' => $row['stage_id'] ?? null,
                    'term_days' => (int) ($row['term_days'] ?? Instalment::DEFAULT_TERM_DAYS),
                ];
                $current = isset($row['id']) ? $existing->get((int) $row['id']) : null;

                if ($current === null) {
                    $locked->instalments()->create([...$attributes, 'kind' => InstalmentKind::Planned]);
                    $changes['added'][] = $row['label'];

                    continue;
                }

                if ($current->amount !== $attributes['amount'] || $current->stage_id !== $attributes['stage_id'] || $current->term_days !== $attributes['term_days'] || $current->label !== $attributes['label']) {
                    $changes['changed'][] = $row['label'];
                }

                $current->update($attributes);
            }

            // A linked stage is gated so every payment request is backed by
            // a recorded approval (STG-009).
            $linked = collect($rows)->pluck('stage_id')->filter();
            Stage::query()->whereIn('id', $linked->all())->where('requires_approval', false)->update(['requires_approval' => true]);

            $changes = array_filter($changes);

            if ($changes !== []) {
                $this->recordActivity->handle($locked, ActivityType::PaymentPlanChanged, $changes, $locked, $actor);
            }

            $this->markInstalmentsDue->handle($locked);
        });
    }

    /**
     * After a payment exists its instalment cannot be removed or cut below
     * what was paid, and its trigger cannot change (PAY-013).
     *
     * @param  Collection<int, Instalment>  $removed
     * @param  array<int, array{id?: int|null, label: string, amount: int, stage_id?: int|null}>  $rows
     * @param  Collection<int, Instalment>  $existing
     */
    private function ensureNothingPaidIsLost(Collection $removed, array $rows, Collection $existing): void
    {
        foreach ($removed as $instalment) {
            if ($instalment->payments()->valid()->exists()) {
                throw ValidationException::withMessages(['instalments' => "Termin \"{$instalment->label}\" sudah ada pembayarannya, jadi tidak bisa dihapus."]);
            }
        }

        foreach ($rows as $index => $row) {
            $current = isset($row['id']) ? $existing->get((int) $row['id']) : null;
            $paid = $current?->paidAmount() ?? 0;

            if ($current === null || $paid === 0) {
                continue;
            }

            if ((int) $row['amount'] < $paid) {
                throw ValidationException::withMessages(["instalments.{$index}.amount" => 'Jumlah tidak bisa lebih kecil dari yang sudah dibayar ('.Rupiah::format($paid).').']);
            }

            if ($current->stage_id !== ($row['stage_id'] ?? null)) {
                throw ValidationException::withMessages(["instalments.{$index}.stage_id" => 'Termin ini sudah ada pembayarannya, jadi pemicunya tidak bisa diubah.']);
            }
        }
    }

    /**
     * The planned instalments must add up exactly to the project value
     * (PAY-003).
     *
     * @param  array<int, array{amount: int}>  $rows
     */
    private function ensureBalanced(Project $project, array $rows): void
    {
        $difference = $project->value - (int) collect($rows)->sum('amount');

        if ($difference !== 0) {
            throw ValidationException::withMessages(['instalments' => PaymentPlan::shortfallMessage($difference)]);
        }
    }

    /**
     * @param  Collection<int, Instalment>  $existing
     * @param  array<int, array{id?: int|null}>  $rows
     */
    private function ensureKnown(Collection $existing, array $rows): void
    {
        $ids = collect($rows)->pluck('id')->filter()->map(fn ($id) => (int) $id);

        if ($ids->duplicates()->isNotEmpty() || $ids->contains(fn (int $id) => ! $existing->has($id))) {
            throw ValidationException::withMessages(['instalments' => ChangeStageStatus::STALE]);
        }
    }

    /**
     * A stage triggers at most one instalment (PAY-004); a stage already
     * completed without the client's approval cannot be linked; and the
     * trigger of an instalment already due cannot move (PAY-013).
     *
     * @param  Collection<int, Stage>  $stages
     * @param  array<int, array{id?: int|null, stage_id?: int|null}>  $rows
     * @param  Collection<int, Instalment>  $existing
     */
    private function ensureStages(Collection $stages, array $rows, Collection $existing): void
    {
        $linked = collect($rows)->pluck('stage_id')->filter();

        if ($linked->duplicates()->isNotEmpty()) {
            throw ValidationException::withMessages(['instalments' => 'Satu tahap hanya bisa memicu satu termin.']);
        }

        foreach ($rows as $index => $row) {
            $stageId = $row['stage_id'] ?? null;

            if ($stageId !== null) {
                $stage = $stages->get((int) $stageId);

                if ($stage === null) {
                    throw ValidationException::withMessages(["instalments.{$index}.stage_id" => ChangeStageStatus::STALE]);
                }

                $current = isset($row['id']) ? $existing->get((int) $row['id']) : null;

                if ($stage->status === StageStatus::Completed && ! $stage->requires_approval && $current?->stage_id !== $stage->id) {
                    throw ValidationException::withMessages(["instalments.{$index}.stage_id" => "Tahap \"{$stage->name}\" sudah selesai tanpa persetujuan klien, jadi tidak bisa memicu termin."]);
                }
            }

            $current = isset($row['id']) ? $existing->get((int) $row['id']) : null;

            if ($current !== null && $current->due_recorded_at !== null && $current->stage_id !== ($stageId === null ? null : (int) $stageId)) {
                throw ValidationException::withMessages(["instalments.{$index}.stage_id" => 'Termin ini sudah jatuh tempo, jadi pemicunya tidak bisa diubah.']);
            }
        }
    }
}
