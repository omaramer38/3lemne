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
        'has_protected_video',
        'video_storage_gb',
        'video_bandwidth_gb',
        'max_video_views_per_student',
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
            'has_protected_video' => 'boolean',
            'video_storage_gb' => 'decimal:2',
            'video_bandwidth_gb' => 'decimal:2',
            'max_video_views_per_student' => 'integer',
        ];
    }

    public function getVideoStorageLimitBytesAttribute(): int
    {
        return (int) round(((float) $this->video_storage_gb) * 1024 * 1024 * 1024);
    }

    public function getVideoBandwidthLimitBytesAttribute(): int
    {
        return (int) round(((float) $this->video_bandwidth_gb) * 1024 * 1024 * 1024);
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

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function getFinalPriceAttribute(): int
    {
        if ($this->discount_percentage <= 0) {
            return (int) $this->price;
        }

        return (int) round($this->price - ($this->price * ((float) $this->discount_percentage / 100)));
    }
}
