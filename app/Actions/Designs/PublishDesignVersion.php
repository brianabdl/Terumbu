<?php

namespace App\Actions\Designs;

use App\Actions\Activity\RecordActivity;
use App\Actions\Stages\ChangeStageStatus;
use App\Enums\ActivityType;
use App\Enums\DesignVersionStatus;
use App\Enums\RoundType;
use App\Enums\StageStatus;
use App\Models\DesignVersion;
use App\Models\Project;
use App\Models\User;
use App\Support\RevisionRounds;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Sends a draft to the client (DRV-004, STG-008): it gets the next number,
 * becomes the only in-review version, the previous one is superseded and
 * the stage waits for the client's approval.
 */
class PublishDesignVersion
{
    public function __construct(private RecordActivity $recordActivity)
    {
        //
    }

    public function handle(DesignVersion $version, User $actor, ?string $changeNote): DesignVersion
    {
        return DB::transaction(function () use ($version, $actor, $changeNote) {
            $project = Project::query()->lockForUpdate()->findOrFail($version->stage->project_id);
            $blocked = $project->stageWorkBlockedReason();

            if ($blocked !== null) {
                throw ValidationException::withMessages(['change_note' => $blocked]);
            }

            /** @var DesignVersion $locked */
            $locked = DesignVersion::query()->with('stage')->findOrFail($version->id);
            $stage = $locked->stage;

            if ($locked->status !== DesignVersionStatus::Draft) {
                throw ValidationException::withMessages(['change_note' => ChangeStageStatus::STALE]);
            }

            if (! in_array($stage->status, [StageStatus::InProgress, StageStatus::AwaitingApproval], true)) {
                throw ValidationException::withMessages([
                    'change_note' => $stage->status === StageStatus::Pending
                        ? 'Mulai tahap ini dulu sebelum mengirim desain ke klien.'
                        : 'Tahap ini sudah selesai, jadi tidak bisa menerima versi baru.',
                ]);
            }

            $lastNumber = (int) $stage->designVersions()->max('number');
            $note = $changeNote === null ? null : trim($changeNote);

            if ($lastNumber > 0 && ($note === null || $note === '')) {
                throw ValidationException::withMessages(['change_note' => 'Tulis singkat apa yang berubah di versi ini.']);
            }

            $stage->designVersions()
                ->where('status', DesignVersionStatus::InReview)
                ->update(['status' => DesignVersionStatus::Superseded]);

            $locked->update([
                'number' => $lastNumber + 1,
                'status' => DesignVersionStatus::InReview,
                'change_note' => $note === '' ? null : $note,
                'published_at' => now(),
            ]);

            // Done pins from earlier versions are answered by this one and
            // lock (DRV-023, D-005); what they were decides the round (D-007).
            $answered = RevisionRounds::pinsToAnswer($stage, $locked);
            $type = RevisionRounds::typeFor($lastNumber + 1, $answered);
            $locked->update(['round_type' => $type, 'counts_as_round' => $type === RoundType::Round]);
            $answered->each(fn ($pin) => $pin->update(['answered_in_version_id' => $locked->id]));

            $stage->update(['status' => StageStatus::AwaitingApproval]);

            $this->recordActivity->handle($project, ActivityType::VersionPublished, array_filter([
                'stage' => $stage->name,
                'number' => $locked->number,
                'note' => $locked->change_note,
                'round' => $type?->value,
            ]), $locked, $actor);

            $version->setRawAttributes($locked->getAttributes(), true);

            return $locked;
        });
    }
}
