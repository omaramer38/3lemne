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
     * Fetch the latest active tutorial applicable to the given user from a single shared cache key.
     * Safe for both database/file cache (shared hosting) and Redis (VPS).
     */
    public static function latestForUser(int $userId): ?self
    {
        $tutorials = Cache::remember(
            self::ACTIVE_LIST_CACHE_KEY,
            now()->addMinutes(10),
            fn () => static::query()
                ->where('is_active', 1)
                ->latest()
                ->get(['id', 'title', 'target_user_id', 'is_active', 'created_at'])
        );

        return $tutorials->first(
            fn (self $tutorial) => $tutorial->target_user_id === null || (int) $tutorial->target_user_id === $userId
        );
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
