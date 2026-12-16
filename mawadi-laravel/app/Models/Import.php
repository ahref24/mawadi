<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Import extends Model
{
    public const TYPE_CONSUMERS = 'consumers';

    public const TYPE_TARIFFS = 'tariffs';

    public const TYPE_READINGS = 'readings';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'errors' => 'array',
            'imported' => 'integer',
            'updated' => 'integer',
            'skipped' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            self::TYPE_CONSUMERS => 'Consumers',
            self::TYPE_TARIFFS => 'Tariffs',
            self::TYPE_READINGS => 'Readings',
            default => ucfirst($this->type),
        };
    }
}
