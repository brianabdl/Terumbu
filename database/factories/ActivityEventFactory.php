<?php

namespace Database\Factories;

use App\Enums\ActivityType;
use App\Enums\ActorType;
use App\Models\ActivityEvent;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ActivityEvent>
 */
class ActivityEventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $type = ActivityType::ProjectCreated;

        return [
            'project_id' => Project::factory(),
            'type' => $type,
            'category' => $type->category(),
            'client_visible' => $type->isClientVisible(),
            'actor_type' => ActorType::System,
            'actor_id' => null,
            'actor_name' => 'Sistem',
            'data' => ['title' => 'Rumah tinggal Cempaka'],
            'occurred_at' => now(),
        ];
    }
}
