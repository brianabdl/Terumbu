<?php

namespace App\Models;

use App\Enums\CostVisibility;
use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use App\Support\Wib;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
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
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Team $team
 * @property-read Client $client
 */
#[Fillable([
    'team_id', 'client_id', 'code', 'title', 'type', 'address', 'city', 'value',
    'start_date', 'target_date', 'status', 'status_reason', 'cost_visibility',
    'completed_at', 'cancelled_at',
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
     * Active or on hold, and past its target date in WIB (PRJ-008, D-026).
     * Putting a project on hold does not hide that it is behind.
     */
    public function isLate(): bool
    {
        return in_array($this->status, [ProjectStatus::Active, ProjectStatus::OnHold], true)
            && $this->target_date->lt(Wib::today());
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
