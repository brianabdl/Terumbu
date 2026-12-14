<?php

namespace App\Http\Controllers;

use App\Models\Team;
use App\Support\TrackRecord;
use App\Support\WhatsApp;
use App\Support\Wib;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * A studio's public track record at `/studio/{slug}` (F12). It exists only
 * once the owner publishes it (D-010); otherwise, or after unpublishing,
 * the link answers 404.
 */
class PublicProfileController extends Controller
{
    public function __invoke(string $slug): Response|HttpResponse
    {
        $studio = Team::query()
            ->where('slug', $slug)
            ->where('is_personal', false)
            ->whereNotNull('profile_published_at')
            ->first();

        if ($studio === null) {
            return Inertia::render('studio-missing')->toResponse(request())->setStatusCode(404);
        }

        $record = TrackRecord::for($studio);
        $description = $studio->profile_headline
            ?? "{$studio->name}: {$record['completed']} proyek selesai di Terumbu, dihitung otomatis dari data proyek.";

        return Inertia::render('studio-profile', [
            'studio' => [
                'name' => $studio->name,
                'logoUrl' => $studio->logoUrl(),
                'category' => $studio->category?->label(),
                'city' => $studio->city,
                'since' => $studio->created_at?->year,
                'headline' => $studio->profile_headline,
                'isDemo' => $studio->is_demo,
                'chatUrl' => $studio->whatsapp_number === null ? null : WhatsApp::chatUrl(
                    $studio->whatsapp_number,
                    "Halo {$studio->name}, saya melihat profil studio Anda di Terumbu.",
                ),
            ],
            'record' => $record,
            'updatedAt' => now()->toIso8601String(),
        ])->withViewData(['meta' => [
            'title' => "{$studio->name} · Rekam jejak di Terumbu",
            'description' => $description,
            'image' => $studio->logoUrl() === null ? null : url($studio->logoUrl()),
            'url' => route('studio.profile', $studio->slug),
            'updated' => Wib::dateTime(now()),
        ]]);
    }
}
