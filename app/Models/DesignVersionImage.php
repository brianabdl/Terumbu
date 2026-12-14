<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One image of an image-set design version, stored privately.
 *
 * @property int $id
 * @property int $design_version_id
 * @property int $position
 * @property string $path
 * @property string $thumbnail_path
 * @property int $width
 * @property int $height
 */
#[Fillable(['design_version_id', 'position', 'path', 'thumbnail_path', 'width', 'height'])]
class DesignVersionImage extends Model
{
    public $timestamps = false;

    /**
     * @return BelongsTo<DesignVersion, $this>
     */
    public function designVersion(): BelongsTo
    {
        return $this->belongsTo(DesignVersion::class);
    }
}
