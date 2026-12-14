<?php

namespace App\Support;

use App\Enums\InstalmentKind;
use App\Models\Instalment;
use App\Models\Payment;
use App\Models\Project;

/**
 * The payment plan as the project page and the tracker read it (PAY-010):
 * the instalments with their derived status, payments and the totals.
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
     * The plan with its totals (PAY-010): paid is the sum of valid payments,
     * due now the unpaid balance of due and overdue instalments, remaining
     * the plan total minus paid (02 §4).
     *
     * @return array{value: int, planTotal: int, paid: int, dueNow: int, remaining: int, shortfall: int, instalments: array<int, array<string, mixed>>}
     */
    public static function summary(Project $project): array
    {
        $project->load('instalments.stage', 'instalments.payments');
        $project->instalments->each(fn (Instalment $instalment) => $instalment->setRelation('project', $project));

        $live = $project->instalments->reject(fn (Instalment $instalment) => $instalment->isCancelled());
        $planTotal = (int) $live->sum('amount');
        $paid = (int) $live->sum(fn (Instalment $instalment) => $instalment->paidAmount());
        $dueNow = (int) $live
            ->filter(fn (Instalment $instalment) => $instalment->dueDate() !== null)
            ->sum(fn (Instalment $instalment) => $instalment->unpaidAmount());

        return [
            'value' => $project->value,
            'planTotal' => $planTotal,
            'paid' => $paid,
            'dueNow' => $dueNow,
            'remaining' => max(0, $planTotal - $paid),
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
            'paid' => $instalment->paidAmount(),
            'unpaid' => $instalment->isCancelled() ? 0 : $instalment->unpaidAmount(),
            'kind' => $instalment->kind->value,
            'stageId' => $instalment->stage_id,
            'stageName' => $instalment->stage?->name,
            'termDays' => $instalment->term_days,
            'status' => $status->value,
            'statusLabel' => $status->label(),
            'dueDate' => $instalment->dueDate()?->toDateString(),
            'cancelReason' => $instalment->cancel_reason,
            'payments' => $instalment->payments->map(fn (Payment $payment) => $payment->toRow())->values()->all(),
        ];
    }
}
