<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemTutorial extends Model
{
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
