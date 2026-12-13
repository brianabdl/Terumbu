<?php

namespace App\Http\Controllers;

use App\Actions\Tracker\OpenTracker;
use App\Enums\StageStatus;
use App\Http\Requests\Tracker\OpenTrackerRequest;
use App\Models\Project;
use App\Models\TrackerSession;
use App\Support\WhatsApp;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

/**
 * *Lacak proyek*: the client's way in, without an account (F09). The
 * tracker home is filled in by S10; this step lets the client in, keeps
 * them in for 30 days, switches between their projects and signs out.
 */
class TrackerController extends Controller
{
    public function entry(Request $request): Response
    {
        $code = Project::normalizeCode($request->string('kode')->toString());

        return Inertia::render('tracker/entry', [
            'code' => $code ?? '',
            'notice' => $request->session()->get('trackerNotice'),
            'deviceProjects' => $this->deviceProjects($request),
        ]);
    }

    public function open(OpenTrackerRequest $request, OpenTracker $openTracker): RedirectResponse
    {
        [$session, $token] = $openTracker->handle(
            $request->string('code')->toString(),
            $request->string('whatsapp')->toString(),
            (string) $request->ip(),
        );

        return to_route('tracker.show', ['code' => $session->project->code])
            ->withCookie(TrackerSession::cookieFor($request, [...TrackerSession::tokensOf($request), $token]));
    }

    public function show(Request $request): Response
    {
        /** @var TrackerSession $session */
        $session = $request->attributes->get('trackerSession');
        $project = $session->project->loadCount([
            'stages',
            'stages as completed_stages_count' => fn (Builder $query) => $query->where('status', StageStatus::Completed),
        ]);

        return Inertia::render('tracker/show', [
            'studio' => [
                'name' => $project->team->name,
                'logoUrl' => $project->team->logoUrl(),
            ],
            'project' => [
                'code' => $project->code,
                'title' => $project->title,
                'status' => $project->status->value,
                'statusReason' => $project->status_reason,
                'progress' => $project->progress(),
            ],
            'client' => [
                'name' => $session->client->name,
                'whatsapp' => WhatsApp::mask($session->client->whatsapp_number),
            ],
            'deviceProjects' => $this->deviceProjects($request)->reject(fn (array $item) => $item['code'] === $project->code)->values(),
        ]);
    }

    /**
     * *Keluar dari perangkat ini* (TRK-011): ends this project's session on
     * this device only.
     */
    public function leave(Request $request): RedirectResponse
    {
        /** @var TrackerSession $session */
        $session = $request->attributes->get('trackerSession');
        $session->delete();

        $remaining = array_values(array_filter(
            TrackerSession::tokensOf($request),
            fn (string $token) => TrackerSession::hash($token) !== $session->token_hash,
        ));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Anda sudah keluar dari proyek ini di perangkat ini.']);

        return to_route('tracker.entry')->withCookie(TrackerSession::cookieFor($request, $remaining));
    }

    /**
     * The projects this device can still open, for the switcher (TRK-004).
     *
     * @return Collection<int, array{code: string, title: string, studioName: string}>
     */
    private function deviceProjects(Request $request): Collection
    {
        $tokens = TrackerSession::tokensOf($request);

        if ($tokens === []) {
            return collect();
        }

        return TrackerSession::query()
            ->forTokens($tokens)
            ->active()
            ->with('project.team')
            ->get()
            ->unique('project_id')
            ->map(fn (TrackerSession $session) => [
                'code' => $session->project->code,
                'title' => $session->project->title,
                'studioName' => $session->project->team->name,
            ])
            ->values();
    }
}
