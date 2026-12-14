<?php

namespace App\Models;

use Database\Factories\StageUpdateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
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
 * @property Carbon|null $happened_on
 * @property Carbon|null $edited_at
 * @property Carbon|null $hidden_at
 * @property string|null $hidden_by_name
 * @property string|null $hidden_reason
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Stage $stage
 */
#[Fillable(['stage_id', 'user_id', 'author_name', 'note', 'happened_on', 'edited_at', 'hidden_at', 'hidden_by_name', 'hidden_reason'])]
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
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'happened_on' => 'date',
            'edited_at' => 'datetime',
            'hidden_at' => 'datetime',
        ];
    }

    public function isHidden(): bool
    {
        return $this->hidden_at !== null;
    }

    /**
     * Updates the client may see: hidden ones are for the studio only
     * (SIT-005).
     *
     * @param  Builder<StageUpdate>  $query
     */
    public function scopeVisibleToClient(Builder $query): void
    {
        $query->whereNull('hidden_at');
    }

    /**
     * Earlier versions of this update, newest first (SIT-004).
     *
     * @return HasMany<StageUpdateEdit, $this>
     */
    public function edits(): HasMany
    {
        return $this->hasMany(StageUpdateEdit::class)->orderByDesc('edited_at')->orderByDesc('id');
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
