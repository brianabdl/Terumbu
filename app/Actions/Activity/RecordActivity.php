<?php

namespace App\Actions\Activity;

use App\Enums\ActivityType;
use App\Enums\ActorType;
use App\Models\ActivityEvent;
use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Writes one event to a project's history (ACT-001, ACT-002). The actor's
 * name is stored with the event, so the record still reads correctly after
 * people leave or rename themselves (F13 §6).
 */
class RecordActivity
{
    /**
     * @param  array<string, mixed>  $data  What the sentence needs, captured now.
     * @param  User|Client|null  $actor  Null when the system acts (ACT-008).
     * @param  bool|null  $clientVisible  Overrides the type's visibility for events that depend on their
     *                                    subject, such as internal pins (DRV-013).
     */
    public function handle(
        Project $project,
        ActivityType $type,
        array $data = [],
        ?Model $subject = null,
        User|Client|null $actor = null,
        ?bool $clientVisible = null,
    ): ActivityEvent {
        return ActivityEvent::create([
            'project_id' => $project->id,
            'type' => $type,
            'category' => $type->category(),
            'client_visible' => $clientVisible ?? $type->isClientVisible(),
            'actor_type' => $this->actorType($actor),
            'actor_id' => $actor?->id,
            'actor_name' => $this->actorName($project, $actor),
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'data' => $data,
            'occurred_at' => now(),
        ]);
    }

    private function actorType(User|Client|null $actor): ActorType
    {
        return match (true) {
            $actor instanceof User => ActorType::Member,
            $actor instanceof Client => ActorType::Client,
            default => ActorType::System,
        };
    }

    /**
     * Team members appear by first name and role, never by email; clients by
     * their name; the system as *Sistem*. Other records that show who did
     * something (stage updates) use the same name.
     */
    public function actorName(Project $project, User|Client|null $actor): string
    {
        if ($actor instanceof User) {
            $firstName = strtok($actor->name, ' ') ?: $actor->name;
            $role = $actor->teamRole($project->team);

            return $role === null ? $firstName : "{$firstName} ({$role->label()})";
        }

        return $actor === null ? 'Sistem' : $actor->name;
    }
}
