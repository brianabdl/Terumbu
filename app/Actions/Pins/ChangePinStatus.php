<?php

namespace App\Actions\Pins;

use App\Actions\Activity\RecordActivity;
use App\Actions\Stages\ChangeStageStatus;
use App\Enums\ActivityType;
use App\Enums\ActorType;
use App\Enums\DesignVersionStatus;
use App\Enums\PinStatus;
use App\Models\Client;
use App\Models\Project;
use App\Models\RevisionPin;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Moves a pin through 02 §3.4. The team answers pins (in progress, done,
 * declined with a reason, DRV-018); the client may reopen an answer until
 * the next version (DRV-019) or withdraw their own open pin (DRV-020).
 */
class ChangePinStatus
{
    public function __construct(private RecordActivity $recordActivity)
    {
        //
    }

    public function byStudio(RevisionPin $pin, PinStatus $to, User $actor, ?string $reason = null): void
    {
        $allowed = [
            PinStatus::InProgress->value => [PinStatus::Open],
            PinStatus::Done->value => [PinStatus::Open, PinStatus::InProgress],
            PinStatus::Declined->value => [PinStatus::Open, PinStatus::InProgress],
        ];

        $this->transition($pin, function (RevisionPin $locked, Project $project) use ($to, $actor, $reason, $allowed) {
            if (! in_array($locked->status, $allowed[$to->value] ?? [], true) || $locked->answered_in_version_id !== null) {
                throw ValidationException::withMessages(['status' => ChangeStageStatus::STALE]);
            }

            if ($locked->is_additional_work && $locked->additional_work_outcome === 'pending' && $to !== PinStatus::Declined) {
                throw ValidationException::withMessages(['status' => 'Putuskan dulu pekerjaan tambahan ini: tagih, gratiskan atau tolak.']);
            }

            if ($to === PinStatus::Declined && trim((string) $reason) === '') {
                throw ValidationException::withMessages(['reason' => 'Tulis alasan menolak. Klien membacanya di pin ini.']);
            }

            $from = $locked->status;
            $locked->update([
                'status' => $to,
                'decline_reason' => $to === PinStatus::Declined ? trim((string) $reason) : null,
            ]);

            $this->recordActivity->handle($project, ActivityType::PinStatusChanged, array_filter([
                'number' => $locked->number,
                'from' => $from->label(),
                'to' => $to->label(),
                'reason' => $locked->decline_reason,
            ]), $locked, $actor, clientVisible: ! $locked->is_internal);
        });
    }

    public function reopen(RevisionPin $pin, Client $client, string $note): void
    {
        $this->transition($pin, function (RevisionPin $locked, Project $project) use ($client, $note) {
            $this->ensureClientPin($locked, $client);

            if (! in_array($locked->status, [PinStatus::Done, PinStatus::Declined], true)
                || $locked->answered_in_version_id !== null
                || $locked->designVersion->status !== DesignVersionStatus::InReview) {
                throw ValidationException::withMessages(['note' => 'Revisi ini sudah dijawab di versi baru, jadi tidak bisa dibuka lagi.']);
            }

            $locked->update(['status' => PinStatus::Open, 'decline_reason' => null]);
            $locked->messages()->create([
                'author_type' => ActorType::Client,
                'author_id' => $client->id,
                'author_name' => $client->name,
                'body' => $note,
                'created_at' => now(),
            ]);

            $this->recordActivity->handle($project, ActivityType::PinReopened, ['number' => $locked->number, 'note' => $note], $locked, $client);
        });
    }

    public function withdraw(RevisionPin $pin, Client $client): void
    {
        $this->transition($pin, function (RevisionPin $locked, Project $project) use ($client) {
            $this->ensureClientPin($locked, $client);

            if ($locked->status !== PinStatus::Open) {
                throw ValidationException::withMessages(['status' => 'Hanya revisi yang belum dikerjakan yang bisa ditarik.']);
            }

            $locked->update(['status' => PinStatus::Withdrawn]);
            $this->recordActivity->handle($project, ActivityType::PinWithdrawn, ['number' => $locked->number], $locked, $client);
        });
    }

    /**
     * @param  Closure(RevisionPin, Project): void  $change
     */
    private function transition(RevisionPin $pin, Closure $change): void
    {
        DB::transaction(function () use ($pin, $change) {
            $project = Project::query()->lockForUpdate()->findOrFail($pin->stage->project_id);

            if ($project->status->isTerminal()) {
                throw ValidationException::withMessages(['status' => $project->stageWorkBlockedReason()]);
            }

            /** @var RevisionPin $locked */
            $locked = RevisionPin::query()->with('designVersion')->findOrFail($pin->id);
            $change($locked, $project);
            $pin->setRawAttributes($locked->getAttributes(), true);
        });
    }

    private function ensureClientPin(RevisionPin $pin, Client $client): void
    {
        abort_if($pin->is_internal || $pin->client_id !== $client->id, 403);
    }
}
