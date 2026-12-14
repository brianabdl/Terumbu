<?php

namespace App\Actions\Pins;

use App\Actions\Activity\RecordActivity;
use App\Data\StoredImage;
use App\Enums\ActivityType;
use App\Enums\ActorType;
use App\Enums\DesignVersionStatus;
use App\Enums\PinStatus;
use App\Enums\StageStatus;
use App\Models\Client;
use App\Models\DesignVersion;
use App\Models\Project;
use App\Models\RevisionPin;
use App\Models\User;
use App\Support\PrivateFiles;
use App\Support\RevisionRounds;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Places a revision pin on the version in review (DRV-011 to DRV-015,
 * DRV-021, DRV-022, DRV-027). A client's pin is a request the client sees
 * in their history; a member's pin is an internal note. The first client
 * pin on a version waiting for approval sends the stage back to work.
 */
class PlacePin
{
    public const string EXHAUSTED = 'Jatah revisi sudah habis. Revisi ini dicatat sebagai pekerjaan tambahan dan studio bisa mengenakan biaya.';

    public const string SUPERSEDED = 'Versi ini sudah diganti. Beri revisi di versi terbaru.';

    public function __construct(private RecordActivity $recordActivity)
    {
        //
    }

    /**
     * @param  array{note: string, point?: array<string, mixed>|null, camera?: array<string, mixed>|null, photo?: UploadedFile|null, confirm_additional?: bool}  $input
     */
    public function handle(DesignVersion $version, User|Client $author, array $input): RevisionPin
    {
        $photo = null;

        try {
            if (isset($input['photo'])) {
                $photo = PrivateFiles::storeImage($input['photo'], "projects/{$version->stage->project_id}/pins");
            }

            return DB::transaction(fn () => $this->place($version, $author, $input, $photo));
        } catch (Throwable $exception) {
            if ($photo !== null) {
                Storage::disk(PrivateFiles::DISK)->delete([$photo->path, $photo->thumbnailPath]);
            }

            throw $exception;
        }
    }

    /**
     * @param  array{note: string, point?: array<string, mixed>|null, camera?: array<string, mixed>|null, photo?: UploadedFile|null, confirm_additional?: bool}  $input
     */
    private function place(DesignVersion $version, User|Client $author, array $input, ?StoredImage $photo): RevisionPin
    {
        $project = Project::query()->lockForUpdate()->findOrFail($version->stage->project_id);
        $blocked = $project->stageWorkBlockedReason();

        if ($blocked !== null) {
            throw ValidationException::withMessages(['note' => $blocked]);
        }

        /** @var DesignVersion $locked */
        $locked = DesignVersion::query()->with('stage')->findOrFail($version->id);

        if ($locked->status !== DesignVersionStatus::InReview) {
            throw ValidationException::withMessages([
                'note' => $locked->status === DesignVersionStatus::Approved ? 'Desain ini sudah disetujui.' : self::SUPERSEDED,
            ]);
        }

        $fromClient = $author instanceof Client;

        if ($fromClient) {
            $open = RevisionPin::query()
                ->where('design_version_id', $locked->id)
                ->where('is_internal', false)
                ->whereIn('status', [PinStatus::Open, PinStatus::InProgress])
                ->count();

            if ($open >= RevisionPin::MAX_OPEN_PER_VERSION) {
                throw ValidationException::withMessages([
                    'note' => 'Versi ini sudah punya '.RevisionPin::MAX_OPEN_PER_VERSION.' revisi terbuka. Tunggu studio menjawabnya dulu.',
                ]);
            }
        }

        $stage = $locked->stage;

        // With no rounds left, a client's pin is additional work, saved only
        // after they confirm the warning (RVA-007).
        $additional = $fromClient && RevisionRounds::for($stage)['left'] === 0;

        if ($additional && empty($input['confirm_additional'])) {
            throw ValidationException::withMessages(['allowance' => self::EXHAUSTED]);
        }

        $pin = $stage->revisionPins()->create([
            'design_version_id' => $locked->id,
            'number' => (int) $stage->revisionPins()->max('number') + 1,
            'author_type' => $fromClient ? ActorType::Client : ActorType::Member,
            'client_id' => $fromClient ? $author->id : null,
            'user_id' => $fromClient ? null : $author->id,
            'author_name' => $this->recordActivity->actorName($project, $author),
            'is_internal' => ! $fromClient,
            'point' => $input['point'] ?? null,
            'camera' => $input['camera'] ?? null,
            'note' => $input['note'],
            'reference_photo_path' => $photo?->path,
            'reference_thumbnail_path' => $photo?->thumbnailPath,
            'status' => PinStatus::Open,
            'is_additional_work' => $additional,
            'additional_work_outcome' => $additional ? 'pending' : null,
        ]);

        if ($additional) {
            $this->recordActivity->handle($project, ActivityType::AdditionalWorkFlagged, [
                'number' => $pin->number,
                'stage' => $stage->name,
            ], $pin, $author);
        }

        $this->recordActivity->handle($project, ActivityType::PinCreated, array_filter([
            'number' => $pin->number,
            'stage' => $stage->name,
            'version' => $locked->number,
            'note' => $pin->note,
            'general' => $pin->point === null,
        ]), $pin, $author, clientVisible: $fromClient);

        if ($fromClient && $stage->status === StageStatus::AwaitingApproval) {
            $stage->update(['status' => StageStatus::InProgress]);
            $this->recordActivity->handle($project, ActivityType::StageRevisionRequested, [
                'stage' => $stage->name,
                'note' => "#{$pin->number} {$pin->note}",
            ], $stage, $author);
        }

        return $pin;
    }
}
