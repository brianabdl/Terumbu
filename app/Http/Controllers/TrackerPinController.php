<?php

namespace App\Http\Controllers;

use App\Actions\Pins\ChangePinStatus;
use App\Actions\Pins\PlacePin;
use App\Actions\Pins\PostPinMessage;
use App\Enums\StageKind;
use App\Http\Requests\Pins\PinMessageRequest;
use App\Http\Requests\Pins\StorePinRequest;
use App\Models\DesignVersion;
use App\Models\RevisionPin;
use App\Models\TrackerSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * The client's side of revision pins (F04): place a pin or a general note,
 * talk under it, reopen an answer or withdraw a request. Every lookup goes
 * through the session's own project, and internal pins never resolve.
 */
class TrackerPinController extends Controller
{
    public function store(StorePinRequest $request, string $code, int $stage, PlacePin $placePin): RedirectResponse
    {
        $session = $this->session($request);
        $designStage = $session->project->stages()->where('kind', StageKind::Design)->findOrFail($stage);
        $designStage->setRelation('project', $session->project);
        /** @var DesignVersion $version */
        $version = $designStage->designVersions()->whereNotNull('number')->findOrFail($request->integer('design_version_id'));
        $version->setRelation('stage', $designStage);

        $pin = $placePin->handle($version, $session->client, $request->pin());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Revisi #{$pin->number} terkirim ke studio."]);

        return back();
    }

    public function message(PinMessageRequest $request, string $code, int $pin, PostPinMessage $post): RedirectResponse
    {
        $session = $this->session($request);

        $post->handle($this->pin($session, $pin), $session->client, $request->string('body')->trim()->toString(), $request->file('image'));

        return back();
    }

    public function reopen(PinMessageRequest $request, string $code, int $pin, ChangePinStatus $change): RedirectResponse
    {
        $session = $this->session($request);

        $change->reopen($this->pin($session, $pin), $session->client, $request->string('body')->trim()->toString());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Revisi dibuka lagi.']);

        return back();
    }

    public function withdraw(Request $request, string $code, int $pin, ChangePinStatus $change): RedirectResponse
    {
        $session = $this->session($request);

        $change->withdraw($this->pin($session, $pin), $session->client);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Revisi ditarik.']);

        return back();
    }

    private function session(Request $request): TrackerSession
    {
        /** @var TrackerSession */
        return $request->attributes->get('trackerSession');
    }

    private function pin(TrackerSession $session, int $pinId): RevisionPin
    {
        /** @var RevisionPin $pin */
        $pin = RevisionPin::query()
            ->visibleToClient()
            ->whereHas('stage', fn ($query) => $query->where('project_id', $session->project_id))
            ->with('stage')
            ->findOrFail($pinId);
        $pin->stage->setRelation('project', $session->project);

        return $pin;
    }
}
