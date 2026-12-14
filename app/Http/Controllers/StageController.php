<?php

namespace App\Http\Controllers;

use App\Actions\Stages\AddStageUpdatePhoto;
use App\Actions\Stages\ChangeStageStatus;
use App\Actions\Stages\EditStageUpdate;
use App\Actions\Stages\HideStageUpdate;
use App\Actions\Stages\PostStageUpdate;
use App\Actions\Stages\UpdateProjectStages;
use App\Enums\StageKind;
use App\Http\Requests\SaveStageTemplateRequest;
use App\Http\Requests\Stages\StoreStageUpdateRequest;
use App\Http\Requests\Stages\UpdateProjectStagesRequest;
use App\Models\Project;
use App\Models\Stage;
use App\Models\StageUpdate;
use App\Models\Team;
use App\Support\PrivateFiles;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * A project's stages from the studio side (F03): the plan, the work on each
 * stage, and the notes and photos posted on it. Approving is not here; only
 * the client approves, from the tracker (STG-015).
 */
class StageController extends Controller
{
    public function edit(Team $currentTeam, Project $project): Response
    {
        Gate::authorize('update', $project);

        return Inertia::render('projects/stages', [
            'project' => [
                'id' => $project->id,
                'code' => $project->code,
                'title' => $project->title,
            ],
            'stages' => $project->stages->map(fn (Stage $stage) => [
                'id' => $stage->id,
                'name' => $stage->name,
                'kind' => $stage->kind->value,
                'requiresApproval' => $stage->requires_approval,
                'revisionAllowance' => $stage->revision_allowance,
                'dueDate' => $stage->due_date?->toDateString(),
                'status' => $stage->status->value,
                'statusLabel' => $stage->status->label(),
            ]),
            'kinds' => StageKind::options(),
            'maxStages' => SaveStageTemplateRequest::MAX_STAGES,
            'blockedReason' => $project->stageWorkBlockedReason(),
        ]);
    }

    public function update(UpdateProjectStagesRequest $request, Team $currentTeam, Project $project, UpdateProjectStages $updateStages): RedirectResponse
    {
        Gate::authorize('update', $project);

        $updateStages->handle($project, $request->stages(), $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Rencana tahap disimpan.']);

        return to_route('projects.show', ['current_team' => $currentTeam->slug, 'project' => $project->id]);
    }

    public function start(Request $request, Team $currentTeam, Project $project, Stage $stage, ChangeStageStatus $change): RedirectResponse
    {
        Gate::authorize('workOnStages', $project);

        $change->start($stage, $request->user());

        return $this->done('Tahap dimulai.');
    }

    public function complete(Request $request, Team $currentTeam, Project $project, Stage $stage, ChangeStageStatus $change): RedirectResponse
    {
        Gate::authorize('workOnStages', $project);

        $change->markDone($stage, $request->user());

        return $this->done($project->refresh()->status->isTerminal() ? 'Tahap selesai. Proyek selesai.' : 'Tahap selesai.');
    }

    public function submit(Request $request, Team $currentTeam, Project $project, Stage $stage, ChangeStageStatus $change): RedirectResponse
    {
        Gate::authorize('workOnStages', $project);

        $change->submitForApproval($stage, $request->user());

        return $this->done('Persetujuan klien diminta.');
    }

    public function storeUpdate(StoreStageUpdateRequest $request, Team $currentTeam, Project $project, Stage $stage, PostStageUpdate $postUpdate): RedirectResponse|JsonResponse
    {
        Gate::authorize('workOnStages', $project);

        /** @var array<int, UploadedFile> $photos */
        $photos = $request->file('photos', []);

        $update = $postUpdate->handle(
            $stage,
            $request->user(),
            $request->validated('note'),
            $photos,
            $request->validated('taken_at', []),
            $request->validated('happened_on'),
            $request->validated('photo_count'),
        );

        // The phone composer posts the note first, then each photo alone.
        if ($request->expectsJson()) {
            return response()->json(['id' => $update->id], 201);
        }

        return $this->done('Kabar ditambahkan.');
    }

    public function storePhoto(Request $request, Team $currentTeam, Project $project, Stage $stage, StageUpdate $update, AddStageUpdatePhoto $addPhoto): JsonResponse
    {
        Gate::authorize('workOnStages', $project);
        $this->ensureCanChange($request, $project, $update);

        $input = $request->validate([
            'photo' => ['required', ...PrivateFiles::imageRules()],
            'taken_at' => ['nullable', 'date_format:Y-m-d H:i:s'],
        ], ['photo.required' => 'Pilih foto yang akan dikirim.']);

        $update->setRelation('stage', $stage);
        $photo = $addPhoto->handle($update, $input['photo'], $input['taken_at'] ?? null);

        return response()->json(['id' => $photo->id], 201);
    }

    public function updateUpdate(Request $request, Team $currentTeam, Project $project, Stage $stage, StageUpdate $update, EditStageUpdate $edit): RedirectResponse
    {
        Gate::authorize('workOnStages', $project);
        $this->ensureCanChange($request, $project, $update);

        $input = $request->validate([
            'note' => ['nullable', 'string', 'max:'.StoreStageUpdateRequest::MAX_NOTE],
            'happened_on' => ['required', 'date_format:Y-m-d'],
            'remove_photo_ids' => ['nullable', 'array'],
            'remove_photo_ids.*' => ['integer'],
        ]);

        $edit->handle($update, $input['note'] ?? null, $input['happened_on'], array_map('intval', $input['remove_photo_ids'] ?? []), $request->user());

        return $this->done('Kabar diubah.');
    }

    public function hide(Request $request, Team $currentTeam, Project $project, Stage $stage, StageUpdate $update, HideStageUpdate $hide): RedirectResponse
    {
        Gate::authorize('moderateSiteUpdates', $project);

        $input = $request->validate(
            ['reason' => ['required', 'string', 'max:500']],
            ['reason.required' => 'Tulis alasan menyembunyikan kabar ini.'],
        );

        $hide->handle($update, $input['reason'], $request->user());

        return $this->done('Kabar disembunyikan dari klien.');
    }

    /**
     * Editing is for whoever posted the update and for owners and admins
     * (03); a hidden update is left alone.
     */
    private function ensureCanChange(Request $request, Project $project, StageUpdate $update): void
    {
        $user = $request->user();

        abort_unless($update->user_id === $user->id || $user->can('moderateSiteUpdates', $project), 403);
        abort_if($update->isHidden(), 403);
    }

    private function done(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }
}
