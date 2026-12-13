<?php

namespace App\Actions\Projects;

use App\Actions\Activity\RecordActivity;
use App\Enums\ActivityType;
use App\Enums\ProjectStatus;
use App\Models\Client;
use App\Models\Project;
use App\Models\StageTemplate;
use App\Models\Team;
use App\Models\TemplateStage;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Creates a project for a new or returning client and copies the chosen
 * template's stages into it (PRJ-001, PRJ-004).
 */
class CreateProject
{
    public function __construct(private RecordActivity $recordActivity)
    {
        //
    }

    /**
     * @param  array{client_id?: int|null, client_name?: string|null, client_whatsapp?: string|null, title: string, type: string, address: string, city: string, value: int, start_date: string, target_date: string, stage_template_id: int}  $input
     */
    public function handle(Team $studio, User $creator, array $input): Project
    {
        return DB::transaction(function () use ($studio, $creator, $input) {
            $client = isset($input['client_id'])
                ? $studio->clients()->findOrFail($input['client_id'])
                : $this->newClient($studio, (string) ($input['client_name'] ?? ''), (string) ($input['client_whatsapp'] ?? ''));

            $project = $studio->projects()->create([
                'client_id' => $client->id,
                'title' => $input['title'],
                'type' => $input['type'],
                'address' => $input['address'],
                'city' => $input['city'],
                'value' => $input['value'],
                'start_date' => $input['start_date'],
                'target_date' => $input['target_date'],
                'status' => ProjectStatus::Active,
            ]);

            /** @var StageTemplate $template */
            $template = $studio->stageTemplates()->active()->findOrFail($input['stage_template_id']);

            $template->stages->each(fn (TemplateStage $stage) => $project->stages()->create([
                'position' => $stage->position,
                'name' => $stage->name,
                'kind' => $stage->kind,
                'requires_approval' => $stage->requires_approval,
                'revision_allowance' => $stage->revision_allowance,
            ]));

            $this->recordActivity->handle($project, ActivityType::ProjectCreated, ['title' => $project->title], $project, $creator);

            return $project;
        });
    }

    /**
     * The studio confirmed the client agreed to be registered (PRJ-006).
     */
    private function newClient(Team $studio, string $name, string $whatsappNumber): Client
    {
        return $studio->clients()->create([
            'name' => $name,
            'whatsapp_number' => $whatsappNumber,
            'consented_at' => now(),
        ]);
    }
}
