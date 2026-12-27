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
        $subjects = $student->subjects()
            ->select(['subjects.id', 'subjects.name', 'subjects.user_id'])
            ->with('teacher:id,name')
            ->get();
        $student->setRelation('subjects', $subjects);

        // ── All completed, non-absent quiz attempts (zero N+1) ─────────────
        $quizAttempts = QuizAttempt::where('student_id', $student->id)
            ->where('is_completed', true)
            ->where(function ($q) {
                $q->whereNull('status')->orWhere('status', '!=', 'absent');
            })
            ->with([
                'quiz:id,title,subject_id,total_score',
                'quiz.subject:id,name',
            ])
            ->orderByDesc('submitted_at')
            ->get(['id', 'quiz_id', 'student_id', 'score', 'is_completed', 'status', 'submitted_at']);

        // ── All assignment submissions (explicit select, zero RAM bloat) ────
        $submissions = AssignmentSubmission::where('student_id', $student->id)
            ->with([
                'assignment:id,title,subject_id,due_time,total_points',
                'assignment.subject:id,name',
            ])
            ->orderByDesc('submitted_at')
            ->get(['id', 'assignment_id', 'student_id', 'status', 'score', 'submitted_at']);

        // ── Analytics ──────────────────────────────────────────────────────

        // Average quiz score per subject
        $quizStatsBySubject = $quizAttempts
            ->groupBy('quiz.subject_id')
            ->map(function ($attempts) {
                $completed = $attempts->whereNotNull('score');
                return [
                    'subject_name' => $attempts->first()->quiz?->subject?->name ?? '—',
                    'count'        => $completed->count(),
                    'avg_score'    => $completed->count() ? round($completed->avg('score'), 1) : null,
                    'max_score'    => $completed->max('score'),
                    'min_score'    => $completed->min('score'),
                ];
            })->values();

        // Average assignment score per subject (exclude missed)
        $assignmentStatsBySubject = $submissions
            ->where('status', '!=', 'missed')
            ->whereNotNull('score')
            ->groupBy('assignment.subject_id')
            ->map(function ($subs) {
                return [
                    'subject_name' => $subs->first()->assignment?->subject?->name ?? '—',
                    'count'        => $subs->count(),
                    'avg_score'    => round($subs->avg('score'), 1),
                ];
            })->values();

        // Overall totals — weighted percentages (NOT raw scores!)
        $totalQuizzesTaken = $quizAttempts->count();
        $scoredQuizzes = $quizAttempts->filter(fn ($a) => $a->score !== null && (float) ($a->quiz?->total_score ?? 0) > 0);
        $quizEarnedSum = (float) $scoredQuizzes->sum('score');
        $quizMaxSum = (float) $scoredQuizzes->sum(fn ($a) => (float) $a->quiz->total_score);
        $overallQuizAvg = $quizMaxSum > 0 ? round(min(100, ($quizEarnedSum / $quizMaxSum) * 100), 1) : null;

        $totalAssignmentsSubmitted = $submissions->whereIn('status', ['submitted', 'graded'])->count();
        $scoredSubs = $submissions->filter(fn ($s) => $s->status !== 'missed' && $s->score !== null && (float) ($s->assignment?->total_points ?? 0) > 0);
        $assignEarnedSum = (float) $scoredSubs->sum('score');
        $assignMaxSum = (float) $scoredSubs->sum(fn ($s) => (float) $s->assignment->total_points);
        $overallAssignmentAvg = $assignMaxSum > 0 ? round(min(100, ($assignEarnedSum / $assignMaxSum) * 100), 1) : null;

        // ── Untaken / Upcoming / Missed quizzes (whereNotExists, zero N+1) ─
        $subjectIds = $subjects->pluck('id');

        $untakenQuizzes = $subjectIds->isNotEmpty()
            ? Quiz::whereIn('subject_id', $subjectIds)
                ->where('is_active', true)
                ->whereNotExists(function ($sub) use ($student) {
                    $sub->select(\Illuminate\Support\Facades\DB::raw(1))
                        ->from('quiz_attempts')
                        ->whereColumn('quiz_attempts.quiz_id', 'quizzes.id')
                        ->where('quiz_attempts.student_id', $student->id)
                        ->where('quiz_attempts.is_completed', true)
                        ->where(function ($q) {
                            $q->whereNull('quiz_attempts.status')
                                ->orWhere('quiz_attempts.status', '!=', 'absent');
                        });
                })
                ->with(['subject:id,name,user_id', 'subject.teacher:id,name', 'groups:id'])
                ->orderByDesc('start_time')
                ->get(['id', 'subject_id', 'title', 'start_time', 'end_time', 'duration_minutes', 'total_score', 'is_active'])
                ->filter(fn (Quiz $quiz) => $quiz->appliesToStudent($student))
                ->values()
            : collect();

        // ── Certificates issued to this student (with teacher & subject) ───
        $certificates = StudentCertificate::where('student_id', $student->id)
            ->with(['teacher:id,name', 'subject:id,name', 'template:id,title'])
            ->latest('issued_at')
            ->get(['id', 'student_id', 'teacher_id', 'subject_id', 'certificate_template_id', 'title', 'issued_at', 'pdf_path']);

        $reportExtras = $this->buildReportExtras($student, $subjects, $quizAttempts, $submissions, $untakenQuizzes);

        return view('student.profile.index', array_merge(compact(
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
        ), $reportExtras));
    }

    private function buildReportExtras($student, $subjects, $quizAttempts, $submissions, $untakenQuizzes): array
    {
        $subjectIds = $subjects->pluck('id');
        $attemptsBySubject = $quizAttempts->groupBy(fn ($a) => $a->quiz?->subject_id);
        $untakenBySubject = $untakenQuizzes->groupBy('subject_id');
        $subsBySubject = $submissions->groupBy(fn ($s) => $s->assignment?->subject_id);
        $now = now();
        $totalMissedQuizzes = 0;

        $subjectSummaries = $subjects->map(function ($sub) use ($student, $attemptsBySubject, $untakenBySubject, $subsBySubject, $now, &$totalMissedQuizzes) {
            $subAttempts = $attemptsBySubject->get($sub->id, collect());
            $subUntaken = $untakenBySubject->get($sub->id, collect());
            $subAssignments = $subsBySubject->get($sub->id, collect());

            $scoredQuiz = $subAttempts->filter(fn ($a) => $a->score !== null && (float) ($a->quiz?->total_score ?? 0) > 0);
            $qEarned = (float) $scoredQuiz->sum('score');
            $qMax = (float) $scoredQuiz->sum(fn ($a) => (float) $a->quiz->total_score);
            $quizAvgPct = $qMax > 0 ? round(min(100, ($qEarned / $qMax) * 100), 1) : null;

            $scoredAssign = $subAssignments->filter(fn ($s) => $s->status !== 'missed' && $s->score !== null && (float) ($s->assignment?->total_points ?? 0) > 0);
            $aEarned = (float) $scoredAssign->sum('score');
            $aMax = (float) $scoredAssign->sum(fn ($s) => (float) $s->assignment->total_points);
            $assignAvgPct = $aMax > 0 ? round(min(100, ($aEarned / $aMax) * 100), 1) : null;

            // Respect per-group end_time override (zero N+1 since groups:id & student->subjects are preloaded)
            $missedCount = $subUntaken->filter(function (Quiz $q) use ($student, $now) {
                $end = $q->getStudentTiming($student)->end_time;
                return $end && $end->lt($now);
            })->count();
            $totalMissedQuizzes += $missedCount;

            $subTotalEarned = $qEarned + $aEarned;
            $subTotalMax = $qMax + $aMax;
            $subOverallPct = $subTotalMax > 0 ? round(min(100, ($subTotalEarned / $subTotalMax) * 100), 1) : null;

            return [
                'subject_id' => (int) $sub->id,
                'subject_name' => $sub->name,
                'teacher_name' => $sub->teacher?->name ?? '—',
                'quizzes_taken' => $subAttempts->count(),
                'quizzes_missed' => $missedCount,
                'quiz_avg_pct' => $quizAvgPct,
                'assignments_count' => $subAssignments->whereIn('status', ['submitted', 'graded'])->count(),
                'assign_avg_pct' => $assignAvgPct,
                'overall_pct' => $subOverallPct,
            ];
        });

        $unitEvaluations = $subjectIds->isNotEmpty()
            ? \Illuminate\Support\Facades\DB::table('quiz_responses')
                ->join('quiz_attempts', 'quiz_responses.quiz_attempt_id', '=', 'quiz_attempts.id')
                ->join('quiz_questions', 'quiz_responses.quiz_question_id', '=', 'quiz_questions.id')
                ->leftJoin('quiz_options', 'quiz_responses.quiz_option_id', '=', 'quiz_options.id')
                ->join('questions', 'quiz_questions.question_id', '=', 'questions.id')
                ->join('units', 'questions.unit_id', '=', 'units.id')
                ->join('subjects', 'units.subject_id', '=', 'subjects.id')
                ->where('quiz_attempts.student_id', $student->id)
                ->where('quiz_attempts.is_completed', true)
                ->where(function ($q) {
                    $q->whereNull('quiz_attempts.status')
                        ->orWhere('quiz_attempts.status', '!=', 'absent');
                })
                ->selectRaw('units.id as unit_id, units.name as unit_name, subjects.name as subject_name, COUNT(*) as total_answered, SUM(CASE WHEN COALESCE(quiz_options.is_correct, 0) = 1 OR COALESCE(quiz_responses.score, 0) > 0 THEN 1 ELSE 0 END) as correct_count')
                ->groupBy('units.id', 'units.name', 'subjects.name')
                ->orderBy('subjects.name')
                ->orderBy('units.name')
                ->get()
                ->map(function ($u) {
                    $pct = $u->total_answered > 0 ? round(($u->correct_count / $u->total_answered) * 100, 1) : 0;
                    return [
                        'unit_name' => $u->unit_name,
                        'subject_name' => $u->subject_name,
                        'total_answered' => (int) $u->total_answered,
                        'correct_count' => (int) $u->correct_count,
                        'pct' => $pct,
                    ];
                })
            : collect();

        // Truly weighted overall percentage: SUM(earned) / SUM(max) * 100
        $totalEarned = 0.0;
        $totalMax = 0.0;
        foreach ($quizAttempts as $a) {
            $tot = (float) ($a->quiz?->total_score ?? 0);
            if ($a->score !== null && $tot > 0) {
                $totalEarned += (float) $a->score;
                $totalMax += $tot;
            }
        }
        foreach ($submissions as $s) {
            $tot = (float) ($s->assignment?->total_points ?? 0);
            if ($s->status !== 'missed' && $s->score !== null && $tot > 0) {
                $totalEarned += (float) $s->score;
                $totalMax += $tot;
            }
        }

        $totalDueQuizzes = $quizAttempts->count() + $totalMissedQuizzes;
        $completionRate = $totalDueQuizzes > 0
            ? (int) round(($quizAttempts->count() / $totalDueQuizzes) * 100)
            : null;

        // Cross-subject smart insights (computed purely in memory — ZERO extra SQL queries!)
        $scoredSubjects = $subjectSummaries->filter(fn (array $row) => $row['overall_pct'] !== null)->values();
        $strongestSubject = $scoredSubjects->sortByDesc('overall_pct')->first();
        $weakestSubject = $scoredSubjects->count() > 1
            ? $scoredSubjects->sortBy('overall_pct')->first()
            : ($scoredSubjects->first() && $scoredSubjects->first()['overall_pct'] < 75 ? $scoredSubjects->first() : null);
        $weakestUnit = $unitEvaluations->filter(fn (array $u) => $u['pct'] < 75)->sortBy('pct')->first();

        $smartNotes = [];
        $isAr = app()->getLocale() === 'ar';

        if ($strongestSubject && $strongestSubject['overall_pct'] >= 75) {
            $smartNotes[] = [
                'type' => 'positive',
                'text' => $isAr
                    ? "أداء ممتاز في مادة «{$strongestSubject['subject_name']}» بنسبة {$strongestSubject['overall_pct']}% — استمر على هذا المستوى!"
                    : "Strong performance in {$strongestSubject['subject_name']} ({$strongestSubject['overall_pct']}%) — keep it up!",
            ];
        }

        if ($weakestSubject && $weakestSubject['subject_id'] !== ($strongestSubject['subject_id'] ?? null)) {
            $smartNotes[] = [
                'type' => 'warning',
                'text' => $isAr
                    ? "مادة «{$weakestSubject['subject_name']}» تحتاج تركيز أكبر حالياً (معدلك {$weakestSubject['overall_pct']}%)."
                    : "{$weakestSubject['subject_name']} needs more focus right now (average {$weakestSubject['overall_pct']}%).",
            ];
        } elseif ($weakestSubject && $weakestSubject['overall_pct'] < 75) {
            $smartNotes[] = [
                'type' => 'warning',
                'text' => $isAr
                    ? "ننصح بمراجعة مادة «{$weakestSubject['subject_name']}» لرفع معدلك من {$weakestSubject['overall_pct']}%."
                    : "Review {$weakestSubject['subject_name']} to raise your average above {$weakestSubject['overall_pct']}%.",
            ];
        }

        if ($totalMissedQuizzes > 0) {
            $smartNotes[] = [
                'type' => 'alert',
                'text' => $isAr
                    ? "لديك {$totalMissedQuizzes} اختبار فائت — حاول الالتزام بمواعيد الاختبارات القادمة."
                    : "You have {$totalMissedQuizzes} missed quiz(zes) — try to complete upcoming quizzes on time.",
            ];
        }

        if ($weakestUnit) {
            $smartNotes[] = [
                'type' => 'info',
                'text' => $isAr
                    ? "أكثر وحدة تحتاج مراجعة: «{$weakestUnit['unit_name']}» في مادة «{$weakestUnit['subject_name']}» ({$weakestUnit['pct']}%)."
                    : "Unit needing review: {$weakestUnit['unit_name']} in {$weakestUnit['subject_name']} ({$weakestUnit['pct']}%).",
            ];
        }

        return [
            'subjectSummaries' => $subjectSummaries,
            'unitEvaluations' => $unitEvaluations,
            'overallWeightedPct' => $totalMax > 0 ? round(min(100, ($totalEarned / $totalMax) * 100), 1) : null,
            'completionRate' => $completionRate,
            'strongestSubject' => $strongestSubject,
            'weakestSubject' => $weakestSubject,
            'smartNotes' => $smartNotes,
        ];
    }

    // ─── Update password ──────────────────────────────────────────────────────

    public function updatePassword(Request $request): RedirectResponse
    {
        $student = Auth::guard('student')->user();

        $request->validate([
            'current_password' => ['required', 'string', 'max:255'],
            'password'         => ['required', 'string', 'min:6', 'max:255', 'confirmed'],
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

        $subjectIds = $subjects->pluck('id');
        $takenQuizIds = $quizAttempts->pluck('quiz_id')->all();
        $untakenQuizzes = $subjectIds->isNotEmpty()
            ? Quiz::whereIn('subject_id', $subjectIds)
                ->where('is_active', true)
                ->whereNotIn('id', $takenQuizIds)
                ->with(['subject:id,name,user_id', 'subject.teacher:id,name'])
                ->orderByDesc('start_time')
                ->get()
            : collect();

        // All active assignments across student's subjects (so missed/pending also appear in report)
        $submissionsByAssignment = $submissions->keyBy('assignment_id');
        $allAssignments = $subjectIds->isNotEmpty()
            ? \App\Models\Assignment::whereIn('subject_id', $subjectIds)
                ->where('is_active', true)
                ->with('subject:id,name')
                ->orderByDesc('due_time')
                ->get()
            : collect();

        // Single-query per-unit mastery evaluation (zero N+1)
        $unitEvaluations = \Illuminate\Support\Facades\DB::table('quiz_responses')
            ->join('quiz_attempts', 'quiz_responses.quiz_attempt_id', '=', 'quiz_attempts.id')
            ->join('quiz_questions', 'quiz_responses.quiz_question_id', '=', 'quiz_questions.id')
            ->leftJoin('quiz_options', 'quiz_responses.quiz_option_id', '=', 'quiz_options.id')
            ->join('questions', 'quiz_questions.question_id', '=', 'questions.id')
            ->join('units', 'questions.unit_id', '=', 'units.id')
            ->join('subjects', 'units.subject_id', '=', 'subjects.id')
            ->where('quiz_attempts.student_id', $student->id)
            ->where('quiz_attempts.is_completed', true)
            ->selectRaw('units.id as unit_id, units.name as unit_name, subjects.name as subject_name, COUNT(*) as total_answered, SUM(CASE WHEN COALESCE(quiz_options.is_correct, 0) = 1 OR COALESCE(quiz_responses.score, 0) > 0 THEN 1 ELSE 0 END) as correct_count')
            ->groupBy('units.id', 'units.name', 'subjects.name')
            ->orderBy('subjects.name')
            ->orderBy('units.name')
            ->get()
            ->map(function ($u) {
                $pct = $u->total_answered > 0 ? round(($u->correct_count / $u->total_answered) * 100, 1) : 0;
                return [
                    'unit_name' => $u->unit_name,
                    'subject_name' => $u->subject_name,
                    'total_answered' => (int) $u->total_answered,
                    'correct_count' => (int) $u->correct_count,
                    'pct' => $pct,
                ];
            });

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

            $scoredQuiz = $subAttempts->filter(fn ($a) => $a->score !== null && (float) ($a->quiz?->total_score ?? 0) > 0);
            $qEarned = (float) $scoredQuiz->sum('score');
            $qMax = (float) $scoredQuiz->sum(fn ($a) => (float) $a->quiz->total_score);
            $quizAvgPct = $qMax > 0 ? round(min(100, ($qEarned / $qMax) * 100), 1) : null;

            $scoredAssign = $subAssignments->filter(fn ($s) => $s->status !== 'missed' && $s->score !== null && (float) ($s->assignment?->total_points ?? 0) > 0);
            $aEarned = (float) $scoredAssign->sum('score');
            $aMax = (float) $scoredAssign->sum(fn ($s) => (float) $s->assignment->total_points);
            $assignAvgPct = $aMax > 0 ? round(min(100, ($aEarned / $aMax) * 100), 1) : null;

            $missedCount = $subUntaken->filter(fn ($q) => $q->end_time && $q->end_time->isPast())->count();

            $subTotalEarned = $qEarned + $aEarned;
            $subTotalMax = $qMax + $aMax;
            $subOverallPct = $subTotalMax > 0 ? round(min(100, ($subTotalEarned / $subTotalMax) * 100), 1) : null;

            return [
                'subject_id' => (int) $sub->id,
                'subject_name' => $sub->name,
                'teacher_name' => $sub->teacher?->name ?? '—',
                'quizzes_taken' => $subAttempts->count(),
                'quizzes_missed' => $missedCount,
                'quiz_avg_pct' => $quizAvgPct,
                'assignments_count' => $subAssignments->whereIn('status', ['submitted', 'graded'])->count(),
                'assign_avg_pct' => $assignAvgPct,
                'overall_pct' => $subOverallPct,
            ];
        });

        // Check if dompdf is installed
        if (!class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            // Fallback: render plain HTML print view
            return response()->view('student.profile.pdf', compact(
                'student', 'subjects', 'quizAttempts', 'submissions',
                'quizStatsBySubject', 'overallQuizAvg', 'overallAssignmentAvg',
                'certificates', 'untakenQuizzes', 'subjectSummaries',
                'allAssignments', 'submissionsByAssignment', 'unitEvaluations', 'lang'
            ));
        }

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('student.profile.pdf', compact(
            'student', 'subjects', 'quizAttempts', 'submissions',
            'quizStatsBySubject', 'overallQuizAvg', 'overallAssignmentAvg',
            'certificates', 'untakenQuizzes', 'subjectSummaries',
            'allAssignments', 'submissionsByAssignment', 'unitEvaluations', 'lang'
        ))->setPaper('a4');

        return $pdf->download("student-report-{$student->id}-{$lang}.pdf");
    }
}
