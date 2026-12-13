<?php

namespace Database\Factories;

use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use App\Models\Client;
use App\Models\Project;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = fake()->dateTimeBetween('-3 months', 'now');

        return [
            'team_id' => Team::factory(),
            'client_id' => fn (array $attributes) => Client::factory()->create(['team_id' => $attributes['team_id']]),
            'title' => 'Rumah tinggal '.fake()->lastName(),
            'type' => ProjectType::NewHouse,
            'address' => fake()->streetAddress(),
            'city' => fake()->city(),
            'value' => fake()->numberBetween(300, 2000) * 1_000_000,
            'start_date' => $start,
            'target_date' => fake()->dateTimeBetween('+2 months', '+12 months'),
            'status' => ProjectStatus::Active,
        ];
    }

    /**
     * The project is owned by the given studio, with a client of that studio.
     */
    public function forStudio(Team $studio): static
    {
        return $this->state(fn (array $attributes) => [
            'team_id' => $studio->id,
        ]);
    }
}
