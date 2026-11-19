<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuizQuestion extends Model
{
    protected $fillable = [
        'quiz_id',
        'question_id',
        'question_text',
        'points',
        'image_path',
        'question_order',
        'type',
        'model_answer',
    ];

    public function isEssay(): bool
    {
        return $this->type === 'essay';
    }

    public function isMultipleChoice(): bool
    {
        return $this->type !== 'essay';
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    /**
     * The bank question this quiz question was sourced from (if any).
     */
    public function bankQuestion(): BelongsTo
    {
        return $this->belongsTo(Question::class, 'question_id');
    }

    public function options(): HasMany
    {
        return $this->hasMany(QuizOption::class)->orderBy('option_order');
    }

    public function responses(): HasMany
    {
        return $this->hasMany(QuizResponse::class);
    }
}
