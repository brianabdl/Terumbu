<?php

namespace App\Actions\Pins;

use App\Actions\Activity\RecordActivity;
use App\Enums\ActivityType;
use App\Enums\ActorType;
use App\Models\Client;
use App\Models\PinMessage;
use App\Models\RevisionPin;
use App\Models\User;
use App\Support\PrivateFiles;
use Illuminate\Http\UploadedFile;

/**
 * A message in a pin's discussion from the client or the team (DRV-017).
 * Still allowed on completed and cancelled projects (02 §3.1).
 */
class PostPinMessage
{
    public function __construct(private RecordActivity $recordActivity)
    {
        //
    }

    public function handle(RevisionPin $pin, User|Client $author, string $body, ?UploadedFile $image = null): PinMessage
    {
        $project = $pin->stage->project;
        $stored = $image === null ? null : PrivateFiles::storeImage($image, "projects/{$project->id}/pins");

        $message = $pin->messages()->create([
            'author_type' => $author instanceof Client ? ActorType::Client : ActorType::Member,
            'author_id' => $author->id,
            'author_name' => $this->recordActivity->actorName($project, $author),
            'body' => $body,
            'image_path' => $stored?->path,
            'thumbnail_path' => $stored?->thumbnailPath,
            'created_at' => now(),
        ]);

        $this->recordActivity->handle($project, ActivityType::PinMessagePosted, ['number' => $pin->number], $pin, $author);

        return $message;
    }
}
