<?php

namespace App\Http\Controllers;

use App\Actions\Designs\ChangeRevisionAllowance;
use App\Actions\Designs\PublishDesignVersion;
use App\Actions\Designs\UploadDesignVersion;
use App\Enums\DesignVersionStatus;
use App\Enums\ProjectStatus;
use App\Enums\ShareTemplate;
use App\Enums\StageKind;
use App\Http\Requests\Designs\PublishDesignVersionRequest;
use App\Http\Requests\Designs\StoreDesignVersionRequest;
use App\Models\DesignVersion;
use App\Models\Project;
use App\Models\RevisionPin;
use App\Models\Stage;
use App\Models\Team;
use App\Support\PrivateFiles;
use App\Support\RevisionRounds;
use App\Support\ShareMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The studio's design review page for one design stage (F04): its versions,
 * drafts to upload, preview and publish, and the share message for the
 * version in review.
 */
class DesignVersionController extends Controller
{
    public function index(Request $request, Team $currentTeam, Project $project, Stage $stage): Response
    {
        Gate::authorize('view', $project);
        abort_unless($stage->kind === StageKind::Design, 404);

        $project->load(['client', 'team']);
        $stage->setRelation('project', $project);
        $versions = $stage->designVersions()->with('images')->get();
        $inReview = $versions->firstWhere('status', DesignVersionStatus::InReview);

        // A team member has now seen the client's pins here (DSH-001).
        $stage->revisionPins()->where('is_internal', false)->whereNull('seen_at')->update(['seen_at' => now()]);

        return Inertia::render('projects/design', [
            'project' => ['id' => $project->id, 'code' => $project->code, 'title' => $project->title, 'status' => $project->status->value],
            'stage' => [
                'id' => $stage->id,
                'name' => $stage->name,
                'status' => $stage->status->value,
                'statusLabel' => $stage->status->label(),
                'revisionAllowance' => $stage->revision_allowance,
            ],
            'rounds' => RevisionRounds::for($stage),
            'impact' => RevisionRounds::impact($stage),
            'canManageRevisions' => $request->user()->can('manageRevisions', $project),
            'versions' => $versions->map(fn (DesignVersion $version) => $version->toViewer())->values(),
            'selectedId' => $request->integer('versi') ?: ($inReview ?? $versions->first())?->getKey(),
            'pins' => $stage->revisionPins()->with(['designVersion', 'answeredIn', 'messages'])->get()
                ->map(fn (RevisionPin $pin) => $pin->toListItem())->values(),
            'canPin' => $inReview !== null && $project->status === ProjectStatus::Active,
            'hasPublished' => $versions->contains(fn (DesignVersion $version) => $version->number !== null),
            'canWork' => $request->user()->can('workOnStages', $project),
            'maxImages' => DesignVersion::MAX_IMAGES,
            'share' => $inReview === null ? null : [
                'number' => ltrim($project->client->whatsapp_number, '+'),
                'message' => [
                    'key' => "version_published:{$inReview->id}",
                    'template' => ShareTemplate::VersionPublished->value,
                    'stageId' => $stage->id,
                    'label' => 'Kirim ke klien',
                    'text' => ShareMessage::text(ShareTemplate::VersionPublished, $project, [
                        'stage' => $stage->name,
                        'n' => (int) $inReview->number,
                        'note' => $inReview->change_note ?? 'versi pertama',
                    ]),
                ],
            ],
        ]);
    }

    public function allowance(Request $request, Team $currentTeam, Project $project, Stage $stage, ChangeRevisionAllowance $change): RedirectResponse
    {
        Gate::authorize('manageRevisions', $project);
        abort_unless($stage->kind === StageKind::Design, 404);

        $input = $request->validate([
            'allowance' => ['required', 'integer', 'min:0', 'max:10'],
            'reason' => ['required', 'string', 'max:500'],
        ], ['reason.required' => 'Tulis alasannya. Klien akan membacanya di riwayat proyek.']);

        $change->handle($stage, (int) $input['allowance'], $input['reason'], $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Jatah revisi diubah.']);

        return back();
    }

    public function store(StoreDesignVersionRequest $request, Team $currentTeam, Project $project, Stage $stage, UploadDesignVersion $upload): RedirectResponse
    {
        Gate::authorize('workOnStages', $project);
        $stage->setRelation('project', $project);

        /** @var array{kind: string, model?: UploadedFile, poster?: UploadedFile|null, images?: array<int, UploadedFile>} $input */
        $input = [
            'kind' => $request->string('kind')->toString(),
            ...array_filter([
                'model' => $request->file('model'),
                'poster' => $request->file('poster'),
                'images' => $request->file('images'),
            ]),
        ];

        $version = $upload->handle($stage, $request->user(), $input);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Draf desain diunggah. Periksa dulu sebelum dikirim ke klien.']);

        return to_route('stages.design', ['current_team' => $currentTeam->slug, 'project' => $project->id, 'stage' => $stage->id, 'versi' => $version->id]);
    }

    public function publish(PublishDesignVersionRequest $request, Team $currentTeam, Project $project, Stage $stage, DesignVersion $designVersion, PublishDesignVersion $publish): RedirectResponse
    {
        Gate::authorize('workOnStages', $project);

        $publish->handle($designVersion, $request->user(), $request->validated('change_note'));

        Inertia::flash('toast', ['type' => 'success', 'message' => "Versi {$designVersion->number} dikirim ke klien."]);

        return to_route('stages.design', ['current_team' => $currentTeam->slug, 'project' => $project->id, 'stage' => $stage->id]);
    }

    /**
     * Drafts can be deleted; published versions are permanent (DRV-003).
     */
    public function destroy(Team $currentTeam, Project $project, Stage $stage, DesignVersion $designVersion): RedirectResponse
    {
        Gate::authorize('workOnStages', $project);

        if ($designVersion->status !== DesignVersionStatus::Draft) {
            throw ValidationException::withMessages(['version' => 'Versi yang sudah dikirim ke klien tidak bisa dihapus.']);
        }

        $paths = $designVersion->load('images')->filePaths();

        DB::transaction(fn () => $designVersion->delete());
        Storage::disk(PrivateFiles::DISK)->delete($paths);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Draf dihapus.']);

        return to_route('stages.design', ['current_team' => $currentTeam->slug, 'project' => $project->id, 'stage' => $stage->id]);
    }
}
