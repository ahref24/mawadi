<?php

namespace App\Models;

use Database\Factories\TariffFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tariff extends Model
{
    /** @use HasFactory<TariffFactory> */
    use HasFactory;

    public const TYPE_RESIDENTIAL = 'residential';

    public const TYPE_COMMERCIAL = 'commercial';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'bracket' => 'integer',
            'consume' => 'integer',
            'rate' => 'decimal:2',
            'is_shown' => 'boolean',
        ];
    }

    public function scopeShown(Builder $query): Builder
    {
        return $query->where('is_shown', true);
    }

    public function scopeForType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    /**
     * Resolve the tariff row for a given consumption in cubic meters.
     */
    public static function rateFor(string $type, int $consume): ?float
    {
        $rate = static::query()
            ->forType($type)
            ->shown()
            ->where('consume', $consume)
            ->value('rate');

        return $rate === null ? null : (float) $rate;
    }
}
