<?php

namespace App\Http\Controllers;

use App\Enums\TeamPermission;
use App\Models\Team;
use App\Support\StudioDashboard;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * *Beranda* (F11): the studio's home screen. Money totals are for owners
 * and admins only (DSH-007).
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request, Team $currentTeam): Response
    {
        $user = $request->user();

        return Inertia::render('dashboard', [
            'pendingInvitations' => $user->pendingInvitations(),
            'dashboard' => StudioDashboard::for(
                $currentTeam,
                withMoney: $user->hasTeamPermission($currentTeam, TeamPermission::ManagePayments),
                allNeedsAction: $request->boolean('semua'),
            ),
            'canCreateProject' => $user->hasTeamPermission($currentTeam, TeamPermission::CreateProject),
            'showAll' => $request->boolean('semua'),
        ]);
    }
}
