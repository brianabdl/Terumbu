<?php

namespace App\Http\Controllers;

use App\Actions\Projects\ChangeProjectSchedule;
use App\Actions\Projects\ChangeProjectStatus;
use App\Actions\Projects\RotateProjectCode;
use App\Http\Requests\Projects\ChangeProjectRequest;
use App\Models\Project;
use App\Models\Team;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Recorded changes to a running project: target date, value, hold, resume,
 * cancel and a new project code (PRJ-009 to PRJ-015).
 */
class ProjectChangeController extends Controller
{
    public function targetDate(ChangeProjectRequest $request, Team $currentTeam, Project $project, ChangeProjectSchedule $schedule): RedirectResponse
    {
        Gate::authorize('update', $project);

        $schedule->changeTargetDate($project, $request->validated('target_date'), $request->validated('reason'), $request->user());

        return $this->done('Target selesai diubah.');
    }

    public function value(ChangeProjectRequest $request, Team $currentTeam, Project $project, ChangeProjectSchedule $schedule): RedirectResponse
    {
        Gate::authorize('update', $project);

        $schedule->changeValue($project, (int) $request->validated('value'), $request->validated('reason'), $request->user());

        return $this->done('Nilai proyek diubah.');
    }

    public function hold(ChangeProjectRequest $request, Team $currentTeam, Project $project, ChangeProjectStatus $status): RedirectResponse
    {
        Gate::authorize('update', $project);

        $status->putOnHold($project, $request->validated('reason'), $request->user());

        return $this->done('Proyek ditunda.');
    }

    public function resume(Request $request, Team $currentTeam, Project $project, ChangeProjectStatus $status): RedirectResponse
    {
        Gate::authorize('update', $project);

        $status->resume($project, $request->user());

        return $this->done('Proyek dilanjutkan.');
    }

    public function cancel(ChangeProjectRequest $request, Team $currentTeam, Project $project, ChangeProjectStatus $status): RedirectResponse
    {
        Gate::authorize('cancel', $project);

        $status->cancel($project, $request->validated('reason'), $request->user());

        return $this->done('Proyek dibatalkan.');
    }

    public function rotateCode(Request $request, Team $currentTeam, Project $project, RotateProjectCode $rotate): RedirectResponse
    {
        Gate::authorize('update', $project);

        $rotate->handle($project, $request->user());

        return $this->done('Kode proyek diganti. Kode lama tidak bisa dipakai lagi.');
    }

    private function done(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }
}
