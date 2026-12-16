<?php

namespace App\Models;

use Database\Factories\BillingFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One reading / billing cycle for a consumer.
 *
 * Legacy `mawadi_transaction.tran_show` values:
 *   Y  - open cycle row, waiting for a reading (one per active consumer)
 *   NP - reading captured, waiting for bill generation
 *   C  - bill generated, waiting for collection at the cashier
 *   P  - paid / collected
 *   N  - voided or superseded row
 *   DC - disconnected for non-payment (Phase 3); returns to C on reconnection
 */
class Billing extends Model
{
    /** @use HasFactory<BillingFactory> */
    use HasFactory;

    public const STATUS_OPEN = 'Y';

    public const STATUS_PENDING = 'NP';

    public const STATUS_FOR_CASHIER = 'C';

    public const STATUS_PAID = 'P';

    public const STATUS_VOID = 'N';

    public const STATUS_DISCONNECTED = 'DC';

    public const ACCOUNT_PAID = 'PAID';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'start_day' => 'integer',
            'prev_reading_date' => 'date',
            'new_reading_date' => 'date',
            'due_date' => 'date',
            'print_cashier_date' => 'date',
            'show_date' => 'date',
            'reading_entered_at' => 'datetime',
            'billed_at' => 'datetime',
            'prev_reading' => 'decimal:2',
            'new_reading' => 'decimal:2',
            'consume' => 'decimal:2',
            'rate' => 'decimal:2',
            'penalty' => 'decimal:2',
            'sc_discount' => 'decimal:2',
            'ft_discount' => 'decimal:2',
            'arrears' => 'decimal:2',
            'installment_balance' => 'decimal:2',
            'extra_materials' => 'decimal:2',
            'reg_or' => 'decimal:2',
            'reg_odc' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function consumer(): BelongsTo
    {
        return $this->belongsTo(Consumer::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function scopePaid(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PAID);
    }

    public function scopeUnpaid(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_PENDING, self::STATUS_FOR_CASHIER]);
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID || $this->account_status === self::ACCOUNT_PAID;
    }

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_OPEN;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isForCashier(): bool
    {
        return $this->status === self::STATUS_FOR_CASHIER;
    }

    public function canCaptureReading(): bool
    {
        return $this->isOpen() && $this->consumer_id !== null;
    }

    public function canGenerateBill(): bool
    {
        return $this->isPending() && $this->consumer_id !== null;
    }

    public function isDisconnected(): bool
    {
        return $this->status === self::STATUS_DISCONNECTED;
    }

    public function canCollect(): bool
    {
        return $this->isForCashier() && $this->consumer_id !== null;
    }

    public function scopeWithStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    /**
     * Amount due before the due date: rate minus discounts, plus balances.
     */
    public function totalDue(): float
    {
        return (float) $this->rate
            - (float) $this->sc_discount
            - (float) $this->ft_discount
            + (float) $this->arrears
            + (float) $this->installment_balance
            + (float) $this->extra_materials;
    }

    /**
     * Potential penalty printed on the invoice: 10% of the discounted base.
     */
    public function penaltyAfterDueDate(): float
    {
        $base = max(
            0,
            (float) $this->rate
                - (float) $this->sc_discount
                - (float) $this->ft_discount,
        );

        return round($base * 0.10, 2);
    }

    public function totalAfterDueDate(): float
    {
        return round($this->totalDue() + $this->penaltyAfterDueDate(), 2);
    }
}
