<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Support\PrivateFiles;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * A recorded receipt of money against one instalment (F06). Never edited or
 * deleted: the only change allowed is voiding it once, with a reason
 * (PAY-009, NFR-SEC-009).
 *
 * @property int $id
 * @property int $instalment_id
 * @property int $amount
 * @property Carbon $paid_on
 * @property PaymentMethod $method
 * @property string|null $reference
 * @property string|null $proof_path
 * @property string|null $proof_thumbnail_path
 * @property bool $is_early
 * @property int|null $recorded_by
 * @property string $recorded_by_name
 * @property Carbon|null $voided_at
 * @property int|null $voided_by
 * @property string|null $voided_by_name
 * @property string|null $void_reason
 * @property Carbon $created_at
 * @property-read Instalment $instalment
 */
#[Fillable([
    'instalment_id', 'amount', 'paid_on', 'method', 'reference', 'proof_path', 'proof_thumbnail_path',
    'is_early', 'recorded_by', 'recorded_by_name', 'voided_at', 'voided_by', 'voided_by_name', 'void_reason', 'created_at',
])]
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    public $timestamps = false;

    private const array VOID_FIELDS = ['voided_at', 'voided_by', 'voided_by_name', 'void_reason'];

    protected static function booted(): void
    {
        static::updating(function (Payment $payment) {
            $onlyVoiding = $payment->getOriginal('voided_at') === null
                && array_diff(array_keys($payment->getDirty()), self::VOID_FIELDS) === [];

            if (! $onlyVoiding) {
                throw new LogicException('Payments are never edited; void them instead.');
            }
        });
        static::deleting(fn () => throw new LogicException('Payments are never deleted; void them instead.'));
    }

    public function isVoided(): bool
    {
        return $this->voided_at !== null;
    }

    /**
     * @param  Builder<Payment>  $query
     */
    public function scopeValid(Builder $query): void
    {
        $query->whereNull('voided_at');
    }

    /**
     * @return array<string, mixed>
     */
    public function toRow(): array
    {
        return [
            'id' => $this->id,
            'amount' => $this->amount,
            'paidOn' => $this->paid_on->toDateString(),
            'method' => $this->method->label(),
            'reference' => $this->reference,
            'isEarly' => $this->is_early,
            'proofUrl' => $this->proof_path === null ? null : PrivateFiles::url($this->proof_path),
            'proofThumbnailUrl' => $this->proof_thumbnail_path === null ? null : PrivateFiles::url($this->proof_thumbnail_path),
            'recordedBy' => $this->recorded_by_name,
            'voidedAt' => $this->voided_at?->toIso8601String(),
            'voidedBy' => $this->voided_by_name,
            'voidReason' => $this->void_reason,
        ];
    }

    /**
     * @return BelongsTo<Instalment, $this>
     */
    public function instalment(): BelongsTo
    {
        return $this->belongsTo(Instalment::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'paid_on' => 'date',
            'method' => PaymentMethod::class,
            'is_early' => 'boolean',
            'voided_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }
}
