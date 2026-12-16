<?php

namespace App\Models;

use Database\Factories\ConsumerFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Consumer extends Model
{
    /** @use HasFactory<ConsumerFactory> */
    use HasFactory;

    public const TYPE_RESIDENTIAL = 'Residential';

    public const TYPE_COMMERCIAL = 'Commercial';

    public const TYPE_GOVERNMENT = 'Government';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_registered' => 'boolean',
            'has_senior_discount' => 'boolean',
            'has_franchise_discount' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function billings(): HasMany
    {
        return $this->hasMany(Billing::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function receivables(): HasMany
    {
        return $this->hasMany(Receivable::class);
    }

    public function deferredCredits(): HasMany
    {
        return $this->hasMany(DeferredCredit::class);
    }

    public function extraMaterials(): HasMany
    {
        return $this->hasMany(ExtraMaterialCounter::class);
    }

    public function isResidential(): bool
    {
        return $this->consumer_type === self::TYPE_RESIDENTIAL;
    }
}
