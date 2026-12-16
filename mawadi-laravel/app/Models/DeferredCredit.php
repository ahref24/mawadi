<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeferredCredit extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'recorded_on' => 'date',
            'exported' => 'boolean',
        ];
    }

    public function consumer(): BelongsTo
    {
        return $this->belongsTo(Consumer::class);
    }

    /**
     * Open balances. Legacy `exportme = 'Y'` means the row is still active.
     */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('exported', true)->where('amount', '>', 0);
    }
}
