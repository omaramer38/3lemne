<?php

namespace App\Services;

use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Student;
use Illuminate\Support\Facades\Cache;

class StudentPortalCache
{
    public const QUIZ_BADGE_TTL_MINUTES = 2;

    /**
     * Cached summary of active/upcoming untaken quizzes for the student navigation badge.
     * Uses a minimal eager-loaded query set (zero N+1) and stores in Redis/Cache.
     */
    public static function quizNotificationSummary(Student $student): array
    {
        $key = "student:{$student->id}:quiz_badge_summary";

        return Cache::remember($key, now()->addMinutes(self::QUIZ_BADGE_TTL_MINUTES), function () use ($student) {
            $student->loadMissing('subjects:id');
            $subjectIds = $student->subjects->pluck('id');

            if ($subjectIds->isEmpty()) {
                return ['count' => 0, 'next_quiz' => null];
            }

            $now = now();

            $takenQuizIds = QuizAttempt::where('student_id', $student->id)
                ->where('is_completed', true)
                ->pluck('quiz_id')
                ->all();

            $quizzes = Quiz::whereIn('subject_id', $subjectIds)
                ->where('is_active', true)
                ->whereNotIn('id', $takenQuizIds)
                ->where('end_time', '>=', $now)
                ->with(['subject:id,name', 'groups'])
                ->orderBy('start_time')
                ->get()
                ->filter(fn (Quiz $quiz) => $quiz->appliesToStudent($student));

            $nextQuiz = $quizzes->first();

            return [
                'count' => $quizzes->count(),
                'next_quiz' => $nextQuiz ? [
                    'id' => $nextQuiz->id,
                    'title' => $nextQuiz->title,
                    'subject_id' => $nextQuiz->subject_id,
                    'subject_name' => $nextQuiz->subject->name ?? '',
                    'start_time' => $nextQuiz->start_time?->toIso8601String(),
                    'end_time' => $nextQuiz->end_time?->toIso8601String(),
                    'is_live' => $nextQuiz->start_time && $nextQuiz->start_time->lte($now),
                ] : null,
            ];
        });
    }

    public static function forgetStudent(int $studentId): void
    {
        Cache::forget("student:{$studentId}:quiz_badge_summary");
    }
}
