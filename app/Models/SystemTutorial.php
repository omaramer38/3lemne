<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class SystemTutorial extends Model
{
    public const ACTIVE_LIST_CACHE_KEY = 'system_tutorials:active_list';

    public const HAS_ACTIVE_TARGETED_CACHE_KEY = 'system_tutorials:has_active_targeted';

    public const YOUTUBE_URL_REGEX = '/^(?:https?:\/\/)?(?:www\.|m\.)?(?:youtu\.be\/|youtube\.com\/(?:embed\/|v\/|shorts\/|watch\?v=|watch\?.+&v=))([a-zA-Z0-9_-]{11})(?:[?&#\/]|$)/i';

    protected $fillable = [
        'title',
        'description',
        'video_url',
        'order',
        'is_active',
        'target_user_id',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'order' => 'integer',
        'target_user_id' => 'integer',
    ];

    protected static function booted(): void
    {
        $forget = static fn () => static::forgetActiveCache();

        static::saved($forget);
        static::deleted($forget);
    }

    public static function forgetActiveCache(): void
    {
        Cache::forget(self::ACTIVE_LIST_CACHE_KEY);
        Cache::forget(self::HAS_ACTIVE_TARGETED_CACHE_KEY);
    }

    /**
     * Cache ONLY active GLOBAL tutorials under one shared key across all teachers.
     * Teacher-specific tutorials are never stored inside the shared cache key.
     * Safe for both Hostinger database/file cache and VPS Redis.
     */
    public static function activeCachedList(): Collection
    {
        return Cache::remember(
            self::ACTIVE_LIST_CACHE_KEY,
            now()->addMinutes(10),
            fn () => static::query()
                ->where('is_active', true)
                ->whereNull('target_user_id')
                ->orderBy('order', 'asc')
                ->orderBy('created_at', 'desc')
                ->get(['id', 'title', 'description', 'video_url', 'order', 'target_user_id', 'is_active', 'created_at'])
        );
    }

    public static function hasActiveTargetedTutorials(): bool
    {
        return (bool) Cache::remember(
            self::HAS_ACTIVE_TARGETED_CACHE_KEY,
            now()->addMinutes(10),
            fn () => static::query()
                ->where('is_active', true)
                ->whereNotNull('target_user_id')
                ->exists()
        );
    }

    /**
     * Unified ordering: order ASC, created_at DESC.
     */
    public static function allForUser(int $userId): Collection
    {
        $tutorials = static::activeCachedList();

        if (static::hasActiveTargetedTutorials()) {
            $targeted = static::query()
                ->where('is_active', true)
                ->where('target_user_id', $userId)
                ->orderBy('order', 'asc')
                ->orderBy('created_at', 'desc')
                ->get(['id', 'title', 'description', 'video_url', 'order', 'target_user_id', 'is_active', 'created_at']);

            if ($targeted->isNotEmpty()) {
                $tutorials = $tutorials->concat($targeted)
                    ->sortBy([
                        ['order', 'asc'],
                        ['created_at', 'desc'],
                    ])
                    ->values();
            }
        }

        return $tutorials;
    }

    public static function latestForUser(int $userId): ?self
    {
        $firstGlobal = static::activeCachedList()->first();

        if (! static::hasActiveTargetedTutorials()) {
            return $firstGlobal;
        }

        $firstTargeted = static::query()
            ->where('is_active', true)
            ->where('target_user_id', $userId)
            ->orderBy('order', 'asc')
            ->orderBy('created_at', 'desc')
            ->first(['id', 'title', 'description', 'video_url', 'order', 'target_user_id', 'is_active', 'created_at']);

        if (! $firstGlobal) {
            return $firstTargeted;
        }
        if (! $firstTargeted) {
            return $firstGlobal;
        }

        if ($firstTargeted->order < $firstGlobal->order) {
            return $firstTargeted;
        }
        if ($firstTargeted->order === $firstGlobal->order && $firstTargeted->created_at > $firstGlobal->created_at) {
            return $firstTargeted;
        }

        return $firstGlobal;
    }

    public function targetUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'target_user_id');
    }

    public function getYoutubeIdAttribute(): ?string
    {
        if (! is_string($this->video_url) || $this->video_url === '') {
            return null;
        }

        if (preg_match(self::YOUTUBE_URL_REGEX, $this->video_url, $matches)) {
            return $matches[1];
        }

        return null;
    }
}
