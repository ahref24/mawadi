<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    /**
     * Legacy `cash_collection.payment_status` values:
     *   AR  - arrears/billing collection
     *   OR  - other receivables (registration fees)
     *   ODC - other deferred credits
     *   OBI - other business income (walk-in and reconnection fees)
     */
    public const STATUS_BILLING = 'AR';

    public const STATUS_REGISTRATION = 'OR';

    public const STATUS_DEFERRED = 'ODC';

    public const STATUS_OTHER = 'OBI';

    public const RECONNECTION_FEE = 100.0;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'penalty' => 'decimal:2',
            'rate' => 'decimal:2',
            'installment_balance' => 'decimal:2',
            'arrears' => 'decimal:2',
            'sc_discount' => 'decimal:2',
            'ft_discount' => 'decimal:2',
            'extra_materials' => 'decimal:2',
            'tendered_amount' => 'decimal:2',
            'change_amount' => 'decimal:2',
            'paid_on' => 'date',
            'paid_at' => 'datetime',
            'exported' => 'boolean',
        ];
    }

    public function consumer(): BelongsTo
    {
        return $this->belongsTo(Consumer::class);
    }

    public function billing(): BelongsTo
    {
        return $this->belongsTo(Billing::class);
    }
}
