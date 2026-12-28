<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Cache;

class Announcement extends Model
{
    public const ACTIVE_LIST_CACHE_KEY = 'announcements:active_list';

    protected static function booted(): void
    {
        static::saved(static fn () => static::forgetActiveCache());
        static::deleted(static fn () => static::forgetActiveCache());
    }

    public static function forgetActiveCache(): void
    {
        Cache::forget(self::ACTIVE_LIST_CACHE_KEY);
    }

    /**
     * Load all active announcements from ONE shared cache key.
     */
    public static function getActiveCachedList(): array
    {
        return Cache::remember(
            self::ACTIVE_LIST_CACHE_KEY,
            now()->addMinutes(10),
            fn () => static::query()
                ->where('is_active', true)
                ->with('users:id')
                ->latest()
                ->get(['id', 'message', 'type', 'target_type', 'target_plan_id', 'target_user_id', 'created_at'])
                ->map(fn (self $a) => [
                    'id' => $a->id,
                    'message' => $a->message,
                    'type' => $a->type,
                    'target_type' => $a->target_type,
                    'target_plan_id' => $a->target_plan_id,
                    'target_user_id' => $a->target_user_id,
                    'created_at' => $a->created_at?->toIso8601String(),
                    'manual_user_ids' => $a->target_type === 'manual'
                        ? $a->users->pluck('id')->map(fn ($id) => (int) $id)->all()
                        : [],
                ])
                ->all()
        );
    }

    /**
     * Latest active global announcement (or latest active announcement) for the admin dashboard.
     */
    public static function latestActiveForAdmin(): ?array
    {
        $entries = static::getActiveCachedList();

        foreach ($entries as $entry) {
            if ($entry['target_type'] === 'all') {
                return $entry;
            }
        }

        return $entries[0] ?? null;
    }

    /**
     * Resolve the latest active announcement applicable to a user from ONE shared cache key.
     * Avoids per-user cache explosion on both database/file cache (shared hosting) and Redis (VPS).
     */
    public static function latestForUser(User $user): ?array
    {
        $entries = static::getActiveCachedList();

        foreach ($entries as $entry) {
            if ($entry['target_type'] === 'all') {
                return $entry;
            }
            if ($entry['target_type'] === 'plan' && $user->plan_id && (int) $entry['target_plan_id'] === (int) $user->plan_id) {
                return $entry;
            }
            if ($entry['target_type'] === 'manual' && in_array((int) $user->id, $entry['manual_user_ids'], true)) {
                return $entry;
            }
            if ($entry['target_user_id'] && (int) $entry['target_user_id'] === (int) $user->id) {
                return $entry;
            }
        }

        return null;
    }
    protected $fillable = [
        'message',
        'type',
        'is_active',
        'target_type',
        'target_plan_id',
        'target_user_id',
    ];

    public function targetUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'target_user_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'target_plan_id');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }
}
