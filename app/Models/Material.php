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
        'public_token',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'file_size_bytes' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (Material $material) {
            if (!$material->public_token && str_starts_with($material->file_type, 'youtube_video')) {
                $material->public_token = \Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(24));
            }
        });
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
