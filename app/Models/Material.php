<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Material extends Model
{
    protected $table = 'materiales';

    protected $fillable = [
        'subject_id',
        'playlist_id',
        'name',
        'file_path',
        'file_size_bytes',
        'file_type',
        'provider',
        'external_video_id',
        'video_status',
        'video_duration_seconds',
        'max_views_per_student',
        'public_token',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'file_size_bytes' => 'integer',
        'video_duration_seconds' => 'integer',
        'max_views_per_student' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (Material $material) {
            if (!$material->public_token && in_array($material->file_type, ['youtube_video', 'bunny_video'], true)) {
                $material->public_token = \Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(24));
            }
        });
    }

    public function isVideo(): bool
    {
        return in_array($this->file_type, ['youtube_video', 'bunny_video'], true);
    }

    public function isBunnyVideo(): bool
    {
        return $this->file_type === 'bunny_video' && !empty($this->external_video_id);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function playlist(): BelongsTo
    {
        return $this->belongsTo(Playlist::class);
    }

    public function views(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(VideoView::class, 'material_id');
    }
}
