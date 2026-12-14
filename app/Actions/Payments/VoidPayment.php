<?php

namespace App\Actions\Payments;

use App\Actions\Activity\RecordActivity;
use App\Actions\Stages\ChangeStageStatus;
use App\Enums\ActivityType;
use App\Models\Payment;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Voids a payment with a reason; it stays visible, struck through, with who
 * voided it and when (PAY-009, AC-F06-04). There is no delete.
 */
class VoidPayment
{
    public function __construct(private RecordActivity $recordActivity)
    {
        //
    }

    public function handle(Payment $payment, string $reason, User $actor): void
    {
        DB::transaction(function () use ($payment, $reason, $actor) {
            $payment->load('instalment');
            $project = Project::query()->lockForUpdate()->findOrFail($payment->instalment->project_id);
            $locked = Payment::query()->with('instalment')->findOrFail($payment->id);

            if ($locked->isVoided()) {
                throw ValidationException::withMessages(['reason' => ChangeStageStatus::STALE]);
            }

            $locked->update([
                'voided_at' => now(),
                'voided_by' => $actor->id,
                'voided_by_name' => $this->recordActivity->actorName($project, $actor),
                'void_reason' => $reason,
            ]);

            $this->recordActivity->handle($project, ActivityType::PaymentVoided, [
                'amount' => $locked->amount,
                'label' => $locked->instalment->label,
                'reason' => $reason,
            ], $locked, $actor);

            $payment->setRawAttributes($locked->getAttributes(), true);
        });
    }
}
