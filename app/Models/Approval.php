<?php

namespace App\Models;

use Database\Factories\ApprovalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * The client's recorded acceptance of a stage, with the exact statement they
 * confirmed (STG-012). Written once and never changed or removed
 * (NFR-SEC-009).
 *
 * @property int $id
 * @property int $stage_id
 * @property int|null $design_version_id
 * @property int $client_id
 * @property string $statement
 * @property string $ip_address
 * @property string|null $user_agent
 * @property Carbon $decided_at
 * @property-read Stage $stage
 * @property-read Client $client
 */
#[Fillable(['stage_id', 'design_version_id', 'client_id', 'statement', 'ip_address', 'user_agent', 'decided_at'])]
class Approval extends Model
{
    /** @use HasFactory<ApprovalFactory> */
    use HasFactory;

    public $timestamps = false;

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Approvals are immutable.'));
        static::deleting(fn () => throw new LogicException('Approvals are immutable.'));
    }

    /**
     * @return BelongsTo<Stage, $this>
     */
    public function stage(): BelongsTo
    {
        return $this->belongsTo(Stage::class);
    }

    /**
     * The design version approved, for design stages (STG-012).
     *
     * @return BelongsTo<DesignVersion, $this>
     */
    public function designVersion(): BelongsTo
    {
        return $this->belongsTo(DesignVersion::class);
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
            'decided_at' => 'datetime',
        ];
    }
}
