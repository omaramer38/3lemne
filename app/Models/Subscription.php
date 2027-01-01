<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;

class Subscription extends Model
{
    use SoftDeletes;

    protected static function booted(): void
    {
        $forget = static function (self $subscription): void {
            if ($subscription->user_id) {
                Cache::forget("user_subscription:{$subscription->user_id}");
            }
            Cache::forget('admin_pending_subscriptions_count');
            Cache::forget('admin_teachers_directory_overview');
            Cache::forget('admin:subscriptions_overview_stats:v2');
        };

        static::creating(function (self $subscription): void {
            if ($subscription->duration_days_snapshot === null && $subscription->plan_id) {
                $days = Plan::whereKey($subscription->plan_id)->value('duration_days');
                if ($days !== null) {
                    $subscription->duration_days_snapshot = (int) $days;
                }
            }
        });

        static::saved($forget);
        static::deleted($forget);
        static::restored($forget);
    }

    /**
     * Resolve and cache the user's CURRENTLY active paid subscription (with plan).
     * Never returns a future subscription (started_at > now), caps TTL to ended_at,
     * and checks the O(1) plan_cache_version marker so plan updates propagate immediately.
     */
    public static function resolveActiveForUser(User $user): ?self
    {
        $cacheKey = "user_subscription:{$user->id}";
        $now = \Carbon\Carbon::now();

        $cached = Cache::get($cacheKey);
        if ($cached instanceof self) {
            $currentPlanVersion = (string) Cache::get("plan_cache_version:{$cached->plan_id}", '0');
            $cachedPlanVersion = (string) ($cached->getAttribute('_plan_cache_version') ?? '0');

            $stillValid = $cached->status === 'paid'
                && (! $cached->started_at || $cached->started_at->lte($now))
                && (! $cached->ended_at || $cached->ended_at->gt($now))
                && $cachedPlanVersion === $currentPlanVersion;

            if ($stillValid) {
                if (! $cached->relationLoaded('plan')) {
                    $cached->load('plan');
                }
                return $cached;
            }

            Cache::forget($cacheKey);
        }

        $active = $user->subscriptions()
            ->with('plan')
            ->where('status', 'paid')
            ->where(function ($q) use ($now) {
                $q->whereNull('started_at')->orWhere('started_at', '<=', $now);
            })
            ->where(function ($q) use ($now) {
                $q->whereNull('ended_at')->orWhere('ended_at', '>', $now);
            })
            ->orderBy('started_at')
            ->orderBy('id')
            ->first();

        if (! $active) {
            Cache::forget($cacheKey);
            return null;
        }

        $active->setAttribute(
            '_plan_cache_version',
            (string) Cache::get("plan_cache_version:{$active->plan_id}", '0')
        );

        $maxTtlSeconds = 600; // 10 minutes
        if ($active->ended_at) {
            $secondsLeft = max(1, (int) $now->diffInSeconds($active->ended_at, false));
            $ttlSeconds = min($maxTtlSeconds, $secondsLeft);
        } else {
            $ttlSeconds = $maxTtlSeconds;
        }

        Cache::put($cacheKey, $active, $now->copy()->addSeconds($ttlSeconds));

        return $active;
    }

    protected $fillable = [
        'user_id',
        'plan_id',
        'duration_days_snapshot',
        'coupon_id',
        'reference',
        'started_at',
        'ended_at',
        'method',
        'gateway',
        'status',
        'original_amount',
        'discount_amount',
        'amount',
        'gateway_reference',
        'gateway_transaction_id',
        'receipt_path',
        'sender_reference',
        'admin_note',
        'reviewed_at',
        'reviewed_by',
        'gateway_response',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'gateway_response' => 'array',
    ];

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class)->withTrashed();
    }
}
