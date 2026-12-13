<?php

namespace App\Actions\Templates;

use App\Enums\StageKind;
use App\Models\StageTemplate;
use App\Models\Team;
use Illuminate\Support\Facades\DB;

/**
 * Creates or replaces a template with its ordered stages (STG-002). Stages
 * are rewritten whole: projects copy them, so nothing points at these rows.
 */
class SaveStageTemplate
{
    /**
     * @param  array<int, array{name: string, kind: string, requires_approval?: bool, revision_allowance?: int|null}>  $stages
     */
    public function handle(Team $team, string $name, array $stages, ?StageTemplate $template = null): StageTemplate
    {
        return DB::transaction(function () use ($team, $name, $stages, $template) {
            $template ??= new StageTemplate(['team_id' => $team->id]);
            $template->name = $name;
            $template->save();

            $template->stages()->delete();

            foreach (array_values($stages) as $index => $stage) {
                $kind = StageKind::from($stage['kind']);

                $template->stages()->create([
                    'position' => $index + 1,
                    'name' => $stage['name'],
                    'kind' => $kind,
                    'requires_approval' => (bool) ($stage['requires_approval'] ?? false),
                    'revision_allowance' => $kind === StageKind::Design ? (int) ($stage['revision_allowance'] ?? 0) : null,
                ]);
            }

            return $template->load('stages');
        });
    }
}
