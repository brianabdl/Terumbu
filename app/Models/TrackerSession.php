<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * A client's access to one project from one device, for 30 days (TRK-004,
 * D-011, NFR-SEC-002). The device keeps the plain tokens in an encrypted,
 * HTTP-only cookie; the database keeps only their hashes, so a leaked
 * table opens nothing.
 *
 * @property int $id
 * @property int $project_id
 * @property int $client_id
 * @property string $token_hash
 * @property Carbon $expires_at
 * @property Carbon|null $last_seen_at
 * @property Carbon|null $last_opened_on
 * @property-read Project $project
 * @property-read Client $client
 */
#[Fillable(['project_id', 'client_id', 'token_hash', 'expires_at', 'last_seen_at', 'last_opened_on'])]
class TrackerSession extends Model
{
    public const string COOKIE = 'terumbu_lacak';

    public const int LIFETIME_DAYS = 30;

    /** The most projects one device remembers; the oldest drop off. */
    public const int MAX_PER_DEVICE = 10;

    /**
     * Opens a new session and returns it with the plain token, which is
     * shown to nobody but the device's cookie.
     *
     * @return array{0: TrackerSession, 1: string}
     */
    public static function start(Project $project): array
    {
        $token = Str::random(48);

        $session = static::create([
            'project_id' => $project->id,
            'client_id' => $project->client_id,
            'token_hash' => self::hash($token),
            'expires_at' => now()->addDays(self::LIFETIME_DAYS),
            'last_seen_at' => now(),
        ]);

        return [$session, $token];
    }

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * The tokens this device holds, newest last.
     *
     * @return array<int, string>
     */
    public static function tokensOf(Request $request): array
    {
        $cookie = $request->cookie(self::COOKIE);
        $tokens = is_string($cookie) ? json_decode($cookie, true) : null;

        return is_array($tokens) ? array_values(array_filter($tokens, 'is_string')) : [];
    }

    /**
     * The device cookie holding the given tokens: HTTP-only, same-site lax
     * and secure on HTTPS (F09 §4), kept as long as a session lasts.
     *
     * @param  array<int, string>  $tokens
     */
    public static function cookieFor(Request $request, array $tokens): Cookie
    {
        $tokens = array_slice(array_values(array_unique($tokens)), -self::MAX_PER_DEVICE);

        return cookie(
            self::COOKIE,
            json_encode($tokens, JSON_THROW_ON_ERROR),
            minutes: self::LIFETIME_DAYS * 24 * 60,
            secure: $request->isSecure(),
            httpOnly: true,
            sameSite: 'lax',
        );
    }

    /**
     * Sessions belonging to the given plain tokens, expired ones included.
     *
     * @param  Builder<TrackerSession>  $query
     * @param  array<int, string>  $tokens
     */
    public function scopeForTokens(Builder $query, array $tokens): void
    {
        $query->whereIn('token_hash', array_map(self::hash(...), $tokens));
    }

    /**
     * @param  Builder<TrackerSession>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('expires_at', '>', now());
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'last_opened_on' => 'date',
        ];
    }
}
