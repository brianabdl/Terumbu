<?php

namespace App\Http\Controllers;

use App\Actions\Templates\SaveStageTemplate;
use App\Enums\StageKind;
use App\Enums\TeamPermission;
use App\Http\Requests\SaveStageTemplateRequest;
use App\Models\StageTemplate;
use App\Models\Team;
use App\Models\TemplateStage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * *Template*: the studio's reusable stage lists (STG-001 to STG-003).
 */
class StageTemplateController extends Controller
{
    public function index(Request $request, Team $currentTeam): Response
    {
        Gate::authorize('viewAny', [StageTemplate::class, $currentTeam]);

        $templates = $currentTeam->stageTemplates()
            ->withCount('stages')
            ->orderByRaw('archived_at is not null')
            ->orderBy('name')
            ->get()
            ->map(fn (StageTemplate $template) => [
                'id' => $template->id,
                'name' => $template->name,
                'stageCount' => $template->stages_count,
                'isArchived' => $template->isArchived(),
            ]);

        return Inertia::render('templates/index', [
            'templates' => $templates,
            'canManage' => $request->user()->hasTeamPermission($currentTeam, TeamPermission::ManageTemplates),
        ]);
    }

    public function create(Team $currentTeam): Response
    {
        Gate::authorize('create', [StageTemplate::class, $currentTeam]);

        return Inertia::render('templates/edit', [
            'template' => null,
            'kinds' => StageKind::options(),
            'canManage' => true,
        ]);
    }

    public function store(SaveStageTemplateRequest $request, Team $currentTeam, SaveStageTemplate $saveStageTemplate): RedirectResponse
    {
        Gate::authorize('create', [StageTemplate::class, $currentTeam]);

        $saveStageTemplate->handle($currentTeam, $request->validated('name'), $request->stages());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Template disimpan.']);

        return to_route('templates.index', ['current_team' => $currentTeam->slug]);
    }

    public function edit(Request $request, Team $currentTeam, StageTemplate $stageTemplate): Response
    {
        return Inertia::render('templates/edit', [
            'template' => [
                'id' => $stageTemplate->id,
                'name' => $stageTemplate->name,
                'isArchived' => $stageTemplate->isArchived(),
                'stages' => $stageTemplate->stages->map(fn (TemplateStage $stage) => [
                    'id' => $stage->id,
                    'name' => $stage->name,
                    'kind' => $stage->kind->value,
                    'requiresApproval' => $stage->requires_approval,
                    'revisionAllowance' => $stage->revision_allowance,
                ]),
            ],
            'kinds' => StageKind::options(),
            'canManage' => $request->user()->can('update', $stageTemplate),
        ]);
    }

    public function update(SaveStageTemplateRequest $request, Team $currentTeam, StageTemplate $stageTemplate, SaveStageTemplate $saveStageTemplate): RedirectResponse
    {
        Gate::authorize('update', $stageTemplate);

        $saveStageTemplate->handle($currentTeam, $request->validated('name'), $request->stages(), $stageTemplate);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Template disimpan.']);

        return to_route('templates.index', ['current_team' => $currentTeam->slug]);
    }

    /**
     * Copy a template under a new name, then open the copy to edit.
     */
    public function duplicate(Team $currentTeam, StageTemplate $stageTemplate, SaveStageTemplate $saveStageTemplate): RedirectResponse
    {
        Gate::authorize('update', $stageTemplate);

        $copy = $saveStageTemplate->handle(
            $currentTeam,
            mb_substr("Salinan {$stageTemplate->name}", 0, 100),
            $stageTemplate->stages->map(fn (TemplateStage $stage) => [
                'name' => $stage->name,
                'kind' => $stage->kind->value,
                'requires_approval' => $stage->requires_approval,
                'revision_allowance' => $stage->revision_allowance,
            ])->all(),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Template diduplikat.']);

        return to_route('templates.edit', ['current_team' => $currentTeam->slug, 'stageTemplate' => $copy->id]);
    }

    /**
     * Hide a template from new projects, keeping at least one to choose from.
     */
    public function archive(Team $currentTeam, StageTemplate $stageTemplate): RedirectResponse
    {
        Gate::authorize('update', $stageTemplate);

        $otherActiveTemplates = $currentTeam->stageTemplates()
            ->active()
            ->whereKeyNot($stageTemplate->id)
            ->exists();

        if (! $otherActiveTemplates) {
            throw ValidationException::withMessages([
                'template' => 'Simpan minimal satu template aktif supaya proyek baru bisa dibuat.',
            ]);
        }

        $stageTemplate->update(['archived_at' => now()]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Template diarsipkan.']);

        return to_route('templates.index', ['current_team' => $currentTeam->slug]);
    }

    public function restore(Team $currentTeam, StageTemplate $stageTemplate): RedirectResponse
    {
        Gate::authorize('update', $stageTemplate);

        $stageTemplate->update(['archived_at' => null]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Template dipakai lagi.']);

        return to_route('templates.index', ['current_team' => $currentTeam->slug]);
    }
}
