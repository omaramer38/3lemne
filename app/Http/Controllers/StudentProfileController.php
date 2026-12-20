<?php

namespace App\Http\Controllers;

use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\AssignmentSubmission;
use App\Models\StudentCertificate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class StudentProfileController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:student');
    }

    // ─── Profile / Analytics page ─────────────────────────────────────────────

    public function index(): View
    {
        $student = Auth::guard('student')->user();
        $user    = $student;

        if (!$student) {
            abort(403, 'Student profile not found.');
        }

        // All subjects the student is enrolled in (with teacher)
        $subjects = $student->subjects()->with('teacher:id,name')->get();

        // ── All quiz attempts (with quiz + subject + responses) ────────────
        $quizAttempts = QuizAttempt::where('student_id', $student->id)
            ->where('is_completed', true)
            ->with([
                'quiz:id,title,subject_id,total_score',
                'quiz.subject:id,name',
            ])
            ->orderByDesc('submitted_at')
            ->get();

        // ── All assignment submissions ──────────────────────────────────────
        $submissions = AssignmentSubmission::where('student_id', $student->id)
            ->with([
                'assignment:id,title,subject_id,due_time,total_points',
                'assignment.subject:id,name',
            ])
            ->orderByDesc('submitted_at')
            ->get();

        // ── Analytics ──────────────────────────────────────────────────────

        // Average quiz score per subject
        $quizStatsBySubject = $quizAttempts
            ->groupBy('quiz.subject_id')
            ->map(function ($attempts) {
                $completed = $attempts->whereNotNull('score');
                return [
                    'subject_name' => $attempts->first()->quiz->subject->name ?? '—',
                    'count'        => $completed->count(),
                    'avg_score'    => $completed->count() ? round($completed->avg('score'), 1) : null,
                    'max_score'    => $completed->max('score'),
                    'min_score'    => $completed->min('score'),
                ];
            })->values();

        // Average assignment score per subject
        $assignmentStatsBySubject = $submissions
            ->whereNotNull('score')
            ->groupBy('assignment.subject_id')
            ->map(function ($subs) {
                return [
                    'subject_name' => $subs->first()->assignment->subject->name ?? '—',
                    'count'        => $subs->count(),
                    'avg_score'    => round($subs->avg('score'), 1),
                ];
            })->values();

        // Overall totals
        $totalQuizzesTaken      = $quizAttempts->count();
        $overallQuizAvg         = $quizAttempts->whereNotNull('score')->avg('score');
        $totalAssignmentsSubmitted = $submissions->where('status', 'submitted')->count();
        $overallAssignmentAvg   = $submissions->whereNotNull('score')->avg('score');

        // ── Untaken / Upcoming / Missed quizzes (zero N+1) ─────────────────
        $takenQuizIds = $quizAttempts->pluck('quiz_id')->all();
        $subjectIds = $subjects->pluck('id');

        $untakenQuizzes = $subjectIds->isNotEmpty()
            ? Quiz::whereIn('subject_id', $subjectIds)
                ->where('is_active', true)
                ->whereNotIn('id', $takenQuizIds)
                ->with(['subject:id,name,user_id', 'subject.teacher:id,name', 'groups'])
                ->orderByDesc('start_time')
                ->get()
                ->filter(fn (Quiz $quiz) => $quiz->appliesToStudent($student))
                ->values()
            : collect();

        // ── Certificates issued to this student (with teacher & subject) ───
        $certificates = StudentCertificate::where('student_id', $student->id)
            ->with(['teacher:id,name', 'subject:id,name', 'template:id,title'])
            ->latest('issued_at')
            ->get();

        return view('student.profile.index', compact(
            'user',
            'student',
            'subjects',
            'quizAttempts',
            'submissions',
            'quizStatsBySubject',
            'assignmentStatsBySubject',
            'totalQuizzesTaken',
            'overallQuizAvg',
            'totalAssignmentsSubmitted',
            'overallAssignmentAvg',
            'untakenQuizzes',
            'certificates',
        ));
    }

    // ─── Update password ──────────────────────────────────────────────────────

    public function updatePassword(Request $request): RedirectResponse
    {
        $student = Auth::guard('student')->user();

        $request->validate([
            'current_password' => ['required', 'string'],
            'password'         => ['required', 'min:6', 'confirmed'],
        ], [
            'password.min'       => __('كلمة السر لازم تكون 6 حروف على الأقل.'),
            'password.confirmed' => __('تأكيد كلمة السر مش متطابق.'),
        ]);

        if (!Hash::check($request->current_password, $student->password)) {
            return back()->withErrors([
                'current_password' => __('كلمة السر الحالية غلط.'),
            ]);
        }

        $student->update([
            'password' => Hash::make($request->password),
        ]);

        return back()->with('success', __('تم تغيير كلمة السر بنجاح.'));
    }

    // ─── Export PDF ───────────────────────────────────────────────────────────

    public function exportPdf(Request $request): \Illuminate\Http\Response|\Symfony\Component\HttpFoundation\Response
    {
        $student = Auth::guard('student')->user();
        $user    = $student;

        if (!$student) {
            abort(403);
        }

        $lang = in_array($request->query('lang'), ['ar', 'en'], true)
            ? $request->query('lang')
            : (app()->getLocale() === 'en' ? 'en' : 'ar');

        $subjects = $student->subjects()->with('teacher:id,name')->get();

        $quizAttempts = QuizAttempt::where('student_id', $student->id)
            ->where('is_completed', true)
            ->with(['quiz:id,title,subject_id,total_score', 'quiz.subject:id,name'])
            ->orderByDesc('submitted_at')
            ->get();

        $submissions = AssignmentSubmission::where('student_id', $student->id)
            ->with(['assignment:id,title,subject_id,due_time,total_points', 'assignment.subject:id,name'])
            ->orderByDesc('submitted_at')
            ->get();

        $quizStatsBySubject = $quizAttempts
            ->groupBy('quiz.subject_id')
            ->map(function ($attempts) {
                $completed = $attempts->whereNotNull('score');
                return [
                    'subject_name' => $attempts->first()->quiz->subject->name ?? '—',
                    'count'        => $completed->count(),
                    'avg_score'    => $completed->count() ? round($completed->avg('score'), 1) : null,
                ];
            })->values();

        $overallQuizAvg       = round($quizAttempts->whereNotNull('score')->avg('score') ?? 0, 1);
        $overallAssignmentAvg = round($submissions->whereNotNull('score')->avg('score') ?? 0, 1);

        $certificates = StudentCertificate::where('student_id', $student->id)
            ->with(['teacher:id,name', 'subject:id,name'])
            ->latest('issued_at')
            ->get();

        $takenQuizIds = $quizAttempts->pluck('quiz_id')->all();
        $untakenQuizzes = $subjects->isNotEmpty()
            ? Quiz::whereIn('subject_id', $subjects->pluck('id'))
                ->where('is_active', true)
                ->whereNotIn('id', $takenQuizIds)
                ->with(['subject:id,name,user_id', 'subject.teacher:id,name'])
                ->orderByDesc('start_time')
                ->get()
            : collect();

        // Executive per-subject summary (zero extra DB queries — computed from loaded collections)
        $attemptsBySubject = $quizAttempts->groupBy(fn ($a) => $a->quiz?->subject_id);
        $untakenBySubject = $untakenQuizzes->groupBy('subject_id');
        $subsBySubject = $submissions->groupBy(fn ($s) => $s->assignment?->subject_id);

        $subjectSummaries = $subjects->map(function ($sub) use ($attemptsBySubject, $untakenBySubject, $subsBySubject) {
            $subAttempts = $attemptsBySubject->get($sub->id, collect());
            $subUntaken = $untakenBySubject->get($sub->id, collect());
            $subAssignments = $subsBySubject->get($sub->id, collect());

            $quizPctList = $subAttempts->map(function ($a) {
                $total = (float) ($a->quiz?->total_score ?? 0);
                return ($a->score !== null && $total > 0) ? ($a->score / $total) * 100 : null;
            })->filter(fn ($v) => $v !== null);

            $assignPctList = $subAssignments->map(function ($s) {
                $total = (float) ($s->assignment?->total_points ?? 0);
                return ($s->score !== null && $total > 0) ? ($s->score / $total) * 100 : null;
            })->filter(fn ($v) => $v !== null);

            $quizAvgPct = $quizPctList->isNotEmpty() ? round($quizPctList->avg(), 1) : null;
            $assignAvgPct = $assignPctList->isNotEmpty() ? round($assignPctList->avg(), 1) : null;
            $missedCount = $subUntaken->filter(fn ($q) => $q->end_time && $q->end_time->isPast())->count();

            return [
                'subject_name' => $sub->name,
                'teacher_name' => $sub->teacher?->name ?? '—',
                'quizzes_taken' => $subAttempts->count(),
                'quizzes_missed' => $missedCount,
                'quiz_avg_pct' => $quizAvgPct,
                'assignments_count' => $subAssignments->whereIn('status', ['submitted', 'graded'])->count(),
                'assign_avg_pct' => $assignAvgPct,
            ];
        });

        // Check if dompdf is installed
        if (!class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            // Fallback: render plain HTML print view
            return response()->view('student.profile.pdf', compact(
                'student', 'subjects', 'quizAttempts', 'submissions',
                'quizStatsBySubject', 'overallQuizAvg', 'overallAssignmentAvg',
                'certificates', 'untakenQuizzes', 'subjectSummaries', 'lang'
            ));
        }

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('student.profile.pdf', compact(
            'student', 'subjects', 'quizAttempts', 'submissions',
            'quizStatsBySubject', 'overallQuizAvg', 'overallAssignmentAvg',
            'certificates', 'untakenQuizzes', 'subjectSummaries', 'lang'
        ))->setPaper('a4');

        return $pdf->download("student-report-{$student->id}-{$lang}.pdf");
    }
}
