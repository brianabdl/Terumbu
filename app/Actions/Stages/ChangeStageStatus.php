<?php

namespace App\Actions\Stages;

use App\Actions\Activity\RecordActivity;
use App\Actions\Payments\MarkInstalmentsDue;
use App\Actions\Projects\CompleteFinishedProject;
use App\Enums\ActivityType;
use App\Enums\DesignVersionStatus;
use App\Enums\PinStatus;
use App\Enums\StageKind;
use App\Enums\StageStatus;
use App\Models\Approval;
use App\Models\Client;
use App\Models\DesignVersion;
use App\Models\Project;
use App\Models\RevisionPin;
use App\Models\Stage;
use App\Models\User;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Moves a stage through 02 §3.2. Team members start, finish and submit
 * stages; only the client approves or asks for a revision, so those two
 * take a Client and nothing else (STG-015). Every transition locks the
 * project row, so two taps or two people can never write twice.
 */
class ChangeStageStatus
{
    public const string STALE = 'Tahap ini baru saja berubah. Muat ulang halaman untuk melihat versi terbaru.';

    public function __construct(
        private RecordActivity $recordActivity,
        private CompleteFinishedProject $completeFinishedProject,
        private MarkInstalmentsDue $markInstalmentsDue,
    ) {
        //
    }

    /**
     * Pending to in progress, once every earlier gated stage is approved
     * (STG-006, STG-007).
     */
    public function start(Stage $stage, User $actor): void
    {
        $this->transition($stage, function (Stage $locked, Project $project, Collection $stages) use ($actor) {
            $this->ensureRunning($project);
            $this->expect($locked, StageStatus::Pending);

            $gate = $locked->blockingGateIn($stages);

            if ($gate !== null) {
                throw ValidationException::withMessages([
                    'stage' => "Tahap ini bisa dimulai setelah \"{$gate->name}\" disetujui klien.",
                ]);
            }

            $locked->update(['status' => StageStatus::InProgress, 'started_at' => now()]);

            $this->record($project, ActivityType::StageStarted, $locked, $actor);
        });
    }

    /**
     * In progress to completed, for stages the client does not approve
     * (STG-007).
     */
    public function markDone(Stage $stage, User $actor): void
    {
        $this->transition($stage, function (Stage $locked, Project $project) use ($actor) {
            $this->ensureRunning($project);
            $this->expect($locked, StageStatus::InProgress);

            if ($locked->requires_approval) {
                throw ValidationException::withMessages([
                    'stage' => 'Tahap ini selesai setelah klien menyetujuinya. Kirim ke klien untuk disetujui.',
                ]);
            }

            $locked->update(['status' => StageStatus::Completed, 'completed_at' => now()]);

            $this->record($project, ActivityType::StageCompleted, $locked, $actor);
            $this->completeFinishedProject->handle($project);
        });
    }

    /**
     * In progress to awaiting approval for gated stages that are not design
     * stages; design stages go to the client by publishing a version
     * (STG-007, STG-008).
     */
    public function submitForApproval(Stage $stage, User $actor): void
    {
        $this->transition($stage, function (Stage $locked, Project $project) use ($actor) {
            $this->ensureRunning($project);
            $this->expect($locked, StageStatus::InProgress);

            if (! $locked->requires_approval) {
                throw ValidationException::withMessages([
                    'stage' => 'Tahap ini tidak perlu persetujuan klien. Tandai selesai saja.',
                ]);
            }

            if ($locked->kind === StageKind::Design) {
                throw ValidationException::withMessages([
                    'stage' => 'Tahap desain dikirim ke klien dengan menerbitkan versi desain.',
                ]);
            }

            $locked->update(['status' => StageStatus::AwaitingApproval]);

            $this->record($project, ActivityType::StageSubmitted, $locked, $actor);
        });
    }

    /**
     * The client approves the stage they were shown (STG-011, STG-012,
     * STG-014). A repeated request returns the approval already stored
     * instead of writing a second one; a stage that changed since the client
     * read the statement is refused (F03 §6).
     */
    public function approve(Stage $stage, Client $client, string $seenStatement, string $ipAddress, ?string $userAgent): Approval
    {
        /** @var Approval */
        return $this->transition($stage, function (Stage $locked, Project $project) use ($client, $seenStatement, $ipAddress, $userAgent) {
            $this->ensureProjectClient($project, $client);

            $existing = $locked->approval()->first();

            if ($existing !== null) {
                return $existing;
            }

            $this->ensureRunning($project);

            $version = $locked->kind === StageKind::Design ? $locked->inReviewVersion : null;

            if ($locked->kind === StageKind::Design) {
                // A design stage is approved on its in-review version, even
                // after the client pinned it back to in progress (DRV-024).
                if ($version === null || ! in_array($locked->status, [StageStatus::AwaitingApproval, StageStatus::InProgress], true)) {
                    throw ValidationException::withMessages(['stage' => self::STALE]);
                }

                $this->expectStatement($locked, $locked->status, $seenStatement);
                $version->update(['status' => DesignVersionStatus::Approved]);
                $this->withdrawOpenPins($project, $version, $client);
            } else {
                $this->expectStatement($locked, StageStatus::AwaitingApproval, $seenStatement);
            }

            $approval = $locked->approval()->create([
                'design_version_id' => $version?->id,
                'client_id' => $client->id,
                'statement' => $seenStatement,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
                'decided_at' => now(),
            ]);

            $locked->update(['status' => StageStatus::Completed, 'completed_at' => now()]);

            $this->record($project, ActivityType::StageApproved, $locked, $client, array_filter([
                'statement' => $seenStatement,
                'version' => $version?->number,
            ]));
            $this->markInstalmentsDue->handle($project);
            $this->completeFinishedProject->handle($project);

            return $approval;
        });
    }

    /**
     * The client sends a gated stage back with a note; it returns to in
     * progress (STG-013). Design stages ask for revisions with pins (F04).
     */
    public function requestRevision(Stage $stage, Client $client, string $seenStatement, string $note): void
    {
        $this->transition($stage, function (Stage $locked, Project $project) use ($client, $seenStatement, $note) {
            $this->ensureProjectClient($project, $client);
            $this->ensureRunning($project);
            $this->expectStatement($locked, StageStatus::AwaitingApproval, $seenStatement);

            if ($locked->kind === StageKind::Design) {
                throw ValidationException::withMessages([
                    'stage' => 'Untuk tahap desain, tandai bagian yang perlu diubah langsung di desainnya.',
                ]);
            }

            $locked->update(['status' => StageStatus::InProgress]);

            $this->record($project, ActivityType::StageRevisionRequested, $locked, $client, ['note' => $note]);
        });
    }

    /**
     * Approving a version anyway withdraws the client's pins still open on
     * it, after the client confirmed the list (DRV-024).
     */
    private function withdrawOpenPins(Project $project, DesignVersion $version, Client $client): void
    {
        RevisionPin::query()
            ->where('design_version_id', $version->id)
            ->where('is_internal', false)
            ->whereIn('status', [PinStatus::Open, PinStatus::InProgress])
            ->get()
            ->each(function (RevisionPin $pin) use ($project, $client) {
                $pin->update(['status' => PinStatus::Withdrawn]);
                $this->recordActivity->handle($project, ActivityType::PinWithdrawn, ['number' => $pin->number], $pin, $client);
            });
    }

    /**
     * Runs a change with the project row locked and the stage re-read inside
     * the lock, then copies the result back onto the caller's stage.
     *
     * @template TResult
     *
     * @param  Closure(Stage, Project, Collection<int, Stage>): TResult  $change
     * @return TResult
     */
    private function transition(Stage $stage, Closure $change): mixed
    {
        return DB::transaction(function () use ($stage, $change) {
            $project = Project::query()->lockForUpdate()->findOrFail($stage->project_id);
            $stages = $project->stages()->get();

            /** @var Stage $locked */
            $locked = $stages->firstWhere('id', $stage->id);
            $locked->setRelation('project', $project);

            $result = $change($locked, $project, $stages);

            $stage->setRawAttributes($locked->getAttributes(), true);

            return $result;
        });
    }

    private function ensureRunning(Project $project): void
    {
        $reason = $project->stageWorkBlockedReason();

        if ($reason !== null) {
            throw ValidationException::withMessages(['stage' => $reason]);
        }
    }

    private function expect(Stage $stage, StageStatus $status): void
    {
        if ($stage->status !== $status) {
            throw ValidationException::withMessages(['stage' => self::STALE]);
        }
    }

    /**
     * The stage must still be the one the client read about: same status and
     * the same statement, so a rename or new version in between is caught.
     */
    private function expectStatement(Stage $stage, StageStatus $status, string $seenStatement): void
    {
        $this->expect($stage, $status);

        if ($stage->approvalStatement() !== $seenStatement) {
            throw ValidationException::withMessages(['stage' => self::STALE]);
        }
    }

    /**
     * A client session is bound to one project (03 §3); this is the last
     * line of defence behind the tracker middleware.
     */
    private function ensureProjectClient(Project $project, Client $client): void
    {
        if ($project->client_id !== $client->id) {
            throw new AuthorizationException;
        }
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function record(Project $project, ActivityType $type, Stage $stage, User|Client $actor, array $extra = []): void
    {
        $this->recordActivity->handle($project, $type, ['stage' => $stage->name, ...$extra], $stage, $actor);
    }
}
