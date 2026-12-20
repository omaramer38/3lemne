<?php

namespace App\Http\Controllers;

use App\Models\Subject;
use App\Models\QuizAttempt;
use App\Models\AssignmentSubmission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class StudentDashboardController extends Controller
{
    // ─── Main dashboard: list of teachers/subjects ────────────────────────────

    public function index(): View
    {
        $student = Auth::guard('student')->user();

        if (!$student) {
            abort(403, 'Student profile not found.');
        }

        // Eager-load teacher + quick counts for each subject card
        $subjects = $student->subjects()
            ->with('teacher:id,name')
            ->get();

        // Per-subject quiz + assignment summaries (single queries, not N+1)
        $subjectIds = $subjects->pluck('id');

        // Count attempts per subject via direct JOIN (no correlated subqueries)
        $attemptCounts = QuizAttempt::query()
            ->join('quizzes', 'quizzes.id', '=', 'quiz_attempts.quiz_id')
            ->where('quiz_attempts.student_id', $student->id)
            ->whereIn('quizzes.subject_id', $subjectIds)
            ->selectRaw('quizzes.subject_id as subject_id, COUNT(*) as total')
            ->groupBy('quizzes.subject_id')
            ->pluck('total', 'subject_id');

        // Count pending assignments per subject via direct JOIN (no correlated subqueries)
        $pendingAssignmentCounts = AssignmentSubmission::query()
            ->join('assignments', 'assignments.id', '=', 'assignment_submissions.assignment_id')
            ->where('assignment_submissions.student_id', $student->id)
            ->where('assignment_submissions.status', 'pending')
            ->where('assignments.is_active', true)
            ->whereIn('assignments.subject_id', $subjectIds)
            ->selectRaw('assignments.subject_id as subject_id, COUNT(*) as total')
            ->groupBy('assignments.subject_id')
            ->pluck('total', 'subject_id');

        $quizNotification = \App\Services\StudentPortalCache::quizNotificationSummary($student);

        // Per-subject upcoming/live untaken quizzes count
        $upcomingQuizCounts = \App\Models\Quiz::whereIn('subject_id', $subjectIds)
            ->where('is_active', true)
            ->where('end_time', '>=', now())
            ->whereNotIn('id', QuizAttempt::where('student_id', $student->id)->where('is_completed', true)->pluck('quiz_id'))
            ->selectRaw('subject_id, COUNT(*) as total')
            ->groupBy('subject_id')
            ->pluck('total', 'subject_id');

        return view('student.dashboard', compact(
            'subjects',
            'student',
            'attemptCounts',
            'pendingAssignmentCounts',
            'quizNotification',
            'upcomingQuizCounts'
        ));
    }

    // ─── Subject detail page ──────────────────────────────────────────────────

    public function showSubject(Subject $subject): View
    {
        $student = Auth::guard('student')->user();

        if (!$student || !$student->isEnrolledInSubject($subject)) {
            abort(403, 'Unauthorized access to this subject.');
        }

        $student->loadMissing('subjects');

        $paidThisMonth = $student->hasPaidForSubjectMonth($subject);

        $subject->load([
            'playlists' => function ($query) {
                $query->where('is_active', true)
                    ->with([
                        'groups:id,name',
                        'students:id,full_name',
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

        $availableGeneralMaterials = $subject->materials->filter(function ($material) use ($paidThisMonth) {
            return $paidThisMonth;
        });

        $watchedMaterialIds = $student->videoViews()
            ->whereHas('material', fn ($query) => $query->where('subject_id', $subject->id))
            ->pluck('material_id')
            ->unique()
            ->toArray();

        // ── Quiz summary for this subject ──────────────────────────────────
        $now = now();
        $studentAttempts = \App\Models\QuizAttempt::where('student_id', $student->id)
            ->whereHas('quiz', fn($q) => $q->where('subject_id', $subject->id))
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
                    'can_take'    => $quiz->isOngoing($student) && !$attempt,
                    'has_taken'   => !!$attempt,
                    'is_upcoming' => $timing->start_time > $now,
                    'is_ended'    => $timing->end_time < $now,
                ];
            })->values();

        // ── Assignment summary for this subject ────────────────────────────
        $studentGroupId = $student->subjects()
            ->whereKey($subject->id)
            ->first()?->pivot?->group_id;

        $assignments = $subject->assignments()
            ->where('is_active', true)
            ->where(function ($query) use ($studentGroupId) {
                $query->whereDoesntHave('groups')
                    ->orWhereHas('groups', fn($q) => $studentGroupId
                        ? $q->where('groups.id', $studentGroupId)
                        : $q->whereRaw('0=1')
                    );
            })
            ->with(['submissions' => fn($q) => $q->where('student_id', $student->id)])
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
