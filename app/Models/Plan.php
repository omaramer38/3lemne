<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    protected $fillable = [
        'name',
        'description',
        'max_students',
        'max_files',
        'storage_limit_mb',
        'time_for_expire',
        'price',
        'discount_percentage',
        'duration_days',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'time_for_expire' => 'datetime',
            'discount_percentage' => 'decimal:2',
            'duration_days' => 'integer',
        ];
    }

    public function getStorageLimitBytesAttribute(): int
    {
        return ((int) $this->storage_limit_mb) * 1024 * 1024;
    }

    public function getStorageLimitGbAttribute(): float
    {
        return round(((int) $this->storage_limit_mb) / 1024, 2);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function getFinalPriceAttribute(): int
    {
        if ($this->discount_percentage <= 0) {
            return (int) $this->price;
        }

        return (int) round($this->price - ($this->price * ((float) $this->discount_percentage / 100)));
    }
}
