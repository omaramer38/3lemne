<?php

namespace App\Http\Controllers;

use App\Models\AssignmentSubmission;
use App\Models\Material;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Subject;
use App\Services\StudentPortalCache;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class StudentDashboardController extends Controller
{
    private const MAX_HUB_DISPLAY_ITEMS = 30;
    private const MAX_HUB_GRADES = 20;

    // ─── Main dashboard: single-request student hub with instant client-side tabs ──

    public function index(): View
    {
        $student = Auth::guard('student')->user();

        if (! $student) {
            abort(403, 'Student profile not found.');
        }

        $subjects = $student->subjects()
            ->select(['subjects.id', 'subjects.name', 'subjects.user_id'])
            ->with('teacher:id,name')
            ->orderBy('subjects.name')
            ->get();

        $subjectIds = $subjects->pluck('id')->map(fn ($id) => (int) $id)->all();
        $subjectsById = $subjects->keyBy('id');
        $studentGroupsBySubject = $subjects->mapWithKeys(
            fn ($s) => [(int) $s->id => $s->pivot?->group_id ? (int) $s->pivot->group_id : null]
        );

        $attemptCounts = collect();
        $pendingAssignmentCounts = collect();
        $upcomingQuizCounts = collect();

        $hubQuizzes = collect();
        $hubAssignments = collect();
        $hubGrades = collect();
        $averageGradePct = null;
        $quizNotification = ['count' => 0, 'next_quiz' => null];

        if (! empty($subjectIds)) {
            $now = now();

            // Accurate SQL aggregate counts (covers ALL history, zero memory bomb)
            $attemptCounts = QuizAttempt::query()
                ->join('quizzes', 'quizzes.id', '=', 'quiz_attempts.quiz_id')
                ->where('quiz_attempts.student_id', $student->id)
                ->where('quiz_attempts.is_completed', true)
                ->where(function ($q) {
                    $q->whereNull('quiz_attempts.status')
                        ->orWhere('quiz_attempts.status', '!=', 'absent');
                })
                ->whereIn('quizzes.subject_id', $subjectIds)
                ->selectRaw('quizzes.subject_id as subject_id, COUNT(*) as total')
                ->groupBy('quizzes.subject_id')
                ->pluck('total', 'subject_id');

            $upcomingQuizCounts = Quiz::query()
                ->whereIn('quizzes.subject_id', $subjectIds)
                ->where('quizzes.is_active', true)
                ->whereNotExists(function ($sub) use ($student) {
                    $sub->select(DB::raw(1))
                        ->from('quiz_attempts')
                        ->whereColumn('quiz_attempts.quiz_id', 'quizzes.id')
                        ->where('quiz_attempts.student_id', $student->id)
                        ->where('quiz_attempts.is_completed', true)
                        ->where(function ($q) {
                            $q->whereNull('quiz_attempts.status')
                                ->orWhere('quiz_attempts.status', '!=', 'absent');
                        });
                })
                ->where(function ($q) use ($student, $now) {
                    $q->where(function ($allGroups) use ($now) {
                        $allGroups->where('quizzes.end_time', '>=', $now)
                            ->whereNotExists(function ($sub) {
                                $sub->select(DB::raw(1))
                                    ->from('group_quiz')
                                    ->whereColumn('group_quiz.quiz_id', 'quizzes.id');
                            });
                    })
                    ->orWhereExists(function ($sub) use ($student, $now) {
                        $sub->select(DB::raw(1))
                            ->from('group_quiz')
                            ->join('student_subjects', function ($join) use ($student) {
                                $join->on('student_subjects.group_id', '=', 'group_quiz.group_id')
                                    ->where('student_subjects.student_id', $student->id);
                            })
                            ->whereColumn('group_quiz.quiz_id', 'quizzes.id')
                            ->whereColumn('student_subjects.subject_id', 'quizzes.subject_id')
                            ->where('group_quiz.end_time', '>=', $now);
                    });
                })
                ->selectRaw('quizzes.subject_id, COUNT(*) as total')
                ->groupBy('quizzes.subject_id')
                ->pluck('total', 'subject_id');

            // ─── Batch Shared Subject Caches (1 Cache::many() serves ALL 2,000+ students!) ───
            $quizzesBySubject = StudentPortalCache::subjectQuizzesMany($subjectIds);
            $assignmentsBySubject = StudentPortalCache::subjectAssignmentsMany($subjectIds);

            $eligibleRawQuizzes = collect();
            $eligibleRawAssignments = collect();

            foreach ($subjectIds as $subjectId) {
                $groupId = $studentGroupsBySubject->get($subjectId);

                foreach ($quizzesBySubject[$subjectId] ?? [] as $quizRow) {
                    $groups = $quizRow['groups'] ?? [];
                    if (! empty($groups)) {
                        if (! $groupId || ! array_key_exists($groupId, $groups)) {
                            continue;
                        }
                        $windowStart = $groups[$groupId]['start_time'] ?? $quizRow['start_time'];
                        $windowEnd = $groups[$groupId]['end_time'] ?? $quizRow['end_time'];
                    } else {
                        $windowStart = $quizRow['start_time'];
                        $windowEnd = $quizRow['end_time'];
                    }

                    $quizRow['window_start'] = $windowStart ? Carbon::parse($windowStart) : null;
                    $quizRow['window_end'] = $windowEnd ? Carbon::parse($windowEnd) : null;
                    $eligibleRawQuizzes->push($quizRow);
                }

                foreach ($assignmentsBySubject[$subjectId] ?? [] as $assignmentRow) {
                    $groupIds = $assignmentRow['group_ids'] ?? [];
                    if (! empty($groupIds) && (! $groupId || ! in_array($groupId, $groupIds, true))) {
                        continue;
                    }
                    $assignmentRow['start_at'] = $assignmentRow['start_time'] ? Carbon::parse($assignmentRow['start_time']) : null;
                    $assignmentRow['due_at'] = $assignmentRow['due_time'] ? Carbon::parse($assignmentRow['due_time']) : null;
                    $eligibleRawAssignments->push($assignmentRow);
                }
            }

            // Minimal per-student overlay queries (strictly scoped to cached IDs)
            $quizIds = $eligibleRawQuizzes->pluck('id')->all();
            $attemptsByQuiz = empty($quizIds)
                ? collect()
                : QuizAttempt::query()
                    ->where('student_id', $student->id)
                    ->whereIn('quiz_id', $quizIds)
                    ->get(['id', 'quiz_id', 'score', 'is_completed', 'status', 'submitted_at'])
                    ->keyBy('quiz_id');

            $assignmentIds = $eligibleRawAssignments->pluck('id')->all();
            $submissionsByAssignment = empty($assignmentIds)
                ? collect()
                : AssignmentSubmission::query()
                    ->where('student_id', $student->id)
                    ->whereIn('assignment_id', $assignmentIds)
                    ->get(['id', 'assignment_id', 'status', 'score', 'submitted_at'])
                    ->keyBy('assignment_id');

            $mappedQuizzes = $eligibleRawQuizzes
                ->map(function (array $row) use ($subjectsById, $attemptsByQuiz, $now) {
                    $attempt = $attemptsByQuiz->get($row['id']);
                    $start = $row['window_start'];
                    $end = $row['window_end'];

                    if ($attempt && $attempt->is_completed && $attempt->status !== 'absent') {
                        $status = 'completed';
                        $sortPriority = 3;
                    } elseif ($start && $end && $now->between($start, $end)) {
                        $status = 'live';
                        $sortPriority = 1;
                    } elseif ($start && $now->lt($start)) {
                        $status = 'upcoming';
                        $sortPriority = 2;
                    } else {
                        $status = 'missed';
                        $sortPriority = 4;
                    }

                    $maxScore = (float) ($row['total_score'] ?? 0);
                    $earnedScore = ($attempt && $attempt->is_completed && $attempt->status !== 'absent')
                        ? (float) $attempt->score
                        : null;

                    return [
                        'id' => $row['id'],
                        'subject_id' => $row['subject_id'],
                        'subject_name' => $subjectsById->get($row['subject_id'])?->name ?? '',
                        'title' => $row['title'],
                        'duration_minutes' => $row['duration_minutes'],
                        'total_score' => $maxScore,
                        'earned_score' => $earnedScore,
                        'attempt_id' => $attempt?->id,
                        'submitted_at' => $attempt?->submitted_at,
                        'window_start' => $start,
                        'window_end' => $end,
                        'status' => $status,
                        'sort_priority' => $sortPriority,
                        'url' => ($status === 'completed' && $attempt)
                            ? route('quizzes.result', [$row['subject_id'], $row['id'], $attempt->id]) . '?from=dashboard-quizzes'
                            : route('student.quizzes.list', $row['subject_id']),
                    ];
                })
                ->sort(function (array $a, array $b) {
                    if ($a['sort_priority'] !== $b['sort_priority']) {
                        return $a['sort_priority'] <=> $b['sort_priority'];
                    }

                    // Upcoming & live: soonest first. Completed & missed: most recent first.
                    if ($a['sort_priority'] <= 2) {
                        return ($a['window_start']?->timestamp ?? 0) <=> ($b['window_start']?->timestamp ?? 0);
                    }

                    $aTs = ($a['submitted_at'] ?? $a['window_end'] ?? $a['window_start'])?->timestamp ?? 0;
                    $bTs = ($b['submitted_at'] ?? $b['window_end'] ?? $b['window_start'])?->timestamp ?? 0;

                    return $bTs <=> $aTs;
                })
                ->values();

            // Build quiz notification banner & sidebar badge directly in memory (zero extra DB/cache hit!)
            $activeUntaken = $mappedQuizzes
                ->filter(fn (array $q) => in_array($q['status'], ['live', 'upcoming'], true))
                ->values();
            $nextQuiz = $activeUntaken->first();

            $quizNotification = [
                'count' => (int) $upcomingQuizCounts->sum(),
                'next_quiz' => $nextQuiz ? [
                    'id' => $nextQuiz['id'],
                    'title' => $nextQuiz['title'],
                    'subject_id' => $nextQuiz['subject_id'],
                    'subject_name' => $nextQuiz['subject_name'],
                    'start_time' => $nextQuiz['window_start']?->toIso8601String(),
                    'end_time' => $nextQuiz['window_end']?->toIso8601String(),
                    'is_live' => $nextQuiz['status'] === 'live',
                ] : null,
            ];

            $hubQuizzes = $mappedQuizzes->take(self::MAX_HUB_DISPLAY_ITEMS)->values();

            $mappedAssignments = $eligibleRawAssignments
                ->map(function (array $row) use ($subjectsById, $submissionsByAssignment, $now) {
                    $sub = $submissionsByAssignment->get($row['id']);
                    $start = $row['start_at'];
                    $due = $row['due_at'];

                    if ($sub && $sub->status === 'graded') {
                        $status = 'graded';
                        $sortPriority = 3;
                    } elseif ($sub && in_array($sub->status, ['pending', 'submitted', 'grading'], true)) {
                        $status = 'submitted';
                        $sortPriority = 2;
                    } elseif ($sub && $sub->status === 'missed') {
                        $status = 'missed';
                        $sortPriority = 4;
                    } elseif ($due && $now->gt($due)) {
                        $status = 'missed';
                        $sortPriority = 4;
                    } elseif ($start && $now->lt($start)) {
                        $status = 'upcoming';
                        $sortPriority = 2;
                    } else {
                        $status = 'open';
                        $sortPriority = 1;
                    }

                    return [
                        'id' => $row['id'],
                        'subject_id' => $row['subject_id'],
                        'subject_name' => $subjectsById->get($row['subject_id'])?->name ?? '',
                        'title' => $row['title'],
                        'total_points' => (float) ($row['total_points'] ?? 0),
                        'score' => ($sub && $sub->status === 'graded' && $sub->score !== null)
                            ? (float) $sub->score
                            : null,
                        'start_at' => $start,
                        'due_at' => $due,
                        'submitted_at' => $sub?->submitted_at,
                        'status' => $status,
                        'sort_priority' => $sortPriority,
                        'url' => route('student.assignments.show', [$row['subject_id'], $row['id']]) . '?from=dashboard-assignments',
                    ];
                })
                ->sortBy([
                    ['sort_priority', 'asc'],
                    fn (array $a, array $b) => ($a['due_at']?->timestamp ?? 0) <=> ($b['due_at']?->timestamp ?? 0),
                ])
                ->values();

            // Count open unsubmitted assignments per subject so KPI matches the Assignments tab badge
            $pendingAssignmentCounts = $mappedAssignments
                ->where('status', 'open')
                ->groupBy('subject_id')
                ->map(fn ($items) => $items->count());

            $hubAssignments = $mappedAssignments->take(self::MAX_HUB_DISPLAY_ITEMS)->values();

            // Build combined recent grades list in memory (zero extra DB queries!)
            $gradeItems = collect();

            foreach ($mappedQuizzes->where('status', 'completed') as $q) {
                $pct = ($q['total_score'] > 0 && $q['earned_score'] !== null)
                    ? min(100, (int) round(($q['earned_score'] / $q['total_score']) * 100))
                    : null;

                $gradeItems->push([
                    'type' => 'quiz',
                    'subject_id' => $q['subject_id'],
                    'subject_name' => $q['subject_name'],
                    'title' => $q['title'],
                    'score' => $q['earned_score'],
                    'max_score' => $q['total_score'],
                    'percentage' => $pct,
                    'date' => $q['submitted_at'] ?? $q['window_end'],
                    'url' => route('quizzes.result', [$q['subject_id'], $q['id'], $q['attempt_id']]) . '?from=dashboard-grades',
                ]);
            }

            foreach ($mappedAssignments->where('status', 'graded') as $a) {
                $pct = ($a['total_points'] > 0 && $a['score'] !== null)
                    ? min(100, (int) round(($a['score'] / $a['total_points']) * 100))
                    : null;

                $gradeItems->push([
                    'type' => 'assignment',
                    'subject_id' => $a['subject_id'],
                    'subject_name' => $a['subject_name'],
                    'title' => $a['title'],
                    'score' => $a['score'],
                    'max_score' => $a['total_points'],
                    'percentage' => $pct,
                    'date' => $a['submitted_at'] ?? $a['due_at'],
                    'url' => route('student.assignments.show', [$a['subject_id'], $a['id']]) . '?from=dashboard-grades',
                ]);
            }

            $hubGrades = $gradeItems
                ->sortByDesc(fn (array $item) => $item['date']?->timestamp ?? 0)
                ->take(self::MAX_HUB_GRADES)
                ->values();

            // Weighted overall percentage (SUM(earned) / SUM(max) * 100) so weights are fair
            $scoredItems = $gradeItems->filter(fn (array $item) => $item['max_score'] > 0 && $item['score'] !== null);
            $totalMax = (float) $scoredItems->sum('max_score');
            $totalEarned = (float) $scoredItems->sum('score');
            $averageGradePct = $totalMax > 0
                ? min(100, (int) round(($totalEarned / $totalMax) * 100))
                : null;
        }

        // Reuse this computed summary inside layouts/app.blade.php (eliminates duplicate query/cache read)
        request()->attributes->set('student_quiz_notification', $quizNotification);

        $dashboardStats = [
            'subjects_count' => $subjects->count(),
            'upcoming_quizzes_count' => (int) $upcomingQuizCounts->sum(),
            'completed_quizzes_count' => (int) $attemptCounts->sum(),
            'pending_assignments_count' => (int) $pendingAssignmentCounts->sum(),
        ];

        return view('student.dashboard', compact(
            'subjects',
            'student',
            'attemptCounts',
            'pendingAssignmentCounts',
            'quizNotification',
            'upcomingQuizCounts',
            'dashboardStats',
            'hubQuizzes',
            'hubAssignments',
            'hubGrades',
            'averageGradePct'
        ));
    }

    // ─── Subject detail page ──────────────────────────────────────────────────

    public function showSubject(Subject $subject): View
    {
        $student = Auth::guard('student')->user();

        if (! $student || ! $student->isEnrolledInSubject($subject)) {
            abort(403, 'Unauthorized access to this subject.');
        }

        $student->loadMissing('subjects');

        $paidThisMonth = $student->hasPaidForSubjectMonth($subject);

        $subject->load([
            'playlists' => function ($query) use ($student) {
                $query->where('is_active', true)
                    ->select(['id', 'subject_id', 'name', 'description', 'access_scope', 'requires_payment', 'is_active', 'created_at'])
                    ->with([
                        'groups:id,name',
                        // Strictly load ONLY this student's pivot row (no RAM bomb or leaking classmates' names)
                        'students' => fn ($sq) => $sq
                            ->where('students.id', $student->id)
                            ->select('students.id'),
                        'materials' => function ($materialQuery) {
                            $materialQuery->where('is_active', true)
                                ->select(['id', 'subject_id', 'playlist_id', 'name', 'file_type', 'created_at'])
                                ->orderBy('created_at');
                        },
                    ])
                    ->orderBy('created_at');
            },
            'materials' => function ($query) {
                $query->whereNull('playlist_id')
                    ->where('is_active', true)
                    ->select(['id', 'subject_id', 'playlist_id', 'name', 'file_type', 'created_at'])
                    ->orderBy('created_at');
            },
        ]);

        $availablePlaylists = $subject->playlists->filter(function ($playlist) use ($student, $subject) {
            // Avoid N+1 loadMissing('subject') inside Student::canAccessPlaylist()
            $playlist->setRelation('subject', $subject);

            return $student->canAccessPlaylist($playlist);
        });

        $availableGeneralMaterials = $paidThisMonth ? $subject->materials : collect();

        // Collect accessible video material IDs in memory (eliminates whereHas subquery on video_views)
        $accessibleVideoIds = [];
        $playlistNamesByMaterialId = [];
        foreach ($availablePlaylists as $playlist) {
            foreach ($playlist->materials as $mat) {
                $playlistNamesByMaterialId[$mat->id] = $playlist->name;
                if ($mat->isVideo()) {
                    $accessibleVideoIds[] = (int) $mat->id;
                }
            }
        }
        foreach ($availableGeneralMaterials as $mat) {
            if ($mat->isVideo()) {
                $accessibleVideoIds[] = (int) $mat->id;
            }
        }

        $watchedMaterialIds = empty($accessibleVideoIds)
            ? []
            : $student->videoViews()
                ->whereIn('material_id', $accessibleVideoIds)
                ->distinct()
                ->pluck('material_id')
                ->map(fn ($id) => (int) $id)
                ->all();
        $watchedMaterialSet = array_flip($watchedMaterialIds);

        $now = now();
        $rawQuizzes = $subject->quizzes()
            ->where('is_active', true)
            ->with(['groups:id'])
            ->get(['id', 'subject_id', 'title', 'start_time', 'end_time', 'duration_minutes', 'total_score', 'is_active'])
            ->filter(fn ($quiz) => $quiz->appliesToStudent($student))
            ->values();

        $quizIds = $rawQuizzes->pluck('id')->all();
        $studentAttempts = empty($quizIds)
            ? collect()
            : QuizAttempt::query()
                ->where('student_id', $student->id)
                ->whereIn('quiz_id', $quizIds)
                ->get(['id', 'quiz_id', 'score', 'is_completed', 'status', 'submitted_at'])
                ->keyBy('quiz_id');

        $quizzes = $rawQuizzes
            ->map(function ($quiz) use ($student, $now, $studentAttempts) {
                $attempt = $studentAttempts->get($quiz->id);
                $timing  = $quiz->getStudentTiming($student);
                $isUpcoming = $timing->start_time && $timing->start_time->gt($now);
                $isEnded = $timing->end_time && $timing->end_time->lt($now);
                $isOngoing = $timing->start_time && $timing->end_time && $now->between($timing->start_time, $timing->end_time);

                $isCompleted = $attempt && $attempt->is_completed && $attempt->status !== 'absent';
                $isInProgress = $attempt && ! $attempt->is_completed && $attempt->status !== 'absent';
                $isAbsent = $attempt && $attempt->status === 'absent';
                $canTake = $isOngoing && (! $attempt || $isAbsent || $isInProgress);

                return [
                    'quiz'           => $quiz,
                    'attempt'        => $attempt,
                    'timing'         => $timing,
                    'can_take'       => $canTake,
                    'has_taken'      => (bool) $isCompleted,
                    'is_completed'   => (bool) $isCompleted,
                    'is_in_progress' => (bool) $isInProgress,
                    'is_absent'      => (bool) $isAbsent,
                    'is_upcoming'    => $isUpcoming,
                    'is_ended'       => $isEnded,
                ];
            })->values();

        // Reuse already-loaded subjects pivot instead of running a duplicate query
        $studentGroupId = $student->subjects->firstWhere('id', $subject->id)?->pivot?->group_id;

        $assignments = $subject->assignments()
            ->where('is_active', true)
            ->where(function ($query) use ($studentGroupId) {
                $query->whereDoesntHave('groups')
                    ->orWhereHas('groups', fn ($q) => $studentGroupId
                        ? $q->where('groups.id', $studentGroupId)
                        : $q->whereRaw('0=1')
                    );
            })
            ->with(['submissions' => fn ($q) => $q
                ->where('student_id', $student->id)
                ->select(['id', 'assignment_id', 'student_id', 'status', 'score', 'submitted_at']),
            ])
            ->orderBy('due_time', 'asc')
            ->get(['id', 'subject_id', 'title', 'start_time', 'due_time', 'total_points', 'is_active']);

        return view('student.subjects.show', compact(
            'subject',
            'student',
            'availablePlaylists',
            'availableGeneralMaterials',
            'paidThisMonth',
            'watchedMaterialIds',
            'watchedMaterialSet',
            'playlistNamesByMaterialId',
            'quizzes',
            'assignments',
        ));
    }

    /**
     * Authorized file download for students (closes direct storage URL paywall bypass
     * and works on shared hosting without requiring a storage symlink).
     */
    public function downloadMaterial(Material $material)
    {
        $student = Auth::guard('student')->user();
        abort_unless($student, 403);

        abort_if($material->isVideo(), 404, 'File not found.');

        $material->loadMissing(['subject:id,user_id', 'playlist:id,subject_id,access_scope,requires_payment,is_active']);
        abort_unless($material->subject, 404, 'File not found.');
        abort_unless($student->canWatchMaterial($material), 403, 'Unauthorized access to this file.');

        abort_unless(
            ! empty($material->file_path)
            && ! str_contains($material->file_path, '..')
            && Storage::disk('public')->exists($material->file_path),
            404,
            'File not found.'
        );

        $ext = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', (string) $material->file_type) ?? 'bin');
        if ($ext === '') {
            $ext = 'bin';
        }

        $safeBase = preg_replace('/[\r\n"\\\\\/]+/', '', (string) $material->name) ?? 'file';
        $safeBase = trim($safeBase) !== '' ? trim($safeBase) : 'file';
        $filename = "{$safeBase}.{$ext}";
        $asciiFallback = trim((string) (preg_replace('/[^\x20-\x7E]/', '', $safeBase) ?? ''), ' .-_');
        $asciiFilename = ($asciiFallback !== '' ? $asciiFallback : 'material') . ".{$ext}";
        $encodedUtf8 = rawurlencode($filename);

        return Storage::disk('public')->response(
            $material->file_path,
            $filename,
            [
                'Content-Disposition' => "attachment; filename=\"{$asciiFilename}\"; filename*=UTF-8''{$encodedUtf8}",
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }
}
