<?php

namespace App\Http\Controllers;

use App\Actions\Stages\ChangeStageStatus;
use App\Http\Requests\Tracker\StageDecisionRequest;
use App\Models\Stage;
use App\Models\TrackerSession;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * The client's answers on a stage from the tracker: approve it, or send it
 * back with a note (STG-011 to STG-015). Only a client session reaches
 * here; EnsureTrackerSession refuses everyone else.
 */
class TrackerStageController extends Controller
{
    public function approve(StageDecisionRequest $request, string $code, int $stage, ChangeStageStatus $change): RedirectResponse
    {
        $session = $this->session($request);

        $change->approve(
            $this->stage($session, $stage),
            $session->client,
            $request->string('statement')->toString(),
            (string) $request->ip(),
            $request->userAgent(),
        );

        return $this->done($session, 'Tahap disetujui');
    }

    public function revision(StageDecisionRequest $request, string $code, int $stage, ChangeStageStatus $change): RedirectResponse
    {
        $session = $this->session($request);

        $change->requestRevision(
            $this->stage($session, $stage),
            $session->client,
            $request->string('statement')->toString(),
            $request->string('note')->trim()->toString(),
        );

        return $this->done($session, 'Permintaan revisi dikirim');
    }

    private function session(StageDecisionRequest $request): TrackerSession
    {
        /** @var TrackerSession */
        return $request->attributes->get('trackerSession');
    }

    /**
     * Only a stage of the session's own project (NFR-SEC-002).
     */
    private function stage(TrackerSession $session, int $stageId): Stage
    {
        return $session->project->stages()->findOrFail($stageId);
    }

    private function done(TrackerSession $session, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return to_route('tracker.show', ['code' => $session->project->code]);
    }
}
