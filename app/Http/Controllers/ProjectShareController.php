<?php

namespace App\Http\Controllers;

use App\Actions\Activity\RecordActivity;
use App\Enums\ActivityType;
use App\Http\Requests\Projects\ShareRequest;
use App\Models\Project;
use App\Models\Team;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Logs that a member opened a WhatsApp share for the client (WAS-006). The
 * message itself is built in ProjectController and sent by the member from
 * their own WhatsApp; Terumbu sends nothing.
 */
class ProjectShareController extends Controller
{
    public function store(ShareRequest $request, Team $currentTeam, Project $project, RecordActivity $recordActivity): RedirectResponse
    {
        Gate::authorize('view', $project);

        $recordActivity->handle(
            $project,
            ActivityType::WhatsappShareOpened,
            ['template' => $request->validated('template')],
            $project,
            $request->user(),
        );

        return back();
    }
}
