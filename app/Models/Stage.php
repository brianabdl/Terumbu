<?php

namespace App\Models;

use App\Enums\StageKind;
use App\Enums\StageStatus;
use Database\Factories\StageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One step of a project (F03).
 *
 * @property int $id
 * @property int $project_id
 * @property int $position
 * @property string $name
 * @property StageKind $kind
 * @property bool $requires_approval
 * @property int|null $revision_allowance
 * @property StageStatus $status
 * @property Carbon|null $due_date
 * @property Carbon|null $started_at
 * @property Carbon|null $completed_at
 * @property-read Project $project
 */
#[Fillable([
    'project_id', 'position', 'name', 'kind', 'requires_approval', 'revision_allowance',
    'status', 'due_date', 'started_at', 'completed_at',
])]
class Stage extends Model
{
    /** @use HasFactory<StageFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => StageKind::class,
            'status' => StageStatus::class,
            'requires_approval' => 'boolean',
            'revision_allowance' => 'integer',
            'due_date' => 'date',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }
}
