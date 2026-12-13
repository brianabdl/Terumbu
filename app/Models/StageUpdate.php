<?php

namespace App\Models;

use Database\Factories\StageUpdateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A note and photos a team member posts on a stage, shown to the client
 * (STG-016, STG-017). The author's name is kept as it was when posted.
 *
 * @property int $id
 * @property int $stage_id
 * @property int|null $user_id
 * @property string $author_name
 * @property string|null $note
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Stage $stage
 */
#[Fillable(['stage_id', 'user_id', 'author_name', 'note'])]
class StageUpdate extends Model
{
    /** @use HasFactory<StageUpdateFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Stage, $this>
     */
    public function stage(): BelongsTo
    {
        return $this->belongsTo(Stage::class);
    }

    /**
     * The update's photos in the order they were added.
     *
     * @return HasMany<StageUpdatePhoto, $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(StageUpdatePhoto::class)->orderBy('position');
    }
}
