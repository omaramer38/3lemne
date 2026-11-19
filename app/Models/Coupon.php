<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Coupon extends Model
{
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
            'expires_at' => 'datetime',
        ];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function isActive(): bool
    {
        if ($this->status !== 'active') {
            return false;
        }

        if ($this->expires_at instanceof Carbon && $this->expires_at->isPast()) {
            return false;
        }

        return $this->remainingRedemptions() > 0;
    }

    public function remainingRedemptions(): int
    {
        return max(0, $this->max_redemptions - $this->successfulRedemptionsCount());
    }

    public function successfulRedemptionsCount(): int
    {
        return $this->subscriptions()
            ->where('status', 'paid')
            ->count();
    }

    public function hasBeenUsedByUser(User $user): bool
    {
        return $this->subscriptions()
            ->where('user_id', $user->id)
            ->where('status', 'paid')
            ->exists();
    }
}
