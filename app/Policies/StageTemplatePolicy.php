<?php

namespace App\Policies;

use App\Enums\TeamPermission;
use App\Models\StageTemplate;
use App\Models\Team;
use App\Models\User;

/**
 * Everyone in the studio may read its templates; owners and admins manage
 * them (03, STG-002).
 */
class StageTemplatePolicy
{
    public function viewAny(User $user, Team $team): bool
    {
        return $user->belongsToTeam($team);
    }

    public function create(User $user, Team $team): bool
    {
        return $user->hasTeamPermission($team, TeamPermission::ManageTemplates);
    }

    public function update(User $user, StageTemplate $template): bool
    {
        return $user->hasTeamPermission($template->team, TeamPermission::ManageTemplates);
    }
}
