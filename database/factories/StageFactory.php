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

    /**
     * The client must approve it before later gated work starts.
     */
    public function gated(): static
    {
        return $this->state(fn (array $attributes) => ['requires_approval' => true]);
    }

    public function inProgress(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => StageStatus::InProgress,
            'started_at' => now()->subDay(),
        ]);
    }

    public function awaitingApproval(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => StageStatus::AwaitingApproval,
            'requires_approval' => true,
            'started_at' => now()->subDay(),
        ]);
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
