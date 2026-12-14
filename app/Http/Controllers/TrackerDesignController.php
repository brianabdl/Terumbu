<?php

namespace App\Http\Controllers;

use App\Enums\DesignVersionStatus;
use App\Enums\ProjectStatus;
use App\Enums\StageKind;
use App\Enums\StageStatus;
use App\Models\DesignVersion;
use App\Models\RevisionPin;
use App\Models\TrackerSession;
use App\Support\RevisionRounds;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The client's design review for one design stage (F04): the version in
 * review, earlier versions read-only, never drafts (DRV-003, DRV-009).
 */
class TrackerDesignController extends Controller
{
    public function show(Request $request, string $code, int $stage): Response
    {
        /** @var TrackerSession $session */
        $session = $request->attributes->get('trackerSession');
        $project = $session->project;
        $designStage = $project->stages()->where('kind', StageKind::Design)->findOrFail($stage);
        $designStage->setRelation('project', $project);

        $versions = $designStage->designVersions()
            ->where('status', '!=', DesignVersionStatus::Draft)
            ->with('images')
            ->get();
        $inReview = $versions->firstWhere('status', DesignVersionStatus::InReview);
        $canDecide = $project->status === ProjectStatus::Active
            && $inReview !== null
            && in_array($designStage->status, [StageStatus::AwaitingApproval, StageStatus::InProgress], true);

        return Inertia::render('tracker/design', [
            'studio' => ['name' => $project->team->name, 'logoUrl' => $project->team->logoUrl()],
            'project' => ['code' => $project->code, 'title' => $project->title, 'status' => $project->status->value],
            'stage' => [
                'id' => $designStage->id,
                'name' => $designStage->name,
                'status' => $designStage->status->value,
                'statusLabel' => $designStage->status->label(),
            ],
            'versions' => $versions->map(fn (DesignVersion $version) => $version->toViewer())->values(),
            'selectedId' => $request->integer('versi') ?: ($inReview ?? $versions->first())?->getKey(),
            'approvalStatement' => $canDecide ? $designStage->approvalStatement() : null,
            'canPin' => $canDecide,
            'rounds' => RevisionRounds::for($designStage),
            'pins' => $designStage->revisionPins()->visibleToClient()->with(['designVersion', 'answeredIn', 'messages'])->get()
                ->map(fn (RevisionPin $pin) => [...$pin->toListItem(), 'isOwn' => $pin->client_id === $session->client_id])->values(),
        ]);
    }
}
