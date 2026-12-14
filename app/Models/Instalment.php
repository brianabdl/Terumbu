<?php

namespace App\Models;

use App\Enums\InstalmentKind;
use App\Enums\InstalmentStatus;
use App\Support\Wib;
use Carbon\CarbonImmutable;
use Database\Factories\InstalmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One planned payment of a project, tied to the project start or to a stage
 * the client approves (F06). Money is whole rupiah.
 *
 * @property int $id
 * @property int $project_id
 * @property int $position
 * @property string $label
 * @property int $amount
 * @property int|null $stage_id
 * @property int $term_days
 * @property InstalmentKind $kind
 * @property int|null $revision_pin_id
 * @property Carbon|null $due_recorded_at
 * @property Carbon|null $cancelled_at
 * @property string|null $cancel_reason
 * @property Carbon|null $created_at
 * @property-read Project $project
 * @property-read Stage|null $stage
 */
#[Fillable([
    'project_id', 'position', 'label', 'amount', 'stage_id', 'term_days', 'kind',
    'revision_pin_id', 'due_recorded_at', 'cancelled_at', 'cancel_reason',
])]
class Instalment extends Model
{
    /** @use HasFactory<InstalmentFactory> */
    use HasFactory;

    public const int DEFAULT_TERM_DAYS = 7;

    public const int MAX_TERM_DAYS = 90;

    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }

    /**
     * The day the trigger was reached, in WIB: the project's start date, or
     * the day the client approved the stage (PAY-006). Null while it is not
     * reached yet.
     */
    public function triggerDate(): ?CarbonImmutable
    {
        // Additional work is due when it is charged (D-019).
        if ($this->kind === InstalmentKind::AdditionalWork) {
            return CarbonImmutable::parse(($this->created_at ?? now())->copy()->setTimezone(Wib::TIMEZONE)->toDateString());
        }

        if ($this->stage_id === null) {
            $start = CarbonImmutable::parse($this->project->start_date->toDateString());

            return $start->lte(Wib::today()) ? $start : null;
        }

        $completedAt = $this->stage?->completed_at;

        return $completedAt === null
            ? null
            : CarbonImmutable::parse($completedAt->copy()->setTimezone(Wib::TIMEZONE)->toDateString());
    }

    /**
     * Trigger date plus the payment term (PAY-005).
     */
    public function dueDate(): ?CarbonImmutable
    {
        return $this->triggerDate()?->addDays($this->term_days);
    }

    /**
     * Due or overdue and not paid in full: the trigger has been recorded as
     * reached and valid payments fall short (02 §3.5). For lists and counts;
     * single instalments use status().
     *
     * @param  Builder<Instalment>  $query
     */
    public function scopeUnpaidAndDue(Builder $query): void
    {
        $query->whereNull('cancelled_at')
            ->whereNotNull('due_recorded_at')
            ->whereRaw('amount > (select coalesce(sum(payments.amount), 0) from payments where payments.instalment_id = instalments.id and payments.voided_at is null)');
    }

    /**
     * The sum of payments that are not voided. Uses the loaded `payments`
     * relation when present.
     */
    public function paidAmount(): int
    {
        return $this->relationLoaded('payments')
            ? (int) $this->payments->reject(fn (Payment $payment) => $payment->isVoided())->sum('amount')
            : (int) $this->payments()->valid()->sum('amount');
    }

    public function unpaidAmount(): int
    {
        return max(0, $this->amount - $this->paidAmount());
    }

    /**
     * Derived status (02 §3.5), from the valid payments unless given.
     */
    public function status(?int $paid = null): InstalmentStatus
    {
        $paid ??= $this->paidAmount();

        if ($this->isCancelled()) {
            return InstalmentStatus::Cancelled;
        }

        if ($paid >= $this->amount) {
            return InstalmentStatus::Paid;
        }

        $due = $this->dueDate();

        if ($due === null) {
            return $paid > 0 ? InstalmentStatus::PartiallyPaid : InstalmentStatus::Scheduled;
        }

        if ($paid > 0) {
            return InstalmentStatus::PartiallyPaid;
        }

        return $due->lt(Wib::today()) ? InstalmentStatus::Overdue : InstalmentStatus::Due;
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * Every payment recorded on it, voided ones included (PAY-009).
     *
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderBy('paid_on')->orderBy('id');
    }

    /**
     * @return BelongsTo<Stage, $this>
     */
    public function stage(): BelongsTo
    {
        return $this->belongsTo(Stage::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'kind' => InstalmentKind::class,
            'due_recorded_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }
}
