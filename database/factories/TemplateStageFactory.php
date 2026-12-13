<?php

namespace Database\Factories;

use App\Enums\StageKind;
use App\Models\StageTemplate;
use App\Models\TemplateStage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TemplateStage>
 */
class TemplateStageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'stage_template_id' => StageTemplate::factory(),
            'position' => 1,
            'name' => fake()->words(2, true),
            'kind' => StageKind::Other,
            'requires_approval' => false,
            'revision_allowance' => null,
        ];
    }
}
