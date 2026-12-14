<?php

namespace App\Actions\Stages;

use App\Models\StageUpdate;
use App\Models\StageUpdatePhoto;
use App\Support\PrivateFiles;
use App\Support\Wib;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Throwable;

/**
 * Adds one photo to an existing update (SIT-006): the phone sends photos
 * one at a time with progress, and a failed one is retried alone.
 */
class AddStageUpdatePhoto
{
    public const int MAX_PHOTOS = 10;

    public function handle(StageUpdate $update, UploadedFile $photo, ?string $takenAt = null): StageUpdatePhoto
    {
        try {
            $stored = PrivateFiles::storeImage($photo, "projects/{$update->stage->project_id}/stages/{$update->stage_id}");
        } catch (InvalidArgumentException) {
            throw ValidationException::withMessages(['photo' => 'File harus berupa foto JPG, PNG atau WebP yang bisa dibuka.']);
        }

        try {
            return DB::transaction(function () use ($update, $stored, $takenAt) {
                StageUpdate::query()->lockForUpdate()->findOrFail($update->id);
                $count = $update->photos()->count();

                if ($count >= self::MAX_PHOTOS) {
                    throw ValidationException::withMessages(['photo' => 'Maksimal 10 foto per kabar.']);
                }

                return $update->photos()->create([
                    'position' => $count + 1,
                    'path' => $stored->path,
                    'thumbnail_path' => $stored->thumbnailPath,
                    'width' => $stored->width,
                    'height' => $stored->height,
                    'taken_at' => $takenAt === null ? null : CarbonImmutable::parse($takenAt, Wib::TIMEZONE)->utc(),
                ]);
            });
        } catch (Throwable $exception) {
            Storage::disk(PrivateFiles::DISK)->delete([$stored->path, $stored->thumbnailPath]);

            throw $exception;
        }
    }
}
