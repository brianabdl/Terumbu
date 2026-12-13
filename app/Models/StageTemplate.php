<?php

namespace App\Models;

use Database\Factories\StageTemplateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A studio's reusable list of stages (STG-002).
 *
 * @property int $id
 * @property int $team_id
 * @property string $name
 * @property Carbon|null $archived_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Team $team
 * @property-read Collection<int, TemplateStage> $stages
 */
#[Fillable(['team_id', 'name', 'archived_at'])]
class StageTemplate extends Model
{
    /** @use HasFactory<StageTemplateFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Team, $this>
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * @return HasMany<TemplateStage, $this>
     */
    public function stages(): HasMany
    {
        return $this->hasMany(TemplateStage::class)->orderBy('position');
    }

    /**
     * Templates offered when creating a project.
     *
     * @param  Builder<StageTemplate>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('archived_at');
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'archived_at' => 'datetime',
        ];
    }
}
