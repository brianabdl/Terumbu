<?php

namespace App\Models;

use App\Enums\CostVisibility;
use App\Enums\PinStatus;
use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use App\Enums\StageStatus;
use App\Support\Wib;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One building job for one client, from survey to handover (F02).
 *
 * @property int $id
 * @property int $team_id
 * @property int $client_id
 * @property string $code
 * @property string $title
 * @property ProjectType $type
 * @property string $address
 * @property string $city
 * @property int $value
 * @property Carbon $start_date
 * @property Carbon $target_date
 * @property ProjectStatus $status
 * @property string|null $status_reason
 * @property CostVisibility $cost_visibility
 * @property Carbon|null $completed_at
 * @property Carbon|null $cancelled_at
 * @property string|null $public_title
 * @property string|null $public_cover_path
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Team $team
 * @property-read Client $client
 * @property-read int|null $stages_count
 * @property-read int|null $completed_stages_count
 */
#[Fillable([
    'team_id', 'client_id', 'code', 'title', 'type', 'address', 'city', 'value',
    'start_date', 'target_date', 'status', 'status_reason', 'cost_visibility',
    'completed_at', 'cancelled_at', 'public_title', 'public_cover_path',
])]
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory;

    /**
     * Project codes avoid 0, O, 1, I and L so they are easy to read aloud and
     * type (D-002).
     */
    public const string CODE_ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    public const string CODE_PREFIX = 'TRB-';

    protected static function booted(): void
    {
        static::creating(function (Project $project) {
            $project->code ??= static::generateCode();
        });
    }

    /**
     * A new `TRB-XXXX` code no other project uses (PRJ-003, invariant 6).
     */
    public static function generateCode(): string
    {
        do {
            $code = self::CODE_PREFIX;

            for ($index = 0; $index < 4; $index++) {
                $code .= self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)];
            }
        } while (static::query()->where('code', $code)->exists());

        return $code;
    }

    /**
     * Reads a code the way people type it: any case, with or without
     * `TRB-`, spaces or dashes (TRK-002). Returns null for something that
     * cannot be a code.
     */
    public static function normalizeCode(?string $input): ?string
    {
        $compact = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', (string) $input));
        $prefix = rtrim(self::CODE_PREFIX, '-');

        if (str_starts_with($compact, $prefix) && strlen($compact) > strlen($prefix) + 3) {
            $compact = substr($compact, strlen($prefix));
        }

        if (preg_match('/^['.self::CODE_ALPHABET.']{4,5}$/', $compact) !== 1) {
            return null;
        }

        return self::CODE_PREFIX.$compact;
    }

    /**
     * Active or on hold, and past its target date in WIB (PRJ-008, D-026).
     * Putting a project on hold does not hide that it is behind.
     */
    public function isLate(): bool
    {
        return in_array($this->status, [ProjectStatus::Active, ProjectStatus::OnHold], true)
            && $this->target_date->lt(Wib::today());
    }

    /**
     * Completed and total stages for the reef meter (PRJ-007, D-003). Uses
     * the `stages_count` and `completed_stages_count` aggregates when loaded.
     *
     * @return array{done: int, total: int}
     */
    public function progress(): array
    {
        return [
            'done' => (int) ($this->completed_stages_count ?? $this->stages()->where('status', StageStatus::Completed)->count()),
            'total' => (int) ($this->stages_count ?? $this->stages()->count()),
        ];
    }

    /**
     * The project list filters (PRJ-014): all, active, late, on_hold,
     * completed or cancelled, plus those the dashboard counts link to
     * (DSH-004). Late matches isLate() (D-026).
     *
     * @param  Builder<Project>  $query
     */
    public function scopeListFilter(Builder $query, string $filter): void
    {
        match ($filter) {
            'active' => $query->where('status', ProjectStatus::Active),
            'late' => $query->whereIn('status', [ProjectStatus::Active, ProjectStatus::OnHold])
                ->whereDate('target_date', '<', Wib::today()->toDateString()),
            'on_hold' => $query->where('status', ProjectStatus::OnHold),
            'completed' => $query->where('status', ProjectStatus::Completed),
            'cancelled' => $query->where('status', ProjectStatus::Cancelled),
            'design_review' => $query->where('status', ProjectStatus::Active)
                ->whereHas('stages', fn (Builder $stages) => $stages
                    ->where('status', StageStatus::AwaitingApproval)
                    ->whereHas('inReviewVersion')),
            'open_pins' => $query->whereIn('status', [ProjectStatus::Active, ProjectStatus::OnHold])
                ->whereHas('stages.revisionPins', fn (Builder $pins) => $pins
                    ->where('is_internal', false)
                    ->whereIn('status', [PinStatus::Open, PinStatus::InProgress])),
            'unpaid' => $query->whereHas('instalments', fn (Builder $instalments) => $instalments->unpaidAndDue()),
            default => null,
        };
    }

    /**
     * Search by title, code or client name, ignoring case (PRJ-014).
     *
     * @param  Builder<Project>  $query
     */
    public function scopeSearch(Builder $query, string $search): void
    {
        $term = '%'.mb_strtolower($search).'%';

        $query->where(fn (Builder $inner) => $inner
            ->whereRaw('LOWER(title) LIKE ?', [$term])
            ->orWhereRaw('LOWER(code) LIKE ?', [$term])
            ->orWhereHas('client', fn (Builder $client) => $client->whereRaw('LOWER(name) LIKE ?', [$term])));
    }

    /**
     * What a project card shows (DESIGN.md §8). Expects the client loaded.
     *
     * @return array<string, mixed>
     */
    public function toCard(): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'title' => $this->title,
            'type' => $this->type->value,
            'typeLabel' => $this->type->label(),
            'city' => $this->city,
            'clientName' => $this->client->name,
            'targetDate' => $this->target_date->toDateString(),
            'status' => $this->status->value,
            'isLate' => $this->isLate(),
            'progress' => $this->progress(),
        ];
    }

    /**
     * Neither completed nor cancelled, so the studio can still change it.
     */
    public function isOpen(): bool
    {
        return ! $this->status->isTerminal();
    }

    /**
     * Why stages cannot be started, finished or approved right now, or null
     * while the project is active (F03 §6). On hold, the reason is shown.
     */
    public function stageWorkBlockedReason(): ?string
    {
        return match ($this->status) {
            ProjectStatus::Active => null,
            ProjectStatus::OnHold => 'Proyek sedang ditunda'
                .($this->status_reason ? ": {$this->status_reason}" : '')
                .'. Tahap bisa dijalankan lagi setelah proyek dilanjutkan.',
            ProjectStatus::Completed => 'Proyek sudah selesai, jadi tahapnya tidak bisa diubah lagi.',
            ProjectStatus::Cancelled => 'Proyek sudah dibatalkan, jadi tahapnya tidak bisa diubah lagi.',
        };
    }

    /**
     * @return BelongsTo<Team, $this>
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * The project's stages in order.
     *
     * @return HasMany<Stage, $this>
     */
    public function stages(): HasMany
    {
        return $this->hasMany(Stage::class)->orderBy('position');
    }

    /**
     * The client's devices that may open this project (TRK-004).
     *
     * @return HasMany<TrackerSession, $this>
     */
    public function trackerSessions(): HasMany
    {
        return $this->hasMany(TrackerSession::class);
    }

    /**
     * The payment plan in order, cancelled instalments included (F06).
     *
     * @return HasMany<Instalment, $this>
     */
    public function instalments(): HasMany
    {
        return $this->hasMany(Instalment::class)->orderBy('position');
    }

    /**
     * The cost estimate, in order (F07).
     *
     * @return HasMany<CostItem, $this>
     */
    public function costItems(): HasMany
    {
        return $this->hasMany(CostItem::class)->orderBy('position');
    }

    /**
     * @return HasMany<ActivityEvent, $this>
     */
    public function activityEvents(): HasMany
    {
        return $this->hasMany(ActivityEvent::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ProjectType::class,
            'status' => ProjectStatus::class,
            'cost_visibility' => CostVisibility::class,
            'value' => 'integer',
            'start_date' => 'date',
            'target_date' => 'date',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }
}
