<?php

namespace App\Actions\Payments;

use App\Actions\Activity\RecordActivity;
use App\Actions\Stages\ChangeStageStatus;
use App\Enums\ActivityType;
use App\Enums\PaymentMethod;
use App\Models\Instalment;
use App\Models\Payment;
use App\Models\Project;
use App\Models\User;
use App\Support\PrivateFiles;
use App\Support\Rupiah;
use App\Support\Wib;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Records money the studio received against one instalment (PAY-008).
 * The amount can never exceed the unpaid balance (invariant 4), checked
 * with the project locked so two people cannot overpay together. Cancelled
 * projects still accept money already received (F06 §6).
 */
class RecordPayment
{
    public function __construct(private RecordActivity $recordActivity)
    {
        //
    }

    /**
     * @param  array{amount: int, paid_on: string, method: string, reference?: string|null}  $input
     */
    public function handle(Instalment $instalment, array $input, ?UploadedFile $proof, User $actor): Payment
    {
        $stored = null;

        try {
            $stored = $proof === null ? null : PrivateFiles::storeImage($proof, "projects/{$instalment->project_id}/payments");

            return DB::transaction(function () use ($instalment, $input, $stored, $actor) {
                $project = Project::query()->lockForUpdate()->findOrFail($instalment->project_id);
                /** @var Instalment $locked */
                $locked = Instalment::query()->with(['project', 'stage'])->findOrFail($instalment->id);

                if ($locked->isCancelled()) {
                    throw ValidationException::withMessages(['amount' => ChangeStageStatus::STALE]);
                }

                $paidOn = CarbonImmutable::parse($input['paid_on']);

                if ($paidOn->gt(Wib::today())) {
                    throw ValidationException::withMessages(['paid_on' => 'Tanggal bayar tidak boleh setelah hari ini.']);
                }

                $unpaid = $locked->unpaidAmount();

                if ($input['amount'] > $unpaid) {
                    throw ValidationException::withMessages(['amount' => 'Jumlah melebihi sisa termin ini ('.Rupiah::format($unpaid).').']);
                }

                $payment = $locked->payments()->create([
                    'amount' => $input['amount'],
                    'paid_on' => $paidOn->toDateString(),
                    'method' => PaymentMethod::from($input['method']),
                    'reference' => $input['reference'] ?? null,
                    'proof_path' => $stored?->path,
                    'proof_thumbnail_path' => $stored?->thumbnailPath,
                    'is_early' => $locked->dueDate() === null,
                    'recorded_by' => $actor->id,
                    'recorded_by_name' => $this->recordActivity->actorName($project, $actor),
                    'created_at' => now(),
                ]);

                $this->recordActivity->handle($project, ActivityType::PaymentRecorded, [
                    'amount' => $payment->amount,
                    'label' => $locked->label,
                ], $payment, $actor);

                return $payment;
            });
        } catch (Throwable $exception) {
            if ($stored !== null) {
                Storage::disk(PrivateFiles::DISK)->delete([$stored->path, $stored->thumbnailPath]);
            }

            throw $exception;
        }
    }
}
