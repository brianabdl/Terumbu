<?php

namespace App\Policies;

use App\Enums\TeamPermission;
use App\Models\Project;
use App\Models\Team;
use App\Models\User;

/**
 * Everyone in the studio sees its projects; owners and admins run them, and
 * only owners cancel (03). Completed and cancelled projects are read-only.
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

    public function cancel(User $user, Project $project): bool
    {
        return $project->isOpen()
            && $user->hasTeamPermission($project->team, TeamPermission::CancelProject);
    }
}
