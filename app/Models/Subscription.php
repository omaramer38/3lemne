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
        };

        static::saved($forget);
        static::deleted($forget);
        static::restored($forget);
    }

    protected $fillable = [
        'user_id',
        'plan_id',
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
        return $this->belongsTo(Coupon::class);
    }
}
