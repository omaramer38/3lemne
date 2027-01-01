<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Cache;

class Announcement extends Model
{
    public const ACTIVE_LIST_CACHE_KEY = 'announcements:active_list';

    public const HAS_ACTIVE_MANUAL_CACHE_KEY = 'announcements:has_active_manual';

    protected $fillable = [
        'message',
        'type',
        'is_active',
        'target_type',
        'target_plan_id',
        'target_user_id',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(static fn () => static::forgetActiveCache());
        static::deleted(static fn () => static::forgetActiveCache());
    }

    public static function forgetActiveCache(): void
    {
        Cache::forget(self::ACTIVE_LIST_CACHE_KEY);
        Cache::forget(self::HAS_ACTIVE_MANUAL_CACHE_KEY);
    }

    public static function hasActiveManualAnnouncements(): bool
    {
        return (bool) Cache::remember(
            self::HAS_ACTIVE_MANUAL_CACHE_KEY,
            now()->addMinutes(10),
            fn () => static::query()
                ->where('is_active', true)
                ->where(function ($q) {
                    $q->where('target_type', 'manual')
                        ->orWhereNotNull('target_user_id');
                })
                ->exists()
        );
    }

    /**
     * Cache ONLY lightweight active broadcast metadata (global & plan-targeted).
     * Manual recipient ID lists are never stored inside the shared cache key
     * so cache size stays tiny on both Hostinger database/file cache and Redis VPS.
     */
    public static function getActiveCachedList(): array
    {
        return Cache::remember(
            self::ACTIVE_LIST_CACHE_KEY,
            now()->addMinutes(10),
            fn () => static::query()
                ->where('is_active', true)
                ->whereIn('target_type', ['all', 'plan'])
                ->latest()
                ->get(['id', 'message', 'type', 'target_type', 'target_plan_id', 'target_user_id', 'created_at'])
                ->map(fn (self $a) => self::formatEntry($a))
                ->all()
        );
    }

    private static function formatEntry(self $a): array
    {
        return [
            'id' => $a->id,
            'message' => $a->message,
            'type' => $a->type,
            'target_type' => $a->target_type,
            'target_plan_id' => $a->target_plan_id,
            'target_user_id' => $a->target_user_id,
            'created_at' => $a->created_at?->toIso8601String(),
        ];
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

        if ($entries !== []) {
            return $entries[0];
        }

        $latestAny = static::query()
            ->where('is_active', true)
            ->latest()
            ->first(['id', 'message', 'type', 'target_type', 'target_plan_id', 'target_user_id', 'created_at']);

        return $latestAny ? self::formatEntry($latestAny) : null;
    }

    /**
     * Resolve the highest-priority active announcement applicable to a user.
     * Priority: manual/direct user targeting > plan targeting > global announcement.
     * Never silently drops older active announcements beyond a fixed cap.
     */
    public static function latestForUser(User $user): ?array
    {
        if (static::hasActiveManualAnnouncements()) {
            $manualMatch = static::query()
                ->where('is_active', true)
                ->where(function ($q) use ($user) {
                    $q->where('target_user_id', $user->id)
                        ->orWhere(function ($sub) use ($user) {
                            $sub->where('target_type', 'manual')
                                ->whereHas('users', fn ($u) => $u->where('users.id', $user->id));
                        });
                })
                ->latest()
                ->first(['id', 'message', 'type', 'target_type', 'target_plan_id', 'target_user_id', 'created_at']);

            if ($manualMatch) {
                return self::formatEntry($manualMatch);
            }
        }

        $entries = static::getActiveCachedList();
        $globalMatch = null;

        foreach ($entries as $entry) {
            if ($entry['target_type'] === 'plan' && $user->plan_id && (int) $entry['target_plan_id'] === (int) $user->plan_id) {
                return $entry;
            }

            if ($globalMatch === null && $entry['target_type'] === 'all') {
                $globalMatch = $entry;
            }
        }

        return $globalMatch;
    }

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
