<?php

namespace App\Actions\Stages;

use App\Actions\Activity\RecordActivity;
use App\Enums\ActivityType;
use App\Enums\StageKind;
use App\Enums\StageStatus;
use App\Models\Stage;
use App\Models\StageUpdate;
use App\Models\User;
use App\Support\PrivateFiles;
use App\Support\Wib;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Posts a note and photos on a stage for the client to see (STG-016,
 * STG-017, SIT-001). On a construction stage it is a site update and the
 * stage must have started. Photos can arrive with the post or one by one
 * afterwards (AddStageUpdatePhoto), so a weak connection never loses the
 * note (SIT-006).
 */
class PostStageUpdate
{
    public const string NOT_STARTED = 'Mulai tahap ini dulu untuk menambah kabar lapangan.';

    public const string FUTURE_DATE = 'Tanggal kabar tidak boleh setelah hari ini.';

    public function __construct(private RecordActivity $recordActivity)
    {
        //
    }

    /**
     * @param  array<int, UploadedFile>  $photos
     * @param  array<int, string|null>  $takenAt  Capture times read from the photos' EXIF in the browser,
     *                                            by photo index. Cameras write local time, taken as WIB.
     * @param  int|null  $expectedPhotos  How many photos will follow one by one, for the history entry.
     */
    public function handle(Stage $stage, User $author, ?string $note, array $photos = [], array $takenAt = [], ?string $happenedOn = null, ?int $expectedPhotos = null): StageUpdate
    {
        $project = $stage->project;
        $isSite = $stage->kind === StageKind::Construction;
        $day = $happenedOn === null ? Wib::today() : CarbonImmutable::parse($happenedOn);

        if ($day->gt(Wib::today())) {
            throw ValidationException::withMessages(['happened_on' => self::FUTURE_DATE]);
        }

        if ($isSite && $stage->status === StageStatus::Pending) {
            throw ValidationException::withMessages(['note' => self::NOT_STARTED]);
        }

        if ($isSite && count($photos) === 0 && ($expectedPhotos ?? 0) === 0) {
            throw ValidationException::withMessages(['photos' => 'Tambahkan minimal satu foto lapangan.']);
        }

        $stored = [];

        try {
            foreach (array_values($photos) as $index => $photo) {
                $stored[$index] = PrivateFiles::storeImage($photo, "projects/{$project->id}/stages/{$stage->id}");
            }

            return DB::transaction(function () use ($stage, $project, $author, $note, $stored, $takenAt, $day, $isSite, $expectedPhotos) {
                $update = $stage->updates()->create([
                    'user_id' => $author->id,
                    'author_name' => $this->recordActivity->actorName($project, $author),
                    'note' => $note,
                    'happened_on' => $day->toDateString(),
                ]);

                foreach ($stored as $index => $image) {
                    $update->photos()->create([
                        'position' => $index + 1,
                        'path' => $image->path,
                        'thumbnail_path' => $image->thumbnailPath,
                        'width' => $image->width,
                        'height' => $image->height,
                        'taken_at' => isset($takenAt[$index])
                            ? CarbonImmutable::parse($takenAt[$index], Wib::TIMEZONE)->utc()
                            : null,
                    ]);
                }

                $this->recordActivity->handle(
                    $project,
                    $isSite ? ActivityType::SiteUpdatePosted : ActivityType::StageUpdatePosted,
                    ['stage' => $stage->name, 'photos' => $expectedPhotos ?? count($stored)],
                    $update,
                    $author,
                );

                return $update;
            });
        } catch (Throwable $exception) {
            foreach ($stored as $image) {
                Storage::disk(PrivateFiles::DISK)->delete([$image->path, $image->thumbnailPath]);
            }

            throw $exception;
        }
    }
}
