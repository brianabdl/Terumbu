<?php

namespace App\Http\Controllers;

use App\Enums\ProjectStatus;
use App\Enums\TeamPermission;
use App\Models\Project;
use App\Models\Team;
use App\Support\PrivateFiles;
use App\Support\TrackRecord;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

/**
 * *Rekam jejak*: the owner decides whether the studio's track record is
 * public, writes its headline and gives completed projects a public title
 * and cover (F12, REP-001, REP-005). Only owners (D-010).
 */
class ProfileSettingsController extends Controller
{
    public function edit(Request $request, Team $currentTeam): Response
    {
        $this->authorizeOwner($request, $currentTeam);

        return Inertia::render('teams/profile', [
            'profile' => [
                'published' => $currentTeam->profile_published_at !== null,
                'headline' => $currentTeam->profile_headline,
                'url' => route('studio.profile', $currentTeam->slug),
            ],
            'record' => TrackRecord::for($currentTeam),
            'projects' => $currentTeam->projects()->where('status', ProjectStatus::Completed)->latest('completed_at')->get()
                ->map(fn (Project $project) => [
                    'id' => $project->id,
                    'title' => $project->title,
                    'publicTitle' => $project->public_title,
                    'coverUrl' => $project->public_cover_path === null ? null : PrivateFiles::url($project->public_cover_path),
                ]),
        ]);
    }

    public function update(Request $request, Team $currentTeam): RedirectResponse
    {
        $this->authorizeOwner($request, $currentTeam);

        $input = $request->validate([
            'published' => ['required', 'boolean'],
            'headline' => ['nullable', 'string', 'max:160'],
        ], ['headline.max' => 'Kalimat pembuka paling panjang 160 karakter.']);

        $currentTeam->update([
            'profile_headline' => $input['headline'] ?? null,
            'profile_published_at' => $input['published'] ? ($currentTeam->profile_published_at ?? now()) : null,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => $input['published'] ? 'Profil studio ditampilkan.' : 'Profil studio disimpan dan tidak ditampilkan.']);

        return back();
    }

    public function project(Request $request, Team $currentTeam, Project $project): RedirectResponse
    {
        $this->authorizeOwner($request, $currentTeam);
        abort_unless($project->status === ProjectStatus::Completed, 404);

        $input = $request->validate([
            'public_title' => ['nullable', 'string', 'max:100'],
            'cover' => ['nullable', ...PrivateFiles::imageRules()],
            'remove_cover' => ['boolean'],
        ]);

        $old = $project->public_cover_path;
        $file = $request->file('cover');
        $coverPath = $file === null ? null : PrivateFiles::storeImage($file, "studios/{$currentTeam->id}/profile")->path;
        $removing = $request->boolean('remove_cover') || $coverPath !== null;

        $project->update([
            'public_title' => $input['public_title'] ?? null,
            'public_cover_path' => $coverPath ?? ($removing ? null : $old),
        ]);

        if ($removing && $old !== null) {
            Storage::disk(PrivateFiles::DISK)->delete([$old, str_replace('.webp', '-thumb.webp', $old)]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Tampilan proyek di profil disimpan.']);

        return back();
    }

    private function authorizeOwner(Request $request, Team $team): void
    {
        abort_unless($request->user()->hasTeamPermission($team, TeamPermission::PublishProfile), 403);
    }
}
