<?php

namespace App\Support;

use App\Enums\InstalmentKind;
use App\Enums\InstalmentStatus;
use App\Models\Instalment;
use App\Models\Project;

/**
 * The payment plan as the project page and the tracker read it (PAY-010):
 * the instalments with their derived status, and the totals. Paid amounts
 * join when payments are recorded (S17).
 */
final class PaymentPlan
{
    /**
     * Planned instalments still in the plan, which must add up to the
     * project value (PAY-003).
     */
    public static function plannedTotal(Project $project): int
    {
        return (int) $project->instalments()
            ->where('kind', InstalmentKind::Planned)
            ->whereNull('cancelled_at')
            ->sum('amount');
    }

    /**
     * How far the plan is from the project value: positive when short,
     * negative when over; zero when it balances (PAY-003).
     */
    public static function shortfall(Project $project): int
    {
        return $project->value - self::plannedTotal($project);
    }

    /**
     * `Kurang Rp5.000.000 dari nilai proyek.` or `Lebih Rp…`.
     */
    public static function shortfallMessage(int $shortfall): string
    {
        return $shortfall > 0
            ? 'Kurang '.Rupiah::format($shortfall).' dari nilai proyek.'
            : 'Lebih '.Rupiah::format(abs($shortfall)).' dari nilai proyek.';
    }

    /**
     * @return array{value: int, planTotal: int, paid: int, dueNow: int, remaining: int, shortfall: int, instalments: array<int, array<string, mixed>>}
     */
    public static function summary(Project $project): array
    {
        $project->loadMissing('instalments.stage');
        $project->instalments->each(fn (Instalment $instalment) => $instalment->setRelation('project', $project));

        $live = $project->instalments->reject(fn (Instalment $instalment) => $instalment->isCancelled());
        $planTotal = (int) $live->sum('amount');
        $dueNow = (int) $live
            ->filter(fn (Instalment $instalment) => in_array($instalment->status(), [InstalmentStatus::Due, InstalmentStatus::Overdue, InstalmentStatus::PartiallyPaid], true))
            ->sum('amount');

        return [
            'value' => $project->value,
            'planTotal' => $planTotal,
            'paid' => 0,
            'dueNow' => $dueNow,
            'remaining' => $planTotal,
            'shortfall' => self::shortfall($project),
            'instalments' => $project->instalments->map(fn (Instalment $instalment) => self::row($instalment))->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function row(Instalment $instalment): array
    {
        $status = $instalment->status();

        return [
            'id' => $instalment->id,
            'position' => $instalment->position,
            'label' => $instalment->label,
            'amount' => $instalment->amount,
            'kind' => $instalment->kind->value,
            'stageId' => $instalment->stage_id,
            'stageName' => $instalment->stage?->name,
            'termDays' => $instalment->term_days,
            'status' => $status->value,
            'statusLabel' => $status->label(),
            'dueDate' => $instalment->dueDate()?->toDateString(),
            'cancelReason' => $instalment->cancel_reason,
        ];
    }
}
