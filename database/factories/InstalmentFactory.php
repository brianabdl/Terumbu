<?php

namespace Database\Factories;

use App\Enums\InstalmentKind;
use App\Models\Instalment;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Instalment>
 */
class InstalmentFactory extends Factory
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
            'label' => 'Uang muka',
            'amount' => 100_000_000,
            'stage_id' => null,
            'term_days' => 7,
            'kind' => InstalmentKind::Planned,
        ];
    }
}
