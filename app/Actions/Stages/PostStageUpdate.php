<?php

namespace App\Actions\Stages;

use App\Actions\Activity\RecordActivity;
use App\Enums\ActivityType;
use App\Models\Stage;
use App\Models\StageUpdate;
use App\Models\User;
use App\Support\PrivateFiles;
use App\Support\Wib;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Posts a note and up to 10 photos on a stage for the client to see
 * (STG-016, STG-017). Photos are stored privately first; if saving the
 * record then fails, the files are removed again so nothing is orphaned.
 */
class PostStageUpdate
{
    public function __construct(private RecordActivity $recordActivity)
    {
        //
    }

    /**
     * @param  array<int, UploadedFile>  $photos
     * @param  array<int, string|null>  $takenAt  Capture times read from the photos' EXIF in the browser,
     *                                            by photo index. Cameras write local time, taken as WIB.
     */
    public function handle(Stage $stage, User $author, ?string $note, array $photos = [], array $takenAt = []): StageUpdate
    {
        $project = $stage->project;
        $stored = [];

        try {
            foreach (array_values($photos) as $index => $photo) {
                $stored[$index] = PrivateFiles::storeImage($photo, "projects/{$project->id}/stages/{$stage->id}");
            }

            return DB::transaction(function () use ($stage, $project, $author, $note, $stored, $takenAt) {
                $update = $stage->updates()->create([
                    'user_id' => $author->id,
                    'author_name' => $this->recordActivity->actorName($project, $author),
                    'note' => $note,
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

                $this->recordActivity->handle($project, ActivityType::StageUpdatePosted, [
                    'stage' => $stage->name,
                    'photos' => count($stored),
                ], $update, $author);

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
