<?php

namespace App\Support;

use App\Models\Project;
use App\Models\Team;
use App\Models\User;

/**
 * What the *Coba demo* panel shows (PUB-006, F15): the demo studios'
 * logins and the tracker codes with their fictional client numbers. Only
 * ever built in demo mode, where all of it is fictional and public.
 */
final class DemoAccess
{
    public static function enabled(): bool
    {
        return (bool) config('terumbu.demo');
    }

    /**
     * @return array{password: string, accounts: array<int, array{email: string, name: string, role: string, studio: string}>, projects: array<int, array{code: string, title: string, whatsapp: string, studio: string}>}|null
     */
    public static function panel(): ?array
    {
        if (! self::enabled()) {
            return null;
        }

        $studios = Team::query()->where('is_demo', true)->with('members')->orderBy('id')->get();

        return [
            'password' => (string) config('terumbu.demo_password'),
            'accounts' => $studios->flatMap(fn (Team $studio) => $studio->members->map(fn (User $user) => [
                'email' => $user->email,
                'name' => $user->name,
                'role' => $user->teamRole($studio)?->label() ?? '',
                'studio' => $studio->name,
            ]))->values()->all(),
            'projects' => Project::query()
                ->whereIn('team_id', $studios->pluck('id'))
                ->with(['client', 'team'])
                ->orderBy('id')
                ->get()
                ->map(fn (Project $project) => [
                    'code' => $project->code,
                    'title' => $project->title,
                    'whatsapp' => WhatsApp::display($project->client->whatsapp_number),
                    'studio' => $project->team->name,
                ])->all(),
        ];
    }
}
