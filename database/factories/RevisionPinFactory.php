<?php

namespace Database\Factories;

use App\Enums\ActorType;
use App\Enums\PinStatus;
use App\Models\DesignVersion;
use App\Models\RevisionPin;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RevisionPin>
 */
class RevisionPinFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'design_version_id' => DesignVersion::factory()->inReview(),
            'stage_id' => fn (array $attributes) => (int) DesignVersion::query()->whereKey($attributes['design_version_id'])->value('stage_id'),
            'number' => fn (array $attributes) => RevisionPin::query()->where('stage_id', $attributes['stage_id'])->max('number') + 1,
            'author_type' => ActorType::Client,
            'author_name' => fake()->firstName(),
            'point' => ['type' => 'model', 'position' => '0m 6m 0m', 'normal' => '0m 1m 0m'],
            'camera' => ['type' => 'model', 'orbit' => '0deg 75deg 10m', 'target' => '0m 2m 0m', 'fov' => '30deg'],
            'note' => 'Atap dibuat lebih landai.',
            'status' => PinStatus::Open,
        ];
    }

    public function status(PinStatus $status): static
    {
        return $this->state(fn (array $attributes) => ['status' => $status]);
    }
}
