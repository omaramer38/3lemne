<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class StudentPortalCache
{
    public const QUIZ_BADGE_TTL_MINUTES = 2;
    public const SHARED_SUBJECT_TTL_MINUTES = 2;
    public const HUB_ITEMS_LIMIT = 40;

    /**
     * Batch-load active quizzes for multiple subjects in ONE Cache::many() call.
     * On cold cache misses, loads all missing subjects in ONE DB query.
     * Safe for Hostinger database/file cache and VPS Redis (no Cache::tags).
     *
     * @param  array<int>  $subjectIds
     * @return array<int, array<int, array<string, mixed>>>
     */
    public static function subjectQuizzesMany(array $subjectIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $subjectIds)));
        if (empty($ids)) {
            return [];
        }

        $keysBySubject = [];
        foreach ($ids as $id) {
            $keysBySubject[$id] = "subject:{$id}:active_quizzes_hub";
        }

        $cached = Cache::many(array_values($keysBySubject));
        $result = [];
        $missingIds = [];

        foreach ($keysBySubject as $id => $key) {
            if (array_key_exists($key, $cached) && is_array($cached[$key])) {
                $result[$id] = $cached[$key];
            } else {
                $missingIds[] = $id;
            }
        }

        if (! empty($missingIds)) {
            $grouped = Quiz::query()
                ->whereIn('subject_id', $missingIds)
                ->where('is_active', true)
                ->with(['groups:id'])
                ->orderByDesc('start_time')
                ->get(['id', 'subject_id', 'title', 'start_time', 'end_time', 'duration_minutes', 'total_score'])
                ->groupBy('subject_id');

            $ttl = now()->addMinutes(self::SHARED_SUBJECT_TTL_MINUTES);
            $toPut = [];

            foreach ($missingIds as $id) {
                $rows = ($grouped->get($id) ?? collect())
                    ->take(self::HUB_ITEMS_LIMIT)
                    ->map(function (Quiz $quiz) {
                        $groupWindows = [];
                        foreach ($quiz->groups as $group) {
                            $groupWindows[(int) $group->id] = [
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
                    ->values()
                    ->all();

                $result[$id] = $rows;
                $toPut[$keysBySubject[$id]] = $rows;
            }

            Cache::putMany($toPut, $ttl);
        }

        return $result;
    }

    /**
     * Batch-load active assignments for multiple subjects in ONE Cache::many() call.
     *
     * @param  array<int>  $subjectIds
     * @return array<int, array<int, array<string, mixed>>>
     */
    public static function subjectAssignmentsMany(array $subjectIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $subjectIds)));
        if (empty($ids)) {
            return [];
        }

        $keysBySubject = [];
        foreach ($ids as $id) {
            $keysBySubject[$id] = "subject:{$id}:active_assignments_hub";
        }

        $cached = Cache::many(array_values($keysBySubject));
        $result = [];
        $missingIds = [];

        foreach ($keysBySubject as $id => $key) {
            if (array_key_exists($key, $cached) && is_array($cached[$key])) {
                $result[$id] = $cached[$key];
            } else {
                $missingIds[] = $id;
            }
        }

        if (! empty($missingIds)) {
            $grouped = Assignment::query()
                ->whereIn('subject_id', $missingIds)
                ->where('is_active', true)
                ->with(['groups:id'])
                ->orderByDesc('due_time')
                ->get(['id', 'subject_id', 'title', 'start_time', 'due_time', 'total_points'])
                ->groupBy('subject_id');

            $ttl = now()->addMinutes(self::SHARED_SUBJECT_TTL_MINUTES);
            $toPut = [];

            foreach ($missingIds as $id) {
                $rows = ($grouped->get($id) ?? collect())
                    ->take(self::HUB_ITEMS_LIMIT)
                    ->map(fn (Assignment $assignment) => [
                        'id' => (int) $assignment->id,
                        'subject_id' => (int) $assignment->subject_id,
                        'title' => (string) $assignment->title,
                        'start_time' => $assignment->start_time?->toIso8601String(),
                        'due_time' => $assignment->due_time?->toIso8601String(),
                        'total_points' => (float) ($assignment->total_points ?? 0),
                        'group_ids' => $assignment->groups->pluck('id')->map(fn ($gid) => (int) $gid)->all(),
                    ])
                    ->values()
                    ->all();

                $result[$id] = $rows;
                $toPut[$keysBySubject[$id]] = $rows;
            }

            Cache::putMany($toPut, $ttl);
        }

        return $result;
    }

    /**
     * Shared cache of active quizzes for a single subject (1 cache key serves ALL 2,000+ students).
     */
    public static function subjectQuizzes(int $subjectId): array
    {
        return self::subjectQuizzesMany([$subjectId])[$subjectId] ?? [];
    }

    /**
     * Shared cache of active assignments for a single subject (1 cache key serves ALL 2,000+ students).
     */
    public static function subjectAssignments(int $subjectId): array
    {
        return self::subjectAssignmentsMany([$subjectId])[$subjectId] ?? [];
    }

    /**
     * Compute active/upcoming untaken quizzes summary from SHARED subject caches
     * (ZERO per-student cache keys on CACHE_STORE=database, respects group_quiz windows,
     * and excludes absent attempts).
     */
    public static function quizNotificationSummary(Student $student): array
    {
        $student->loadMissing('subjects:id,name');
        $subjects = $student->subjects;

        if ($subjects->isEmpty()) {
            return ['count' => 0, 'next_quiz' => null];
        }

        $subjectIds = $subjects->pluck('id')->map(fn ($id) => (int) $id)->all();
        $subjectNames = $subjects->pluck('name', 'id');
        $groupsBySubject = $subjects->mapWithKeys(
            fn ($s) => [(int) $s->id => $s->pivot?->group_id ? (int) $s->pivot->group_id : null]
        );

        $now = now();
        $quizzesBySubject = self::subjectQuizzesMany($subjectIds);
        $eligible = [];

        foreach ($subjectIds as $subjectId) {
            $groupId = $groupsBySubject->get($subjectId);

            foreach ($quizzesBySubject[$subjectId] ?? [] as $row) {
                $groups = $row['groups'] ?? [];
                if (! empty($groups)) {
                    if (! $groupId || ! array_key_exists($groupId, $groups)) {
                        continue;
                    }
                    $windowStart = $groups[$groupId]['start_time'] ?? $row['start_time'];
                    $windowEnd = $groups[$groupId]['end_time'] ?? $row['end_time'];
                } else {
                    $windowStart = $row['start_time'];
                    $windowEnd = $row['end_time'];
                }

                $endAt = $windowEnd ? Carbon::parse($windowEnd) : null;
                if (! $endAt || $endAt->lt($now)) {
                    continue;
                }

                $startAt = $windowStart ? Carbon::parse($windowStart) : null;
                $eligible[] = [
                    'id' => (int) $row['id'],
                    'title' => (string) $row['title'],
                    'subject_id' => $subjectId,
                    'subject_name' => (string) ($subjectNames->get($subjectId) ?? ''),
                    'start_at' => $startAt,
                    'end_at' => $endAt,
                ];
            }
        }

        if (empty($eligible)) {
            return ['count' => 0, 'next_quiz' => null];
        }

        $eligibleIds = array_column($eligible, 'id');
        $completedIds = QuizAttempt::query()
            ->where('student_id', $student->id)
            ->whereIn('quiz_id', $eligibleIds)
            ->where('is_completed', true)
            ->where(function ($q) {
                $q->whereNull('status')->orWhere('status', '!=', 'absent');
            })
            ->pluck('quiz_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $completedLookup = array_flip($completedIds);
        $untaken = array_values(array_filter(
            $eligible,
            fn (array $item) => ! isset($completedLookup[$item['id']])
        ));

        usort($untaken, fn (array $a, array $b) => ($a['start_at']?->timestamp ?? 0) <=> ($b['start_at']?->timestamp ?? 0));

        $next = $untaken[0] ?? null;

        return [
            'count' => count($untaken),
            'next_quiz' => $next ? [
                'id' => $next['id'],
                'title' => $next['title'],
                'subject_id' => $next['subject_id'],
                'subject_name' => $next['subject_name'],
                'start_time' => $next['start_at']?->toIso8601String(),
                'end_time' => $next['end_at']?->toIso8601String(),
                'is_live' => $next['start_at'] !== null && $next['start_at']->lte($now),
            ] : null,
        ];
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
