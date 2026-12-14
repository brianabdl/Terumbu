<?php

namespace App\Models;

use App\Enums\DesignVersionStatus;
use App\Enums\StageKind;
use App\Enums\StageStatus;
use App\Support\Wib;
use Database\Factories\StageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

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
 * @property-read Approval|null $approval
 * @property-read DesignVersion|null $inReviewVersion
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
     * Not completed and past its due date in WIB (STG-005).
     */
    public function isOverdue(): bool
    {
        return $this->status !== StageStatus::Completed
            && $this->due_date !== null
            && $this->due_date->lt(Wib::today());
    }

    /**
     * The first earlier approval-gated stage that is not completed yet, which
     * keeps this stage from starting (STG-006). Later stages and non-gated
     * stages never hold it back.
     *
     * @param  Collection<int, Stage>  $stages  All stages of the project.
     */
    public function blockingGateIn(Collection $stages): ?Stage
    {
        return $stages
            ->sortBy('position')
            ->first(fn (Stage $stage) => $stage->position < $this->position
                && $stage->requires_approval
                && $stage->status !== StageStatus::Completed);
    }

    /**
     * What the client confirms when approving (STG-011). It is stored with
     * the approval as text, so later renames never change what was agreed.
     */
    public function approvalStatement(): string
    {
        $version = $this->kind === StageKind::Design ? $this->inReviewVersion : null;
        $subject = $version === null ? $this->name : "{$this->name} versi {$version->number}";

        return "Saya menyetujui {$subject} untuk proyek {$this->project->title}.";
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * The client's approval, once given (STG-012).
     *
     * @return HasOne<Approval, $this>
     */
    public function approval(): HasOne
    {
        return $this->hasOne(Approval::class);
    }

    /**
     * Design versions, newest first (F04).
     *
     * @return HasMany<DesignVersion, $this>
     */
    public function designVersions(): HasMany
    {
        return $this->hasMany(DesignVersion::class)->latest('id');
    }

    /**
     * The planned instalment this stage triggers, if any (PAY-004).
     *
     * @return HasOne<Instalment, $this>
     */
    public function instalment(): HasOne
    {
        return $this->hasOne(Instalment::class)->whereNull('cancelled_at');
    }

    /**
     * Revision pins on any version of this stage, numbered per stage.
     *
     * @return HasMany<RevisionPin, $this>
     */
    public function revisionPins(): HasMany
    {
        return $this->hasMany(RevisionPin::class)->orderBy('number');
    }

    /**
     * The one version the client is reviewing, if any (02 §3.3).
     *
     * @return HasOne<DesignVersion, $this>
     */
    public function inReviewVersion(): HasOne
    {
        return $this->hasOne(DesignVersion::class)->where('status', DesignVersionStatus::InReview);
    }

    /**
     * Notes and photos posted on this stage, newest first (STG-016).
     *
     * @return HasMany<StageUpdate, $this>
     */
    public function updates(): HasMany
    {
        return $this->hasMany(StageUpdate::class)->orderByDesc('happened_on')->orderByDesc('id');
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
