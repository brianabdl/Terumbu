<?php

namespace Database\Factories;

use App\Enums\DesignVersionKind;
use App\Enums\DesignVersionStatus;
use App\Enums\StageKind;
use App\Models\DesignVersion;
use App\Models\Stage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DesignVersion>
 */
class DesignVersionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'stage_id' => Stage::factory()->state(['kind' => StageKind::Design, 'requires_approval' => true]),
            'number' => null,
            'kind' => DesignVersionKind::Model,
            'status' => DesignVersionStatus::Draft,
            'model_path' => 'projects/1/designs/model.glb',
            'model_size' => 1024,
            'author_name' => fake()->firstName().' (Anggota)',
        ];
    }

    public function inReview(int $number = 1): static
    {
        return $this->state(fn (array $attributes) => [
            'number' => $number,
            'status' => DesignVersionStatus::InReview,
            'published_at' => now(),
        ]);
    }
}
