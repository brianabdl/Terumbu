<?php

namespace Database\Factories;

use App\Models\Stage;
use App\Models\StageUpdate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StageUpdate>
 */
class StageUpdateFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'stage_id' => Stage::factory(),
            'user_id' => null,
            'author_name' => fake()->firstName().' (Anggota)',
            'note' => fake()->sentence(),
        ];
    }
}
