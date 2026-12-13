<?php

namespace App\Http\Controllers\Teams;

use App\Actions\Teams\CreateTeam;
use App\Enums\StudioCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Teams\DeleteTeamRequest;
use App\Http\Requests\Teams\SaveTeamRequest;
use App\Models\Team;
use App\Models\User;
use App\Support\PrivateFiles;
use App\Support\WhatsApp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TeamController extends Controller
{
    /**
     * Display a listing of the user's teams.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('teams/index', [
            'teams' => $user->toUserTeams(includeCurrent: true),
        ]);
    }

    /**
     * Show the *Buat studio* page: the first step for a new user, and the
     * way to add another studio (WSP-001).
     */
    public function create(Request $request): Response
    {
        return Inertia::render('teams/create', [
            'categories' => StudioCategory::options(),
            'pendingInvitations' => $request->user()->pendingInvitations(),
            'isFirstStudio' => ! $request->user()->hasStudio(),
        ]);
    }

    /**
     * Store a newly created studio and open its dashboard.
     */
    public function store(SaveTeamRequest $request, CreateTeam $createTeam): RedirectResponse
    {
        Gate::authorize('create', Team::class);

        $team = $createTeam->handle($request->user(), [
            ...$request->studioDetails(),
            'logo_path' => $this->storeLogo($request->file('logo')),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Team created.')]);

        return to_route('dashboard', ['current_team' => $team->slug]);
    }

    /**
     * Show the studio details page (*Studio*).
     */
    public function edit(Request $request, Team $team): Response
    {
        Gate::authorize('view', $team);

        return Inertia::render('teams/edit', [
            'team' => [
                'id' => $team->id,
                'name' => $team->name,
                'slug' => $team->slug,
                'category' => $team->category?->value,
                'city' => $team->city,
                'whatsappNumber' => $team->whatsapp_number === null ? null : WhatsApp::display($team->whatsapp_number),
                'logoUrl' => $team->logoUrl(),
            ],
            'categories' => StudioCategory::options(),
            'permissions' => $request->user()->toTeamPermissions($team),
        ]);
    }

    /**
     * Update the specified team.
     */
    public function update(SaveTeamRequest $request, Team $team): RedirectResponse
    {
        Gate::authorize('update', $team);

        $newLogoPath = $this->storeLogo($request->file('logo'));

        $team = DB::transaction(function () use ($request, $team, $newLogoPath) {
            $team = Team::whereKey($team->id)->lockForUpdate()->firstOrFail();

            $team->fill($request->studioDetails());

            if ($newLogoPath !== null) {
                $team->logo_path = $newLogoPath;
            } elseif ($request->boolean('remove_logo')) {
                $team->logo_path = null;
            }

            $team->save();

            return $team;
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Team updated.')]);

        return to_route('teams.edit', ['team' => $team->slug]);
    }

    /**
     * Switch the user's current team.
     */
    public function switch(Request $request, Team $team): RedirectResponse
    {
        abort_unless($request->user()->belongsToTeam($team), 403);

        $request->user()->switchTeam($team);

        return back();
    }

    /**
     * Leave the specified team.
     */
    public function leave(Request $request, Team $team): RedirectResponse
    {
        Gate::authorize('leave', $team);

        $user = $request->user();

        $fallbackTeam = $user->isCurrentTeam($team)
            ? $user->fallbackTeam($team)
            : null;

        $team->memberships()
            ->where('user_id', $user->id)
            ->delete();

        if ($fallbackTeam) {
            $user->switchTeam($fallbackTeam);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('You left the team ":name"', ['name' => $team->name])]);

        return to_route('teams.index');
    }

    /**
     * Delete the specified team.
     */
    public function destroy(DeleteTeamRequest $request, Team $team): RedirectResponse
    {
        $user = $request->user();
        $fallbackTeam = $user->isCurrentTeam($team)
            ? $user->fallbackTeam($team)
            : null;

        DB::transaction(function () use ($user, $team) {
            User::where('current_team_id', $team->id)
                ->where('id', '!=', $user->id)
                ->each(fn (User $affectedUser) => $affectedUser->switchTeam($affectedUser->personalTeam()));

            $team->invitations()->delete();
            $team->memberships()->delete();
            $team->delete();
        });

        if ($fallbackTeam) {
            $user->switchTeam($fallbackTeam);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Team deleted.')]);

        return to_route('teams.index');
    }

    /**
     * Save an uploaded logo and return its path. Logos show at 40 px, so the
     * thumbnail is the version kept (WSP-004).
     */
    private function storeLogo(?UploadedFile $logo): ?string
    {
        return $logo === null ? null : PrivateFiles::storeImage($logo, 'studios/logos')->thumbnailPath;
    }
}
