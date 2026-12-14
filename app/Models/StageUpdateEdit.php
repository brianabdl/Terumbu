<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One edit of a stage update: who, when and what it said before (SIT-004).
 *
 * @property int $id
 * @property int $stage_update_id
 * @property string $editor_name
 * @property string|null $previous_note
 * @property Carbon|null $previous_happened_on
 * @property int $photos_removed
 * @property Carbon $edited_at
 */
#[Fillable(['stage_update_id', 'editor_name', 'previous_note', 'previous_happened_on', 'photos_removed', 'edited_at'])]
class StageUpdateEdit extends Model
{
    public $timestamps = false;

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
            'previous_happened_on' => 'date',
            'edited_at' => 'datetime',
        ];
    }
}
