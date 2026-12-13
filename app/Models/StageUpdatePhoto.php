<?php

namespace App\Models;

use App\Support\PrivateFiles;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One photo of a stage update, stored privately (NFR-SEC-005).
 *
 * @property int $id
 * @property int $stage_update_id
 * @property int $position
 * @property string $path
 * @property string $thumbnail_path
 * @property int $width
 * @property int $height
 * @property Carbon|null $taken_at
 * @property-read StageUpdate $stageUpdate
 */
#[Fillable(['stage_update_id', 'position', 'path', 'thumbnail_path', 'width', 'height', 'taken_at'])]
class StageUpdatePhoto extends Model
{
    public $timestamps = false;

    /**
     * Signed links for someone already allowed to see the update.
     *
     * @return array{id: int, url: string, thumbnailUrl: string, width: int, height: int}
     */
    public function toLinks(): array
    {
        return [
            'id' => $this->id,
            'url' => PrivateFiles::url($this->path),
            'thumbnailUrl' => PrivateFiles::url($this->thumbnail_path),
            'width' => $this->width,
            'height' => $this->height,
        ];
    }

    /**
     * @return BelongsTo<StageUpdate, $this>
     */
    public function stageUpdate(): BelongsTo
    {
        return $this->belongsTo(StageUpdate::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'taken_at' => 'datetime',
        ];
    }
}
