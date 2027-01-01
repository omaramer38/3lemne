<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class Coupon extends Model
{
    use SoftDeletes;

    public const STATS_CACHE_KEY = 'admin:coupons_overview_stats:v1';

    protected $fillable = [
        'code',
        'name',
        'description',
        'discount_percentage',
        'max_redemptions',
        'expires_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'discount_percentage' => 'decimal:2',
            'max_redemptions' => 'integer',
            'expires_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::STATS_CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::STATS_CACHE_KEY));
        static::restored(fn () => Cache::forget(self::STATS_CACHE_KEY));
    }

    protected function code(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => $value === null ? null : Str::upper(trim($value)),
        );
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at instanceof Carbon && $this->expires_at->isPast();
    }

    public function isExhausted(): bool
    {
        return $this->remainingRedemptions() <= 0;
    }

    public function computedStatus(): string
    {
        if ($this->status !== 'active') {
            return 'inactive';
        }

        if ($this->isExpired()) {
            return 'expired';
        }

        if ($this->isExhausted()) {
            return 'exhausted';
        }

        return 'active';
    }

    public function isActive(): bool
    {
        return $this->computedStatus() === 'active';
    }

    public function remainingRedemptions(): int
    {
        return max(0, (int) $this->max_redemptions - $this->successfulRedemptionsCount());
    }

    public function successfulRedemptionsCount(): int
    {
        if (array_key_exists('successful_redemptions_count', $this->attributes)) {
            return (int) $this->attributes['successful_redemptions_count'];
        }

        return $this->subscriptions()
            ->where('status', 'paid')
            ->count();
    }

    public function pendingRedemptionsCount(): int
    {
        if (array_key_exists('pending_redemptions_count', $this->attributes)) {
            return (int) $this->attributes['pending_redemptions_count'];
        }

        return $this->subscriptions()
            ->where('status', 'pending')
            ->count();
    }

    public function hasBeenUsedByUser(User $user, ?int $excludeSubscriptionId = null): bool
    {
        return $this->subscriptions()
            ->where('user_id', $user->id)
            ->where('status', 'paid')
            ->when($excludeSubscriptionId !== null, fn ($q) => $q->where('id', '!=', $excludeSubscriptionId))
            ->exists();
    }

    public function hasPendingByUser(User $user): bool
    {
        return $this->subscriptions()
            ->where('user_id', $user->id)
            ->where('status', 'pending')
            ->exists();
    }
}
