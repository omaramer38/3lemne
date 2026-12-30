<?php

namespace App\Models;

use Illuminate\Support\Facades\Cache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Quiz extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'subject_id',
        'user_id',
        'public_token',
        'title',
        'description',
        'start_time',
        'end_time',
        'duration_minutes',
        'is_active',
        'total_score',
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'end_time' => 'datetime',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (Quiz $quiz) {
            if (!$quiz->public_token) {
                $quiz->public_token = Str::lower(Str::random(24));
            }
        });

        $flushCache = function (Quiz $quiz) {
            Cache::forget($quiz->public_cache_key);
            Cache::forget('admin:quizzes_overview_stats:v3');
            if ($quiz->subject_id) {
                \App\Services\StudentPortalCache::forgetSubjectQuizzes((int) $quiz->subject_id);
            }
        };

        static::saved($flushCache);
        static::deleted($flushCache);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(QuizQuestion::class)->orderBy('question_order');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(Group::class, 'group_quiz')
                    ->withPivot('start_time', 'end_time')
                    ->withTimestamps();
    }

    public function bankQuestions(): BelongsToMany
    {
        return $this->belongsToMany(Question::class, 'quiz_question')
            ->withTimestamps();
    }

    public function appliesToStudent(?Student $student = null): bool
    {
        if (!$this->relationLoaded('groups')) {
            $this->load('groups');
        }

        if ($this->groups->isEmpty()) {
            return true;
        }

        if (!$student) {
            return true;
        }

        if ($student->relationLoaded('subjects')) {
            $groupId = $student->subjects->firstWhere('id', $this->subject_id)?->pivot?->group_id;
        } else {
            $groupId = $student->subjects()
                ->whereKey($this->subject_id)
                ->value('student_subjects.group_id');
        }

        return $groupId && $this->groups->contains('id', $groupId);
    }

    public function getStudentTiming(?Student $student = null): object
    {
        $startTime = $this->start_time;
        $endTime = $this->end_time;

        if ($student) {
            if (!$this->relationLoaded('groups')) {
                $this->load('groups');
            }

            if ($student->relationLoaded('subjects')) {
                $groupId = $student->subjects->firstWhere('id', $this->subject_id)?->pivot?->group_id;
            } else {
                $groupId = $student->subjects()
                    ->whereKey($this->subject_id)
                    ->value('student_subjects.group_id');
            }

            if ($groupId) {
                $groupOverride = $this->groups->firstWhere('id', $groupId);

                if ($groupOverride?->pivot) {
                    $startTime = \Carbon\Carbon::parse($groupOverride->pivot->start_time);
                    $endTime = \Carbon\Carbon::parse($groupOverride->pivot->end_time);
                }
            }
        }

        return (object)[
            'start_time' => $startTime,
            'end_time' => $endTime,
        ];
    }

    public function isActive(): bool
    {
        return $this->is_active;
    }

    public function isStarted(?Student $student = null): bool
    {
        if ($student && !$this->appliesToStudent($student)) {
            return false;
        }

        return now()->gte($this->getStudentTiming($student)->start_time);
    }

    public function isEnded(?Student $student = null): bool
    {
        if ($student && !$this->appliesToStudent($student)) {
            return false;
        }

        return now()->gt($this->getStudentTiming($student)->end_time);
    }

    public function isOngoing(?Student $student = null): bool
    {
        return $this->isStarted($student) && !$this->isEnded($student);
    }

    public function getPublicUrlAttribute(): string
    {
        return route('public.quizzes.entry', $this->public_token);
    }

    public function getPublicCacheKeyAttribute(): string
    {
        return "public_quiz:{$this->id}";
    }
}
