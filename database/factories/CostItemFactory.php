<?php

namespace Database\Factories;

use App\Enums\CostCategory;
use App\Models\CostItem;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CostItem>
 */
class CostItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'position' => 1,
            'category' => CostCategory::Structure,
            'description' => 'Pondasi dan sloof',
            'estimated_amount' => 100_000_000,
            'actual_amount' => null,
        ];
    }
}
