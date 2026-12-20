<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CertificateTemplate extends Model
{
    protected $fillable = [
        'user_id',
        'subject_id',
        'title',
        'background_path',
        'orientation',
        'name_x',
        'name_y',
        'name_font_size',
        'name_color',
        'show_score',
        'score_x',
        'score_y',
        'score_font_size',
        'score_color',
        'show_date',
        'date_x',
        'date_y',
        'date_font_size',
        'date_color',
    ];

    protected $casts = [
        'show_score' => 'boolean',
        'show_date' => 'boolean',
        'name_x' => 'float',
        'name_y' => 'float',
        'score_x' => 'float',
        'score_y' => 'float',
        'date_x' => 'float',
        'date_y' => 'float',
    ];

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(StudentCertificate::class);
    }
}
