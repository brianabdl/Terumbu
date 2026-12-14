<?php

namespace App\Models;

use App\Enums\ActorType;
use App\Enums\PinStatus;
use App\Support\PrivateFiles;
use Database\Factories\RevisionPinFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A revision request fixed to a point on a design version, with the view it
 * was placed from (F04). A pin without a point is a general note (*Catatan
 * umum*, DRV-014). Internal pins are the team's own notes and never reach
 * the client (DRV-013).
 *
 * @property int $id
 * @property int $stage_id
 * @property int $design_version_id
 * @property int $number
 * @property ActorType $author_type
 * @property int|null $client_id
 * @property int|null $user_id
 * @property string $author_name
 * @property bool $is_internal
 * @property array<string, mixed>|null $point
 * @property array<string, mixed>|null $camera
 * @property string $note
 * @property string|null $reference_photo_path
 * @property string|null $reference_thumbnail_path
 * @property PinStatus $status
 * @property string|null $decline_reason
 * @property int|null $answered_in_version_id
 * @property bool $is_additional_work
 * @property string|null $additional_work_outcome
 * @property Carbon|null $seen_at
 * @property Carbon $created_at
 * @property-read Stage $stage
 * @property-read DesignVersion $designVersion
 * @property-read DesignVersion|null $answeredIn
 */
#[Fillable([
    'stage_id', 'design_version_id', 'number', 'author_type', 'client_id', 'user_id', 'author_name',
    'is_internal', 'point', 'camera', 'note', 'reference_photo_path', 'reference_thumbnail_path',
    'status', 'decline_reason', 'answered_in_version_id', 'is_additional_work', 'additional_work_outcome', 'seen_at',
])]
class RevisionPin extends Model
{
    /** @use HasFactory<RevisionPinFactory> */
    use HasFactory;

    public const int MAX_OPEN_PER_VERSION = 50;

    public function isFromClient(): bool
    {
        return $this->author_type === ActorType::Client;
    }

    /**
     * The pin as the pin list shows it, with its thread.
     *
     * @return array<string, mixed>
     */
    public function toListItem(): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'versionId' => $this->design_version_id,
            'versionNumber' => $this->designVersion->number,
            'authorType' => $this->author_type->value,
            'authorName' => $this->author_name,
            'isInternal' => $this->is_internal,
            'point' => $this->point,
            'camera' => $this->camera,
            'note' => $this->note,
            'referencePhotoUrl' => $this->reference_photo_path === null ? null : PrivateFiles::url($this->reference_photo_path),
            'status' => $this->status->value,
            'statusLabel' => $this->status->label(),
            'declineReason' => $this->decline_reason,
            'answeredIn' => $this->answeredIn?->number,
            'isAdditionalWork' => $this->is_additional_work,
            'additionalWorkOutcome' => $this->additional_work_outcome,
            'createdAt' => $this->created_at->toIso8601String(),
            'messages' => $this->messages->map(fn (PinMessage $message) => [
                'id' => $message->id,
                'authorType' => $message->author_type->value,
                'authorName' => $message->author_name,
                'body' => $message->body,
                'imageUrl' => $message->image_path === null ? null : PrivateFiles::url($message->image_path),
                'createdAt' => $message->created_at->toIso8601String(),
            ])->all(),
        ];
    }

    /**
     * Pins the client may see: never the team's internal notes (DRV-013).
     *
     * @param  Builder<RevisionPin>  $query
     */
    public function scopeVisibleToClient(Builder $query): void
    {
        $query->where('is_internal', false);
    }

    /**
     * @return BelongsTo<Stage, $this>
     */
    public function stage(): BelongsTo
    {
        return $this->belongsTo(Stage::class);
    }

    /**
     * @return BelongsTo<DesignVersion, $this>
     */
    public function designVersion(): BelongsTo
    {
        return $this->belongsTo(DesignVersion::class);
    }

    /**
     * The later version that answered this pin (D-005).
     *
     * @return BelongsTo<DesignVersion, $this>
     */
    public function answeredIn(): BelongsTo
    {
        return $this->belongsTo(DesignVersion::class, 'answered_in_version_id');
    }

    /**
     * @return HasMany<PinMessage, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(PinMessage::class)->oldest('created_at')->oldest('id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'author_type' => ActorType::class,
            'status' => PinStatus::class,
            'is_internal' => 'boolean',
            'is_additional_work' => 'boolean',
            'point' => 'array',
            'camera' => 'array',
            'seen_at' => 'datetime',
        ];
    }
}
