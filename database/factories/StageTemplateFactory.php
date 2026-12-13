<?php

namespace Database\Factories;

use App\Models\StageTemplate;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StageTemplate>
 */
class StageTemplateFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'name' => 'Template '.fake()->word(),
            'archived_at' => null,
        ];
    }
}
