<?php

namespace App\Http\Controllers;

use App\Actions\Payments\ChargeAdditionalWork;
use App\Actions\Pins\ChangePinStatus;
use App\Actions\Pins\DecideAdditionalWork;
use App\Actions\Pins\PlacePin;
use App\Actions\Pins\PostPinMessage;
use App\Enums\PinStatus;
use App\Http\Requests\Pins\PinMessageRequest;
use App\Http\Requests\Pins\PinStatusRequest;
use App\Http\Requests\Pins\StorePinRequest;
use App\Models\DesignVersion;
use App\Models\Project;
use App\Models\RevisionPin;
use App\Models\Stage;
use App\Models\Team;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * The studio's side of revision pins (F04): internal notes on the design,
 * answers on the client's pins and the discussion under each pin.
 */
class PinController extends Controller
{
    public function store(StorePinRequest $request, Team $currentTeam, Project $project, Stage $stage, DesignVersion $designVersion, PlacePin $placePin): RedirectResponse
    {
        Gate::authorize('workOnStages', $project);
        $designVersion->setRelation('stage', $stage);

        $pin = $placePin->handle($designVersion, $request->user(), $request->pin());

        return $this->done("Catatan internal #{$pin->number} disimpan.");
    }

    public function status(PinStatusRequest $request, Team $currentTeam, Project $project, Stage $stage, RevisionPin $revisionPin, ChangePinStatus $change): RedirectResponse
    {
        Gate::authorize('workOnStages', $project);
        $revisionPin->setRelation('stage', $stage);

        $status = PinStatus::from($request->string('status')->toString());
        $change->byStudio($revisionPin, $status, $request->user(), $request->validated('reason'));

        return $this->done("Revisi #{$revisionPin->number} ditandai ".strtolower($status->label()).'.');
    }

    /**
     * Waive or decline a pending additional-work pin (RVA-008).
     */
    public function decision(Request $request, Team $currentTeam, Project $project, Stage $stage, RevisionPin $revisionPin, DecideAdditionalWork $decide, ChargeAdditionalWork $charge): RedirectResponse
    {
        Gate::authorize('manageRevisions', $project);
        $revisionPin->setRelation('stage', $stage);

        $input = $request->validate([
            'decision' => ['required', 'in:waive,decline,charge'],
            'reason' => ['nullable', 'required_if:decision,decline', 'string', 'max:500'],
            'amount' => ['nullable', 'required_if:decision,charge', 'integer', 'min:1'],
        ], [
            'reason.required_if' => 'Tulis alasan menolak. Klien membacanya di pin ini.',
            'amount.required_if' => 'Isi jumlah yang ditagih.',
        ]);

        match ($input['decision']) {
            'waive' => $decide->waive($revisionPin, $request->user()),
            'charge' => $charge->handle($revisionPin, (int) $input['amount'], $request->user()),
            default => $decide->decline($revisionPin, (string) $input['reason'], $request->user()),
        };

        return $this->done("Keputusan untuk revisi #{$revisionPin->number} disimpan.");
    }

    public function message(PinMessageRequest $request, Team $currentTeam, Project $project, Stage $stage, RevisionPin $revisionPin, PostPinMessage $post): RedirectResponse
    {
        Gate::authorize('view', $project);
        $stage->setRelation('project', $project);
        $revisionPin->setRelation('stage', $stage);

        $post->handle($revisionPin, $request->user(), $request->string('body')->trim()->toString(), $request->file('image'));

        return back();
    }

    private function done(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }
}
