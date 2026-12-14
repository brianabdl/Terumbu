<?php

namespace App\Actions\Stages;

use App\Actions\Activity\RecordActivity;
use App\Enums\ActivityType;
use App\Models\StageUpdate;
use App\Models\User;
use App\Support\PrivateFiles;
use App\Support\Wib;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Edits a stage update's note, day and photos, keeping what it said before
 * with who changed it and when (SIT-004). The update then shows *Diubah*.
 */
class EditStageUpdate
{
    public function __construct(private RecordActivity $recordActivity)
    {
        //
    }

    /**
     * @param  array<int, int>  $removePhotoIds
     */
    public function handle(StageUpdate $update, ?string $note, string $happenedOn, array $removePhotoIds, User $editor): void
    {
        $day = CarbonImmutable::parse($happenedOn);

        if ($day->gt(Wib::today())) {
            throw ValidationException::withMessages(['happened_on' => PostStageUpdate::FUTURE_DATE]);
        }

        $paths = [];

        DB::transaction(function () use ($update, $note, $day, $removePhotoIds, $editor, &$paths) {
            $locked = StageUpdate::query()->with(['photos', 'stage.project'])->lockForUpdate()->findOrFail($update->id);
            $removed = $locked->photos->whereIn('id', $removePhotoIds);
            $noteChanged = ($locked->note ?? '') !== ($note ?? '');
            $dayChanged = $locked->happened_on?->toDateString() !== $day->toDateString();

            if (! $noteChanged && ! $dayChanged && $removed->isEmpty()) {
                return;
            }

            $locked->edits()->create([
                'editor_name' => $this->recordActivity->actorName($locked->stage->project, $editor),
                'previous_note' => $locked->note,
                'previous_happened_on' => $locked->happened_on,
                'photos_removed' => $removed->count(),
                'edited_at' => now(),
            ]);

            foreach ($removed as $photo) {
                array_push($paths, $photo->path, $photo->thumbnail_path);
                $photo->delete();
            }

            $locked->update(['note' => $note, 'happened_on' => $day->toDateString(), 'edited_at' => now()]);

            $this->recordActivity->handle($locked->stage->project, ActivityType::SiteUpdateEdited, ['stage' => $locked->stage->name], $locked, $editor);
        });

        Storage::disk(PrivateFiles::DISK)->delete($paths);
    }
}
