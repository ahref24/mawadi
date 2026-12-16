<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Meter-reader accounts used by the legacy mobile endpoints in `mawadiapp/`.
 */
class MobileAccount extends Model
{
    protected $guarded = [];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }
}
