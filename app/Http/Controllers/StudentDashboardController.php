<?php

namespace App\Http\Controllers;

use App\Models\AssignmentSubmission;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Subject;
use App\Services\StudentPortalCache;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StudentDashboardController extends Controller
{
    // ─── Main dashboard: list of teachers/subjects ────────────────────────────

    public function index(): View
    {
        $student = Auth::guard('student')->user();

        if (! $student) {
            abort(403, 'Student profile not found.');
        }

        $subjects = $student->subjects()
            ->with('teacher:id,name')
            ->orderBy('subjects.name')
            ->get();

        $subjectIds = $subjects->pluck('id');
        $attemptCounts = collect();
        $pendingAssignmentCounts = collect();
        $upcomingQuizCounts = collect();

        if ($subjectIds->isNotEmpty()) {
            $now = now();

            // Count completed, non-absent quiz attempts per subject (single SQL JOIN aggregate)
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

            // Count pending assignments per subject via direct JOIN
            $pendingAssignmentCounts = AssignmentSubmission::query()
                ->join('assignments', 'assignments.id', '=', 'assignment_submissions.assignment_id')
                ->where('assignment_submissions.student_id', $student->id)
                ->where('assignment_submissions.status', 'pending')
                ->where('assignments.is_active', true)
                ->whereIn('assignments.subject_id', $subjectIds)
                ->selectRaw('assignments.subject_id as subject_id, COUNT(*) as total')
                ->groupBy('assignments.subject_id')
                ->pluck('total', 'subject_id');

            // Per-subject upcoming/live untaken quizzes strictly scoped to this student's group_id
            $upcomingQuizCounts = Quiz::query()
                ->whereIn('quizzes.subject_id', $subjectIds)
                ->where('quizzes.is_active', true)
                ->whereNotExists(function ($sub) use ($student) {
                    $sub->select(DB::raw(1))
                        ->from('quiz_attempts')
                        ->whereColumn('quiz_attempts.quiz_id', 'quizzes.id')
                        ->where('quiz_attempts.student_id', $student->id)
                        ->where('quiz_attempts.is_completed', true);
                })
                ->where(function ($q) use ($student, $now) {
                    // Case 1: Quiz is open to ALL groups in the subject
                    $q->where(function ($allGroups) use ($now) {
                        $allGroups->where('quizzes.end_time', '>=', $now)
                            ->whereNotExists(function ($sub) {
                                $sub->select(DB::raw(1))
                                    ->from('group_quiz')
                                    ->whereColumn('group_quiz.quiz_id', 'quizzes.id');
                            });
                    })
                    // Case 2: Quiz is assigned to specific groups including this student's group in this subject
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
        }

        $quizNotification = StudentPortalCache::quizNotificationSummary($student);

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
            'dashboardStats'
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
                    ->with([
                        'groups:id,name',
                        // Strictly load ONLY this student's pivot row (no RAM bomb or leaking classmates' names)
                        'students' => fn ($sq) => $sq
                            ->where('students.id', $student->id)
                            ->select('students.id'),
                        'materials' => function ($materialQuery) {
                            $materialQuery->where('is_active', true)->orderBy('created_at');
                        },
                    ])
                    ->orderBy('created_at');
            },
            'materials' => function ($query) {
                $query->whereNull('playlist_id')
                    ->where('is_active', true)
                    ->orderBy('created_at');
            },
        ]);

        $availablePlaylists = $subject->playlists->filter(
            fn ($playlist) => $student->canAccessPlaylist($playlist)
        );

        $availableGeneralMaterials = $paidThisMonth ? $subject->materials : collect();

        $watchedMaterialIds = $student->videoViews()
            ->whereHas('material', fn ($query) => $query->where('subject_id', $subject->id))
            ->pluck('material_id')
            ->unique()
            ->toArray();

        // ── Quiz summary for this subject ──────────────────────────────────
        $now = now();
        $studentAttempts = QuizAttempt::where('student_id', $student->id)
            ->whereHas('quiz', fn ($q) => $q->where('subject_id', $subject->id))
            ->with('quiz:id,title,start_time,end_time,duration_minutes,total_score')
            ->get()
            ->keyBy('quiz_id');

        $quizzes = $subject->quizzes()
            ->where('is_active', true)
            ->withCount('questions')
            ->with(['groups'])
            ->get()
            ->filter(fn ($quiz) => $quiz->appliesToStudent($student))
            ->map(function ($quiz) use ($student, $now, $studentAttempts) {
                $attempt = $studentAttempts->get($quiz->id);
                $timing  = $quiz->getStudentTiming($student);

                return [
                    'quiz'        => $quiz,
                    'attempt'     => $attempt,
                    'timing'      => $timing,
                    'can_take'    => $quiz->isOngoing($student) && ! $attempt,
                    'has_taken'   => (bool) $attempt,
                    'is_upcoming' => $timing->start_time > $now,
                    'is_ended'    => $timing->end_time < $now,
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
            ->with(['submissions' => fn ($q) => $q->where('student_id', $student->id)])
            ->orderBy('due_time', 'asc')
            ->get();

        return view('student.subjects.show', compact(
            'subject',
            'student',
            'availablePlaylists',
            'availableGeneralMaterials',
            'paidThisMonth',
            'watchedMaterialIds',
            'quizzes',
            'assignments',
        ));
    }
}
