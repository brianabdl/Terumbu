<?php

namespace App\Models;

use App\Enums\ActivityCategory;
use App\Enums\ActivityType;
use App\Enums\ActorType;
use Database\Factories\ActivityEventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * One entry in a project's history. Written once by RecordActivity and never
 * changed or removed (ACT-003, NFR-SEC-009).
 *
 * @property int $id
 * @property int $project_id
 * @property ActivityType $type
 * @property ActivityCategory $category
 * @property bool $client_visible
 * @property ActorType $actor_type
 * @property int|null $actor_id
 * @property string $actor_name
 * @property string|null $subject_type
 * @property int|null $subject_id
 * @property array<string, mixed> $data
 * @property Carbon $occurred_at
 * @property-read Project $project
 */
#[Fillable([
    'project_id', 'type', 'category', 'client_visible', 'actor_type', 'actor_id',
    'actor_name', 'subject_type', 'subject_id', 'data', 'occurred_at',
])]
class ActivityEvent extends Model
{
    /** @use HasFactory<ActivityEventFactory> */
    use HasFactory;

    public $timestamps = false;

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Activity events are append-only.'));
        static::deleting(fn () => throw new LogicException('Activity events are append-only.'));
    }

    /**
     * The event as an Indonesian sentence from its own snapshot (ACT-004).
     */
    public function sentence(): string
    {
        return $this->type->sentence($this->actor_name, $this->data);
    }

    /**
     * The shape the history timeline renders.
     *
     * @return array{id: int, type: string, category: string, sentence: string, occurredAt: string}
     */
    public function toTimelineItem(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'category' => $this->category->value,
            'sentence' => $this->sentence(),
            'occurredAt' => $this->occurred_at->toIso8601String(),
        ];
    }

    /**
     * Only the events a client may see (ACT-005).
     *
     * @param  Builder<ActivityEvent>  $query
     */
    public function scopeClientVisible(Builder $query): void
    {
        $query->where('client_visible', true);
    }

    /**
     * Newest first, as every history list shows them (ACT-006).
     *
     * @param  Builder<ActivityEvent>  $query
     */
    public function scopeNewestFirst(Builder $query): void
    {
        $query->orderByDesc('occurred_at')->orderByDesc('id');
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ActivityType::class,
            'category' => ActivityCategory::class,
            'client_visible' => 'boolean',
            'actor_type' => ActorType::class,
            'data' => 'array',
            'occurred_at' => 'datetime',
        ];
    }
}
