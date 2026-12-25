<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SystemTutorial extends Model
{
    public const ACTIVE_LIST_CACHE_KEY = 'system_tutorials:active_list';

    protected static function booted(): void
    {
        $forget = static fn () => Cache::forget(self::ACTIVE_LIST_CACHE_KEY);

        static::saved($forget);
        static::deleted($forget);
    }

    /**
     * Fetch active tutorials cached under a single shared key across all teachers.
     * Safe for both database/file cache (shared hosting) and Redis (VPS).
     */
    public static function activeCachedList()
    {
        return Cache::remember(
            self::ACTIVE_LIST_CACHE_KEY,
            now()->addMinutes(10),
            fn () => static::query()
                ->where('is_active', 1)
                ->latest()
                ->get(['id', 'title', 'description', 'video_url', 'order', 'target_user_id', 'is_active', 'created_at'])
        );
    }

    public static function latestForUser(int $userId): ?self
    {
        return static::activeCachedList()->first(
            fn (self $tutorial) => $tutorial->target_user_id === null || (int) $tutorial->target_user_id === $userId
        );
    }

    public static function allForUser(int $userId)
    {
        return static::activeCachedList()
            ->filter(fn (self $tutorial) => $tutorial->target_user_id === null || (int) $tutorial->target_user_id === $userId)
            ->sortBy([
                ['order', 'asc'],
                ['created_at', 'desc'],
            ])
            ->values();
    }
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

    public function targetUser()
    {
        return $this->belongsTo(User::class, 'target_user_id');
    }

    public function getYoutubeIdAttribute(): ?string
    {
        $url = $this->video_url;
        $pattern = '/^(?:https?:\/\/)?(?:www\.)?(?:youtu\.be\/|youtube\.com\/(?:embed\/|v\/|watch\?v=|watch\?.+&v=))(([a-zA-Z0-9_-]{11}))/i';
        
        if (preg_match($pattern, $url, $matches)) {
            return $matches[1];
        }

        return null;
    }
}
