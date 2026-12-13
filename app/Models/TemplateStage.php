<?php

namespace App\Models;

use App\Enums\StageKind;
use Database\Factories\TemplateStageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One stage of a template.
 *
 * @property int $id
 * @property int $stage_template_id
 * @property int $position
 * @property string $name
 * @property StageKind $kind
 * @property bool $requires_approval
 * @property int|null $revision_allowance
 * @property-read StageTemplate $template
 */
#[Fillable(['stage_template_id', 'position', 'name', 'kind', 'requires_approval', 'revision_allowance'])]
class TemplateStage extends Model
{
    /** @use HasFactory<TemplateStageFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<StageTemplate, $this>
     */
    public function template(): BelongsTo
    {
        return $this->belongsTo(StageTemplate::class, 'stage_template_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => StageKind::class,
            'requires_approval' => 'boolean',
            'revision_allowance' => 'integer',
        ];
    }
}
