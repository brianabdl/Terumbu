<?php

namespace Database\Factories;

use App\Enums\StageKind;
use App\Enums\StageStatus;
use App\Models\Project;
use App\Models\Stage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Stage>
 */
class StageFactory extends Factory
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
            'name' => fake()->words(2, true),
            'kind' => StageKind::Other,
            'requires_approval' => false,
            'revision_allowance' => null,
            'status' => StageStatus::Pending,
        ];
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => StageStatus::Completed,
            'started_at' => now()->subWeek(),
            'completed_at' => now(),
        ]);
    }
}
