<?php

namespace App\Policies;

use App\Enums\TeamPermission;
use App\Models\Project;
use App\Models\Team;
use App\Models\User;

/**
 * Everyone in the studio sees its projects and works on their stages;
 * owners and admins run them and edit the stage plan, and only owners
 * cancel (03). Completed and cancelled projects are read-only.
 */
class ProjectPolicy
{
    public function viewAny(User $user, Team $team): bool
    {
        return $user->belongsToTeam($team);
    }

    public function view(User $user, Project $project): bool
    {
        return $user->belongsToTeam($project->team);
    }

    public function create(User $user, Team $team): bool
    {
        return $user->hasTeamPermission($team, TeamPermission::CreateProject);
    }

    public function update(User $user, Project $project): bool
    {
        return $project->isOpen()
            && $user->hasTeamPermission($project->team, TeamPermission::UpdateProject);
    }

    /**
     * Start, finish and submit stages, and post stage updates (STG-007,
     * STG-016). Approving is the client's alone (STG-015).
     */
    public function workOnStages(User $user, Project $project): bool
    {
        return $project->isOpen() && $user->belongsToTeam($project->team);
    }

    /**
     * Change a revision allowance and decide additional work (03).
     */
    public function manageRevisions(User $user, Project $project): bool
    {
        return $project->isOpen() && $user->hasTeamPermission($project->team, TeamPermission::ManageRevisions);
    }

    /**
     * Edit the payment plan; later also record and void payments (D-017).
     */
    public function managePayments(User $user, Project $project): bool
    {
        return $project->isOpen() && $user->hasTeamPermission($project->team, TeamPermission::ManagePayments);
    }

    /**
     * Record and void payments, also on a cancelled project, since money
     * already received still has to be written down (F06 §6, D-017).
     */
    public function recordPayments(User $user, Project $project): bool
    {
        return $user->hasTeamPermission($project->team, TeamPermission::ManagePayments);
    }

    /**
     * Edit or hide a site update posted by someone else (03).
     */
    public function moderateSiteUpdates(User $user, Project $project): bool
    {
        return $project->isOpen() && $user->hasTeamPermission($project->team, TeamPermission::ModerateSiteUpdates);
    }

    /**
     * Edit the cost estimate and what the client sees of it (03).
     */
    public function manageCosts(User $user, Project $project): bool
    {
        return $project->isOpen() && $user->hasTeamPermission($project->team, TeamPermission::ManageCosts);
    }

    public function cancel(User $user, Project $project): bool
    {
        return $project->isOpen()
            && $user->hasTeamPermission($project->team, TeamPermission::CancelProject);
    }
}
