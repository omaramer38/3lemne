<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class QuizAttempt extends Model
{
    protected $fillable = [
        'access_token',
        'quiz_id',
        'student_id',
        'user_id',
        'started_at',
        'submitted_at',
        'score',
        'status',
        'essay_grading_status',
        'is_completed',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'submitted_at' => 'datetime',
        'is_completed' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (QuizAttempt $attempt) {
            if (!$attempt->access_token) {
                $attempt->access_token = Str::lower(Str::random(32));
            }
        });

        static::created(function (QuizAttempt $attempt) {
            if ($attempt->quiz_id && $attempt->status !== 'absent') {
                DB::table('quizzes')
                    ->where('id', $attempt->quiz_id)
                    ->increment('attempts_count');
            }
        });

        static::updated(function (QuizAttempt $attempt) {
            if (!$attempt->quiz_id || !$attempt->wasChanged('status')) {
                return;
            }

            $oldStatus = $attempt->getOriginal('status');
            $newStatus = $attempt->status;

            if ($oldStatus === 'absent' && $newStatus !== 'absent') {
                DB::table('quizzes')
                    ->where('id', $attempt->quiz_id)
                    ->increment('attempts_count');
            } elseif ($oldStatus !== 'absent' && $newStatus === 'absent') {
                static::decrementQuizAttemptsCount((int) $attempt->quiz_id);
            }
        });

        static::deleted(function (QuizAttempt $attempt) {
            if ($attempt->quiz_id && $attempt->status !== 'absent') {
                static::decrementQuizAttemptsCount((int) $attempt->quiz_id);
            }
        });
    }

    protected static function decrementQuizAttemptsCount(int $quizId): void
    {
        $expr = DB::getDriverName() === 'sqlite'
            ? 'MAX(attempts_count - 1, 0)'
            : 'GREATEST(attempts_count - 1, 0)';

        DB::table('quizzes')
            ->where('id', $quizId)
            ->update(['attempts_count' => DB::raw($expr)]);
    }

    public function scopeLive($query)
    {
        $now = \Carbon\Carbon::now()->toDateTimeString();
        $isSqlite = DB::getDriverName() === 'sqlite';

        return $query->where('quiz_attempts.is_completed', false)
            ->whereNotNull('quiz_attempts.started_at')
            ->where('quiz_attempts.started_at', '<=', $now)
            ->whereExists(function ($sub) use ($now, $isSqlite) {
                $sub->select(DB::raw(1))
                    ->from('quizzes')
                    ->whereColumn('quizzes.id', 'quiz_attempts.quiz_id')
                    ->whereNull('quizzes.deleted_at')
                    ->whereRaw(
                        $isSqlite
                            ? "datetime(quiz_attempts.started_at, '+' || quizzes.duration_minutes || ' minutes') > ?"
                            : 'DATE_ADD(quiz_attempts.started_at, INTERVAL quizzes.duration_minutes MINUTE) > ?',
                        [$now]
                    );
            });
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function responses(): HasMany
    {
        return $this->hasMany(QuizResponse::class);
    }

    public function getCorrectAnswersCount(): int
    {
        return $this->questionScoringResults()
            ->where('is_correct', true)
            ->count();
    }

    public function calculateScore(): float
    {
        $rawScore = (float) $this->questionScoringResults()->sum('earned_points');

        // Safety cap: score can NEVER exceed the quiz total_score
        $maxScore = (float) ($this->quiz?->total_score ?? DB::table('quizzes')->where('id', $this->quiz_id)->value('total_score') ?? 0);

        return $maxScore > 0 ? min($rawScore, $maxScore) : $rawScore;
    }

    /**
     * Recalculate score from responses and persist to DB.
     * Use this to fix corrupted scores after code changes.
     */
    public function recalculateAndSave(): void
    {
        $this->update(['score' => $this->calculateScore()]);
    }

    public function questionScoringResults(): Collection
    {
        $questions = DB::table('quiz_questions')
            ->where('quiz_id', $this->quiz_id)
            ->select(['id', 'points', 'type', 'model_answer'])
            ->get()
            ->keyBy('id');

        if ($questions->isEmpty()) {
            return collect();
        }

        $questionIds = $questions->keys();

        // Get ALL correct option IDs per question for MCQs
        $correctOptionIdsByQuestion = DB::table('quiz_options')
            ->whereIn('quiz_question_id', $questionIds)
            ->where('is_correct', true)
            ->select(['quiz_question_id', 'id'])
            ->orderBy('id')
            ->get()
            ->groupBy('quiz_question_id')
            ->map(fn ($options) => $options->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->all());

        // Get ALL selected option IDs per question (supports multi-select)
        $selectedOptionIdsByQuestion = DB::table('quiz_responses')
            ->where('quiz_attempt_id', $this->id)
            ->whereIn('quiz_question_id', $questionIds)
            ->whereNotNull('quiz_option_id')
            ->select(['quiz_question_id', 'quiz_option_id'])
            ->orderBy('quiz_option_id')
            ->get()
            ->groupBy('quiz_question_id')
            ->map(fn ($responses) => $responses->pluck('quiz_option_id')->map(fn ($id) => (int) $id)->unique()->sort()->values()->all());

        // Get ALL essay responses
        $essayResponsesByQuestion = DB::table('quiz_responses')
            ->where('quiz_attempt_id', $this->id)
            ->whereIn('quiz_question_id', $questionIds)
            ->whereNotNull('text_response')
            ->select(['quiz_question_id', 'text_response', 'score', 'ai_feedback', 'is_manually_graded'])
            ->get()
            ->keyBy('quiz_question_id');

        return $questions->map(function ($question) use ($correctOptionIdsByQuestion, $selectedOptionIdsByQuestion, $essayResponsesByQuestion) {
            if (($question->type ?? 'multiple_choice') === 'essay') {
                $essay = $essayResponsesByQuestion->get($question->id);
                $earnedPoints = $essay && $essay->score !== null ? (float) $essay->score : 0.0;
                $maxPoints = (float) $question->points;
                $isCorrect = $maxPoints > 0 ? $earnedPoints >= $maxPoints : false;
                $isPartiallyCorrect = $earnedPoints > 0 && $earnedPoints < $maxPoints;

                return (object) [
                    'question_id' => (int) $question->id,
                    'type' => 'essay',
                    'points' => $maxPoints,
                    'earned_points' => $earnedPoints,
                    'is_correct' => $isCorrect,
                    'is_partially_correct' => $isPartiallyCorrect,
                    'text_response' => $essay?->text_response ?? '',
                    'model_answer' => $question->model_answer ?? '',
                    'ai_feedback' => $essay?->ai_feedback ?? '',
                    'is_manually_graded' => (bool) ($essay?->is_manually_graded ?? false),
                    'selected_option_ids' => [],
                    'correct_option_ids' => [],
                ];
            }

            $correctOptionIds = $correctOptionIdsByQuestion->get($question->id, []);
            $selectedOptionIds = $selectedOptionIdsByQuestion->get($question->id, []);

            $isCorrect = !empty($correctOptionIds) && $selectedOptionIds === $correctOptionIds;
            $isPartiallyCorrect = !$isCorrect && !empty($selectedOptionIds) && count(array_intersect($selectedOptionIds, $correctOptionIds)) > 0;
            $earnedPoints = $isCorrect ? (float) $question->points : 0.0;

            return (object) [
                'question_id' => (int) $question->id,
                'type' => 'multiple_choice',
                'points' => (float) $question->points,
                'earned_points' => $earnedPoints,
                'is_correct' => $isCorrect,
                'is_partially_correct' => $isPartiallyCorrect,
                'selected_option_ids' => $selectedOptionIds,
                'correct_option_ids' => $correctOptionIds,
            ];
        })->values();
    }

    public function getScorePercentageAttribute(): ?float
    {
        if ($this->score === null) {
            return null;
        }

        $totalScore = (float) ($this->quiz?->total_score ?? 0);

        if ($totalScore <= 0) {
            return null;
        }

        return ((float) $this->score / $totalScore) * 100;
    }

    public function allowedUntil()
    {
        $attemptDeadline = $this->started_at->copy()->addMinutes($this->quiz->duration_minutes);
        $quizDeadline = $this->quiz->getStudentTiming($this->student)->end_time;

        return $attemptDeadline->lt($quizDeadline)
            ? $attemptDeadline
            : $quizDeadline;
    }

    public function randomizedQuestions(): Collection
    {
        $quiz = $this->quiz->loadMissing('questions.options');

        return $quiz->questions
            ->map(function ($question) {
                $shuffledOptions = $question->options
                    ->sortBy(fn ($option) => sha1($this->access_token . '|option|' . $question->id . '|' . $option->id))
                    ->values();

                $question->setRelation('options', $shuffledOptions);

                return $question;
            })
            ->sortBy(fn ($question) => sha1($this->access_token . '|question|' . $question->id))
            ->values();
    }
}
