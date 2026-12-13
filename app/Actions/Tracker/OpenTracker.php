<?php

namespace App\Actions\Tracker;

use App\Models\Project;
use App\Models\TrackerSession;
use App\Support\WhatsApp;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Lets a client in with the project code and their WhatsApp number
 * (TRK-001 to TRK-005). A wrong code and a wrong number fail the same way,
 * and failures are limited per IP and per code (NFR-SEC-003, NFR-SEC-004).
 */
class OpenTracker
{
    public const string MISMATCH = 'Kode proyek atau nomor WhatsApp tidak cocok. Cek lagi pesan dari studio.';

    public const string TOO_MANY = 'Terlalu banyak percobaan. Coba lagi dalam 10 menit.';

    public const int MAX_FAILURES = 5;

    public const int DECAY_SECONDS = 600;

    /**
     * @return array{0: TrackerSession, 1: string} The new session and the device's token.
     */
    public function handle(string $code, string $whatsappNumber, string $ipAddress): array
    {
        $normalizedCode = Project::normalizeCode($code);
        $limits = array_filter([
            "tracker:ip:{$ipAddress}",
            $normalizedCode === null ? null : "tracker:code:{$normalizedCode}",
        ]);

        foreach ($limits as $key) {
            if (RateLimiter::tooManyAttempts($key, self::MAX_FAILURES)) {
                throw ValidationException::withMessages(['code' => self::TOO_MANY]);
            }
        }

        $project = $normalizedCode === null
            ? null
            : Project::query()->with('client')->where('code', $normalizedCode)->first();
        $number = WhatsApp::normalize($whatsappNumber);

        if ($project === null || $number === null || ! hash_equals($project->client->whatsapp_number, $number)) {
            foreach ($limits as $key) {
                RateLimiter::hit($key, self::DECAY_SECONDS);
            }

            throw ValidationException::withMessages(['code' => self::MISMATCH]);
        }

        return TrackerSession::start($project);
    }
}
