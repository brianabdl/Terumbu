<?php

namespace App\Http\Responses\Concerns;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

trait RedirectsToCurrentTeam
{
    /**
     * Send the user to their current studio, or to *Buat studio* when they
     * have none yet (WSP-001, D-020).
     */
    protected function redirectPathForCurrentTeam(Request $request, string $redirect): string
    {
        $user = $request->user();
        abort_if(! $user, 403);

        $studio = $user->currentStudio();

        if ($studio === null) {
            return route('teams.create', absolute: false);
        }

        URL::defaults(['current_team' => $studio->slug]);

        return "/{$studio->slug}{$redirect}";
    }
}
