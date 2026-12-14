<?php

namespace App\Actions\Designs;

use App\Actions\Activity\RecordActivity;
use App\Data\StoredImage;
use App\Enums\ActivityType;
use App\Enums\DesignVersionKind;
use App\Enums\DesignVersionStatus;
use App\Enums\StageKind;
use App\Models\DesignVersion;
use App\Models\Stage;
use App\Models\User;
use App\Support\PrivateFiles;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Saves a new draft version on a design stage (DRV-001, DRV-003): the files
 * go to the private disk first, and are removed again if the record cannot
 * be saved.
 *
 * @phpstan-type Upload array{kind: string, model?: UploadedFile, poster?: UploadedFile|null, images?: array<int, UploadedFile>}
 */
class UploadDesignVersion
{
    public function __construct(private RecordActivity $recordActivity)
    {
        //
    }

    /**
     * @param  Upload  $upload
     */
    public function handle(Stage $stage, User $author, array $upload): DesignVersion
    {
        if ($stage->kind !== StageKind::Design) {
            throw ValidationException::withMessages(['kind' => 'Versi desain hanya untuk tahap desain.']);
        }

        if ($stage->project->status->isTerminal()) {
            throw ValidationException::withMessages(['kind' => $stage->project->stageWorkBlockedReason()]);
        }

        $directory = "projects/{$stage->project_id}/designs/{$stage->id}";
        $kind = DesignVersionKind::from($upload['kind']);
        $files = [];

        try {
            $modelPath = null;
            $poster = null;
            /** @var array<int, StoredImage> $images */
            $images = [];

            if ($kind === DesignVersionKind::Model) {
                $model = $upload['model'] ?? throw ValidationException::withMessages(['model' => 'Pilih file model.']);
                $modelPath = $directory.'/'.Str::uuid7().'.glb';
                Storage::disk(PrivateFiles::DISK)->putFileAs(dirname($modelPath), $model, basename($modelPath));
                $files[] = $modelPath;

                if (isset($upload['poster'])) {
                    $poster = PrivateFiles::storeImage($upload['poster'], $directory);
                    array_push($files, $poster->path, $poster->thumbnailPath);
                }
            } else {
                foreach (array_values($upload['images'] ?? []) as $image) {
                    $stored = PrivateFiles::storeImage($image, $directory);
                    array_push($files, $stored->path, $stored->thumbnailPath);
                    $images[] = $stored;
                }
            }

            return DB::transaction(function () use ($stage, $author, $kind, $modelPath, $upload, $poster, $images) {
                $version = $stage->designVersions()->create([
                    'kind' => $kind,
                    'status' => DesignVersionStatus::Draft,
                    'model_path' => $modelPath,
                    'model_size' => isset($upload['model']) ? $upload['model']->getSize() : null,
                    'poster_path' => $poster !== null ? $poster->path : ($images[0]->thumbnailPath ?? null),
                    'user_id' => $author->id,
                    'author_name' => $this->recordActivity->actorName($stage->project, $author),
                ]);

                foreach ($images as $index => $image) {
                    $version->images()->create([
                        'position' => $index + 1,
                        'path' => $image->path,
                        'thumbnail_path' => $image->thumbnailPath,
                        'width' => $image->width,
                        'height' => $image->height,
                    ]);
                }

                $this->recordActivity->handle($stage->project, ActivityType::VersionDraftUploaded, ['stage' => $stage->name], $version, $author);

                return $version;
            });
        } catch (Throwable $exception) {
            Storage::disk(PrivateFiles::DISK)->delete($files);

            throw $exception;
        }
    }
}
