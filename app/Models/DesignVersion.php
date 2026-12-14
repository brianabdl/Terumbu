<?php

namespace App\Models;

use App\Enums\DesignVersionKind;
use App\Enums\DesignVersionStatus;
use App\Enums\RoundType;
use App\Support\PrivateFiles;
use Database\Factories\DesignVersionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One uploaded design for a design stage (F04): a GLB model or 1–20
 * images. A published version is permanent; only drafts can be deleted
 * (DRV-003).
 *
 * @property int $id
 * @property int $stage_id
 * @property int|null $number
 * @property DesignVersionKind $kind
 * @property DesignVersionStatus $status
 * @property string|null $change_note
 * @property string|null $model_path
 * @property int|null $model_size
 * @property string|null $poster_path
 * @property array<int, array{name: string, orbit: string, target: string, fov: string}>|null $saved_views
 * @property bool $counts_as_round
 * @property RoundType|null $round_type
 * @property int|null $user_id
 * @property string $author_name
 * @property Carbon|null $published_at
 * @property Carbon $created_at
 * @property-read Stage $stage
 */
#[Fillable([
    'stage_id', 'number', 'kind', 'status', 'change_note', 'model_path', 'model_size',
    'poster_path', 'saved_views', 'counts_as_round', 'round_type', 'user_id', 'author_name', 'published_at',
])]
class DesignVersion extends Model
{
    /** @use HasFactory<DesignVersionFactory> */
    use HasFactory;

    public const int MAX_IMAGES = 20;

    public const int MAX_MODEL_KILOBYTES = 20 * 1024;

    public function label(): string
    {
        return $this->number === null ? 'Draf' : "Versi {$this->number}";
    }

    /**
     * What a viewer needs, with signed links for someone already allowed to
     * see this version.
     *
     * @return array<string, mixed>
     */
    public function toViewer(): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'label' => $this->label(),
            'kind' => $this->kind->value,
            'status' => $this->status->value,
            'statusLabel' => $this->status->label(),
            'changeNote' => $this->change_note,
            'roundLabel' => $this->round_type?->label(),
            'authorName' => $this->author_name,
            'publishedAt' => $this->published_at?->toIso8601String(),
            'createdAt' => $this->created_at->toIso8601String(),
            'modelUrl' => $this->model_path === null ? null : PrivateFiles::url($this->model_path),
            'posterUrl' => $this->poster_path === null ? null : PrivateFiles::url($this->poster_path),
            'savedViews' => $this->saved_views ?? [],
            'images' => $this->images->map(fn (DesignVersionImage $image) => [
                'id' => $image->id,
                'url' => PrivateFiles::url($image->path),
                'thumbnailUrl' => PrivateFiles::url($image->thumbnail_path),
                'width' => $image->width,
                'height' => $image->height,
            ])->all(),
        ];
    }

    /**
     * Every file this version stored, for removing a deleted draft.
     *
     * @return array<int, string>
     */
    public function filePaths(): array
    {
        return array_values(array_filter([
            $this->model_path,
            $this->poster_path,
            ...$this->images->flatMap(fn (DesignVersionImage $image) => [$image->path, $image->thumbnail_path])->all(),
        ]));
    }

    /**
     * @return BelongsTo<Stage, $this>
     */
    public function stage(): BelongsTo
    {
        return $this->belongsTo(Stage::class);
    }

    /**
     * @return HasMany<DesignVersionImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(DesignVersionImage::class)->orderBy('position');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => DesignVersionKind::class,
            'status' => DesignVersionStatus::class,
            'saved_views' => 'array',
            'counts_as_round' => 'boolean',
            'round_type' => RoundType::class,
            'published_at' => 'datetime',
        ];
    }
}
