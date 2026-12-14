<?php

namespace App\Models;

use App\Enums\CostCategory;
use Database\Factories\CostItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One work item of a project's cost estimate (F07).
 *
 * @property int $id
 * @property int $project_id
 * @property int $position
 * @property CostCategory $category
 * @property string $description
 * @property int $estimated_amount
 * @property int|null $actual_amount
 */
#[Fillable(['project_id', 'position', 'category', 'description', 'estimated_amount', 'actual_amount'])]
class CostItem extends Model
{
    /** @use HasFactory<CostItemFactory> */
    use HasFactory;

    /**
     * Actual minus estimate, only where an actual is set (CST-003).
     */
    public function variance(): ?int
    {
        return $this->actual_amount === null ? null : $this->actual_amount - $this->estimated_amount;
    }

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
            'category' => CostCategory::class,
            'estimated_amount' => 'integer',
            'actual_amount' => 'integer',
        ];
    }
}
