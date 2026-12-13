<?php

namespace App\Http\Middleware;

use App\Models\Project;
use App\Models\TrackerSession;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets a tracker request through only when this device holds a live session
 * for the project in the URL (NFR-SEC-002). Anything else goes to the entry
 * page with the code filled in. The session is put on the request as
 * `trackerSession` for the controllers.
 */
class EnsureTrackerSession
{
    public const string EXPIRED = 'Sesi berakhir. Masukkan nomor WhatsApp untuk membuka lagi.';

    public function handle(Request $request, Closure $next): Response
    {
        $code = Project::normalizeCode((string) $request->route('code'));
        $tokens = TrackerSession::tokensOf($request);

        $session = $code === null || $tokens === []
            ? null
            : TrackerSession::query()
                ->forTokens($tokens)
                ->whereHas('project', fn ($query) => $query->where('code', $code))
                ->with(['project.team', 'client'])
                ->latest('expires_at')
                ->first();

        if ($session === null || $session->isExpired()) {
            $session?->delete();

            return to_route('tracker.entry', array_filter(['kode' => $code]))
                ->with('trackerNotice', $session === null ? null : self::EXPIRED);
        }

        if ($session->last_seen_at === null || $session->last_seen_at->lt(now()->subMinutes(5))) {
            $session->forceFill(['last_seen_at' => now()])->save();
        }

        $request->attributes->set('trackerSession', $session);

        return $next($request);
    }
}
