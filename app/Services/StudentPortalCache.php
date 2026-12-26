<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Student;
use Illuminate\Support\Facades\Cache;

class StudentPortalCache
{
    public const QUIZ_BADGE_TTL_MINUTES = 2;
    public const SHARED_SUBJECT_TTL_MINUTES = 2;
    public const HUB_ITEMS_LIMIT = 40;

    /**
     * Shared cache of active quizzes for a subject (1 cache key serves ALL 2,000+ students).
     * Safe for Hostinger database/file cache and VPS Redis (no Cache::tags).
     */
    public static function subjectQuizzes(int $subjectId): array
    {
        $key = "subject:{$subjectId}:active_quizzes_hub";

        return Cache::remember($key, now()->addMinutes(self::SHARED_SUBJECT_TTL_MINUTES), function () use ($subjectId) {
            return Quiz::query()
                ->where('subject_id', $subjectId)
                ->where('is_active', true)
                ->with(['groups:id'])
                ->orderByDesc('start_time')
                ->limit(self::HUB_ITEMS_LIMIT)
                ->get(['id', 'subject_id', 'title', 'start_time', 'end_time', 'duration_minutes', 'total_score'])
                ->map(function (Quiz $quiz) {
                    $groupWindows = [];
                    foreach ($quiz->groups as $group) {
                        $groupWindows[$group->id] = [
                            'start_time' => $group->pivot?->start_time,
                            'end_time' => $group->pivot?->end_time,
                        ];
                    }

                    return [
                        'id' => (int) $quiz->id,
                        'subject_id' => (int) $quiz->subject_id,
                        'title' => (string) $quiz->title,
                        'start_time' => $quiz->start_time?->toIso8601String(),
                        'end_time' => $quiz->end_time?->toIso8601String(),
                        'duration_minutes' => (int) $quiz->duration_minutes,
                        'total_score' => (float) ($quiz->total_score ?? 0),
                        'groups' => $groupWindows,
                    ];
                })
                ->all();
        });
    }

    /**
     * Shared cache of active assignments for a subject (1 cache key serves ALL 2,000+ students).
     */
    public static function subjectAssignments(int $subjectId): array
    {
        $key = "subject:{$subjectId}:active_assignments_hub";

        return Cache::remember($key, now()->addMinutes(self::SHARED_SUBJECT_TTL_MINUTES), function () use ($subjectId) {
            return Assignment::query()
                ->where('subject_id', $subjectId)
                ->where('is_active', true)
                ->with(['groups:id'])
                ->orderByDesc('due_time')
                ->limit(self::HUB_ITEMS_LIMIT)
                ->get(['id', 'subject_id', 'title', 'start_time', 'due_time', 'total_points'])
                ->map(fn (Assignment $assignment) => [
                    'id' => (int) $assignment->id,
                    'subject_id' => (int) $assignment->subject_id,
                    'title' => (string) $assignment->title,
                    'start_time' => $assignment->start_time?->toIso8601String(),
                    'due_time' => $assignment->due_time?->toIso8601String(),
                    'total_points' => (float) ($assignment->total_points ?? 0),
                    'group_ids' => $assignment->groups->pluck('id')->map(fn ($id) => (int) $id)->all(),
                ])
                ->all();
        });
    }

    /**
     * Cached summary of active/upcoming untaken quizzes for the student navigation badge.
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

    public static function forgetSubjectQuizzes(int $subjectId): void
    {
        Cache::forget("subject:{$subjectId}:active_quizzes_hub");
    }

    public static function forgetSubjectAssignments(int $subjectId): void
    {
        Cache::forget("subject:{$subjectId}:active_assignments_hub");
    }
}
