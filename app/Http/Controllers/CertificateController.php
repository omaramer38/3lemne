<?php

namespace App\Http\Controllers;

use App\Jobs\GenerateCertificatePdfJob;
use App\Models\AssignmentSubmission;
use App\Models\CertificateTemplate;
use App\Models\QuizAttempt;
use App\Models\Student;
use App\Models\StudentCertificate;
use App\Models\Subject;
use App\Services\CertificatePdfService;
use App\Services\StudentPortalCache;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CertificateController extends Controller
{
    public function index(): View
    {
        $teacher = Auth::user();

        $templates = CertificateTemplate::where('user_id', $teacher->id)
            ->with('subject:id,name')
            ->withCount('certificates')
            ->latest()
            ->get();

        $certificates = StudentCertificate::where('teacher_id', $teacher->id)
            ->with(['student:id,full_name,phone', 'subject:id,name', 'template:id,title'])
            ->latest('issued_at')
            ->paginate(20);

        // Map per-teacher student_name overrides in 1 batch query (no N+1)
        $studentNamesByKey = [];
        $certStudentIds = $certificates->getCollection()->pluck('student_id')->filter()->unique()->all();
        $certSubjectIds = $certificates->getCollection()->pluck('subject_id')->filter()->unique()->all();
        if (! empty($certStudentIds) && ! empty($certSubjectIds)) {
            $overrides = DB::table('student_subjects')
                ->whereIn('student_id', $certStudentIds)
                ->whereIn('subject_id', $certSubjectIds)
                ->whereNotNull('student_name')
                ->get(['student_id', 'subject_id', 'student_name']);
            foreach ($overrides as $ov) {
                if ($ov->student_name !== '') {
                    $studentNamesByKey[$ov->subject_id . ':' . $ov->student_id] = $ov->student_name;
                }
            }
        }

        $subjects = Subject::where('user_id', $teacher->id)->orderBy('name')->get(['id', 'name']);

        return view('certificates.index', compact('templates', 'certificates', 'subjects', 'studentNamesByKey'));
    }

    public function store(Request $request): RedirectResponse
    {
        $teacher = Auth::user();

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'subject_id' => [
                'nullable',
                Rule::exists('subjects', 'id')->where(fn ($q) => $q->where('user_id', $teacher->id)),
            ],
            'orientation' => ['required', 'in:landscape,portrait'],
            'background' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:6144',
                'dimensions:max_width=4000,max_height=4000',
            ],
        ]);

        $path = $request->file('background')->store("certificate-templates/{$teacher->id}", 'local');

        $template = CertificateTemplate::create([
            'user_id' => $teacher->id,
            'subject_id' => $validated['subject_id'] ?? null,
            'title' => $validated['title'],
            'background_path' => $path,
            'orientation' => $validated['orientation'],
        ]);

        return redirect()
            ->route('certificates.edit', $template)
            ->with('success', app()->getLocale() === 'ar'
                ? 'تم رفع تصميم الشهادة! اضغط على الصورة لتحديد مكان اسم الطالب والدرجة.'
                : 'Template uploaded! Click on the preview to position student name and score.');
    }

    public function edit(Request $request, CertificateTemplate $template): View
    {
        abort_unless($template->user_id === Auth::id(), 403);

        $teacherId = Auth::id();
        $studentSearch = trim((string) $request->query('student_q', ''));
        $subjects = Subject::where('user_id', $teacherId)->orderBy('name')->get(['id', 'name']);

        $studentsQuery = $template->subject_id
            ? Student::whereHas('subjects', fn ($q) => $q->whereKey($template->subject_id))
            : Student::where(function ($q) use ($teacherId) {
                $q->where('user_id', $teacherId)
                    ->orWhereHas('subjects', fn ($sq) => $sq->where('subjects.user_id', $teacherId));
            });

        if ($studentSearch !== '') {
            $like = '%' . addcslashes($studentSearch, '%_\\') . '%';
            $studentsQuery->where(function ($q) use ($like) {
                $q->where('full_name', 'like', $like)
                    ->orWhere('phone', 'like', $like);
            });
        }

        $students = $studentsQuery
            ->orderBy('full_name')
            ->limit(500)
            ->get(['id', 'full_name', 'phone']);

        // Apply per-teacher student_name override in 1 batch query (no N+1)
        $overrideNames = [];
        if ($students->isNotEmpty()) {
            $overrideQuery = DB::table('student_subjects')
                ->whereIn('student_id', $students->pluck('id'))
                ->whereNotNull('student_name')
                ->where('student_name', '!=', '');

            if ($template->subject_id) {
                $overrideQuery->where('subject_id', $template->subject_id);
            } else {
                $overrideQuery->whereIn('subject_id', $subjects->pluck('id'));
            }

            $overrideNames = $overrideQuery->pluck('student_name', 'student_id')->all();
        }

        foreach ($students as $student) {
            if (! empty($overrideNames[$student->id])) {
                $student->setAttribute('full_name', $overrideNames[$student->id]);
            }
        }

        return view('certificates.edit', compact('template', 'subjects', 'students', 'studentSearch'));
    }

    public function update(Request $request, CertificateTemplate $template): RedirectResponse
    {
        abort_unless($template->user_id === Auth::id(), 403);

        $allowedFonts = [
            'DejaVu Sans',
            'Cairo',
            'Amiri',
            'Tajawal',
            'Changa',
            'Playfair Display',
            'DejaVu Serif',
            'Courier',
        ];

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'subject_id' => [
                'nullable',
                Rule::exists('subjects', 'id')->where(fn ($q) => $q->where('user_id', Auth::id())),
            ],
            'orientation' => ['required', 'in:landscape,portrait'],
            'font_family' => ['required', Rule::in($allowedFonts)],
            'custom_google_font' => ['nullable', 'string', 'max:100', 'regex:/^[a-zA-Z0-9\s\-]+$/'],
            'name_x' => ['required', 'numeric', 'between:0,100'],
            'name_y' => ['required', 'numeric', 'between:0,100'],
            'name_font_size' => ['required', 'integer', 'between:10,96'],
            'name_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'show_score' => ['nullable', 'boolean'],
            'score_x' => ['required', 'numeric', 'between:0,100'],
            'score_y' => ['required', 'numeric', 'between:0,100'],
            'score_font_size' => ['required', 'integer', 'between:10,80'],
            'score_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'show_date' => ['nullable', 'boolean'],
            'date_x' => ['required', 'numeric', 'between:0,100'],
            'date_y' => ['required', 'numeric', 'between:0,100'],
            'date_font_size' => ['required', 'integer', 'between:8,60'],
            'date_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'date_format' => ['required', 'in:d / m / Y,Y / m / d,d-m-Y,d M Y,M d, Y'],
            'show_teacher' => ['nullable', 'boolean'],
            'teacher_label' => ['nullable', 'string', 'max:120'],
            'teacher_x' => ['required', 'numeric', 'between:0,100'],
            'teacher_y' => ['required', 'numeric', 'between:0,100'],
            'teacher_font_size' => ['required', 'integer', 'between:10,80'],
            'teacher_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);

        $template->update([
            'title' => $validated['title'],
            'subject_id' => $validated['subject_id'] ?? null,
            'orientation' => $validated['orientation'],
            'font_family' => $validated['font_family'],
            'custom_google_font' => !empty($validated['custom_google_font']) ? trim($validated['custom_google_font']) : null,
            'name_x' => $validated['name_x'],
            'name_y' => $validated['name_y'],
            'name_font_size' => $validated['name_font_size'],
            'name_color' => $validated['name_color'],
            'show_score' => $request->boolean('show_score'),
            'score_x' => $validated['score_x'],
            'score_y' => $validated['score_y'],
            'score_font_size' => $validated['score_font_size'],
            'score_color' => $validated['score_color'],
            'show_date' => $request->boolean('show_date'),
            'date_x' => $validated['date_x'],
            'date_y' => $validated['date_y'],
            'date_font_size' => $validated['date_font_size'],
            'date_color' => $validated['date_color'],
            'date_format' => $validated['date_format'],
            'show_teacher' => $request->boolean('show_teacher'),
            'teacher_label' => $validated['teacher_label'] ?? null,
            'teacher_x' => $validated['teacher_x'],
            'teacher_y' => $validated['teacher_y'],
            'teacher_font_size' => $validated['teacher_font_size'],
            'teacher_color' => $validated['teacher_color'],
        ]);

        // Batch-invalidate cached PDFs (1 delete call + 1 SQL UPDATE instead of N+1 loop!)
        $pdfPaths = $template->certificates()
            ->whereNotNull('pdf_path')
            ->pluck('pdf_path')
            ->filter()
            ->values()
            ->all();

        if (! empty($pdfPaths)) {
            Storage::disk('local')->delete($pdfPaths);
            $template->certificates()->whereNotNull('pdf_path')->update(['pdf_path' => null]);
        }

        return back()->with('success', app()->getLocale() === 'ar'
            ? 'تم حفظ إعدادات وأماكن النصوص على الشهادة بنجاح.'
            : 'Certificate layout saved successfully.');
    }

    public function background(CertificateTemplate $template)
    {
        abort_unless($template->user_id === Auth::id(), 403);
        abort_unless(Storage::disk('local')->exists($template->background_path), 404);

        return Storage::disk('local')->response($template->background_path, null, [
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    public function destroy(CertificateTemplate $template): RedirectResponse
    {
        abort_unless($template->user_id === Auth::id(), 403);

        // Batch-delete orphaned generated PDFs belonging to this template
        $pdfPaths = $template->certificates()
            ->whereNotNull('pdf_path')
            ->pluck('pdf_path')
            ->filter()
            ->values()
            ->all();

        if (! empty($pdfPaths)) {
            Storage::disk('local')->delete($pdfPaths);
        }

        if ($template->background_path && Storage::disk('local')->exists($template->background_path)) {
            Storage::disk('local')->delete($template->background_path);
        }

        $template->delete();

        return redirect()->route('certificates.index')->with('success', app()->getLocale() === 'ar'
            ? 'تم حذف قالب الشهادة.'
            : 'Certificate template deleted.');
    }

    public function issue(Request $request, CertificateTemplate $template): RedirectResponse
    {
        abort_unless($template->user_id === Auth::id(), 403);

        $validated = $request->validate([
            'student_ids' => ['required', 'array', 'min:1', 'max:500'],
            'student_ids.*' => ['integer', 'exists:students,id'],
            'score_text' => ['nullable', 'string', 'max:100'],
            'subject_id' => [
                'nullable',
                Rule::exists('subjects', 'id')->where(fn ($q) => $q->where('user_id', Auth::id())),
            ],
        ]);

        $subjectId = $validated['subject_id'] ?? $template->subject_id;

        // Security: only issue to students actually belonging to this teacher (or enrolled in the subject)
        $allowedStudentIds = Student::whereIn('id', $validated['student_ids'])
            ->where(function ($q) use ($subjectId) {
                if ($subjectId) {
                    $q->whereHas('subjects', fn ($sq) => $sq->whereKey($subjectId));
                } else {
                    $q->where('user_id', Auth::id());
                }
            })
            ->pluck('id');

        if ($allowedStudentIds->isEmpty()) {
            return back()->with('error', app()->getLocale() === 'ar'
                ? 'لا يوجد طلاب مصرح بإصدار شهادات لهم في الاختيار.'
                : 'No eligible students found for this template.');
        }

        $issued = DB::transaction(function () use ($allowedStudentIds, $template, $subjectId, $validated) {
            $now = now();
            $teacherId = Auth::id();
            $codes = [];
            $rows = [];

            foreach ($allowedStudentIds as $studentId) {
                $code = 'CERT-' . strtoupper(Str::random(10));
                $codes[] = $code;
                $rows[] = [
                    'certificate_template_id' => $template->id,
                    'teacher_id' => $teacherId,
                    'student_id' => $studentId,
                    'subject_id' => $subjectId,
                    'title' => $template->title,
                    'score_text' => $validated['score_text'] ?? null,
                    'issued_code' => $code,
                    'issued_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            // Batch insert avoids N+1 single-row INSERTs when issuing to a full class
            StudentCertificate::insert($rows);

            return StudentCertificate::where('teacher_id', $teacherId)
                ->whereIn('issued_code', $codes)
                ->get(['id', 'student_id']);
        });

        foreach ($issued as $certificate) {
            // Queue PDF generation so issuing to a full class doesn't block the HTTP request
            GenerateCertificatePdfJob::dispatch($certificate->id);
            StudentPortalCache::forgetStudent($certificate->student_id);
        }

        return back()->with('success', app()->getLocale() === 'ar'
            ? 'تم إصدار ' . count($issued) . ' شهادة بنجاح وجاري تجهيز ملفات الـ PDF.'
            : count($issued) . ' certificate(s) issued and queued for PDF generation.');
    }

    /**
     * Bulk issue certificates to students who achieved at least a threshold score/percentage on a quiz.
     */
    public function issueFromQuiz(Request $request, Subject $subject, \App\Models\Quiz $quiz): RedirectResponse
    {
        $this->authorize('view', $subject);
        $this->authorize('view', $quiz);
        abort_unless($quiz->subject_id === $subject->id, 404);

        $validated = $request->validate([
            'certificate_template_id' => [
                'required',
                Rule::exists('certificate_templates', 'id')->where(fn ($q) => $q->where('user_id', Auth::id())),
            ],
            'min_mode' => ['required', 'in:percent,score'],
            'min_value' => ['required', 'numeric', 'min:0'],
            'score_format' => ['required', 'in:fraction,percent,both,none'],
        ]);

        $template = CertificateTemplate::where('user_id', Auth::id())
            ->findOrFail($validated['certificate_template_id']);

        $totalScore = (float) ($quiz->total_score ?? 0);
        $minRawScore = $validated['min_mode'] === 'percent'
            ? ($totalScore > 0 ? ($validated['min_value'] / 100) * $totalScore : 0)
            : (float) $validated['min_value'];

        $eligibleAttempts = $quiz->attempts()
            ->where('is_completed', true)
            ->where('status', '!=', 'absent')
            ->whereNotNull('score')
            ->where('score', '>=', $minRawScore)
            ->get(['id', 'student_id', 'score']);

        if ($eligibleAttempts->isEmpty()) {
            return back()->with('error', app()->getLocale() === 'ar'
                ? 'لا يوجد طلاب حاصلين على الدرجة المطلوبة أو أعلى في هذا الكويز.'
                : 'No students met the minimum score threshold on this quiz.');
        }

        // Prevent duplicate certificates for the same student + template + quiz title
        $certTitle = $template->title;
        $existingStudentIds = StudentCertificate::where('certificate_template_id', $template->id)
            ->where('teacher_id', Auth::id())
            ->where('subject_id', $subject->id)
            ->where('title', $certTitle)
            ->whereIn('student_id', $eligibleAttempts->pluck('student_id'))
            ->pluck('student_id')
            ->all();

        $skipped = 0;
        $issued = DB::transaction(function () use ($eligibleAttempts, $existingStudentIds, $template, $subject, $certTitle, $totalScore, $validated, &$skipped) {
            $created = [];
            $seen = array_flip($existingStudentIds);

            foreach ($eligibleAttempts as $attempt) {
                if (isset($seen[$attempt->student_id])) {
                    $skipped++;
                    continue;
                }
                $seen[$attempt->student_id] = true;

                $scoreVal = round((float) $attempt->score, 1);
                $pctVal = $totalScore > 0 ? round(($scoreVal / $totalScore) * 100, 1) : 0;

                $scoreText = match ($validated['score_format']) {
                    'fraction' => "{$scoreVal} / {$totalScore}",
                    'percent' => "{$pctVal}%",
                    'both' => "{$scoreVal} / {$totalScore} ({$pctVal}%)",
                    default => null,
                };

                $created[] = StudentCertificate::create([
                    'certificate_template_id' => $template->id,
                    'teacher_id' => Auth::id(),
                    'student_id' => $attempt->student_id,
                    'subject_id' => $subject->id,
                    'title' => $certTitle,
                    'score_text' => $scoreText,
                    'issued_code' => 'CERT-' . strtoupper(Str::random(10)),
                    'issued_at' => now(),
                ]);
            }

            return $created;
        });

        foreach ($issued as $certificate) {
            GenerateCertificatePdfJob::dispatch($certificate->id);
            StudentPortalCache::forgetStudent($certificate->student_id);
        }

        if (empty($issued)) {
            return back()->with('error', app()->getLocale() === 'ar'
                ? 'تم إصدار هذه الشهادة بالفعل لجميع الطلاب المؤهلين.'
                : 'All eligible students have already received this certificate.');
        }

        $msg = app()->getLocale() === 'ar'
            ? 'تم إصدار ' . count($issued) . ' شهادة بنجاح وجاري تجهيز ملفات الـ PDF' . ($skipped > 0 ? " (تم تخطي {$skipped} طالب معاهم الشهادة بالفعل)." : '.')
            : count($issued) . ' certificate(s) issued and queued for PDF generation' . ($skipped > 0 ? " ({$skipped} duplicate skipped)." : '.');

        return back()
            ->with('success', $msg)
            ->with('issued_certificates_summary', [
                'issued_count' => count($issued),
                'skipped_count' => $skipped,
                'template_title' => $template->title,
                'min_mode' => $validated['min_mode'],
                'min_value' => $validated['min_value'],
            ]);
    }

    public function download(StudentCertificate $certificate, CertificatePdfService $pdfService)
    {
        $webUser = Auth::guard('web')->user();
        $student = Auth::guard('student')->user();

        $isOwningTeacher = $webUser && $webUser->role === 'teacher' && $certificate->teacher_id === $webUser->id;
        $isOwningStudent = $student && $student->id === $certificate->student_id;
        $isAdmin = $webUser && $webUser->role === 'admin';

        abort_unless($isOwningTeacher || $isOwningStudent || $isAdmin, 403);

        $path = $pdfService->ensurePdfExists($certificate);

        return Storage::disk('local')->download($path, "certificate-{$certificate->issued_code}.pdf");
    }

    /**
     * Teacher-only PDF report for ONE student scoped strictly to THIS teacher's subject
     * so it can be shared with the student's parent without leaking other teachers' data.
     */
    public function subjectStudentReportPdf(Request $request, Subject $subject, Student $student)
    {
        $this->authorize('view', $subject);

        $studentWithPivot = $subject->students()->whereKey($student->id)->first();
        abort_unless($studentWithPivot, 404);

        $lang = in_array($request->query('lang'), ['ar', 'en'], true)
            ? $request->query('lang')
            : (app()->getLocale() === 'en' ? 'en' : 'ar');

        $subject->loadMissing('teacher:id,name');

        // Apply per-teacher overrides (student_name & parents_phone) in memory without mutating DB
        $displayName = $studentWithPivot->pivot->student_name ?: $student->full_name;
        $displayParentsPhone = $studentWithPivot->pivot->parents_phone ?: $student->parents_phone;
        $studentGroupId = $studentWithPivot->pivot->group_id;
        $enrolledAt = $studentWithPivot->pivot->created_at;

        $groupName = $studentGroupId
            ? DB::table('groups')->where('id', $studentGroupId)->value('name')
            : null;

        // Check monthly payment status (1 lightweight EXISTS query)
        $hasPaidThisMonth = DB::table('student_payments')
            ->where('student_id', $student->id)
            ->where('subject_id', $subject->id)
            ->where('type', 'monthly')
            ->whereNotNull('paid_at')
            ->whereBetween('paid_at', [now()->startOfMonth()->toDateTimeString(), now()->endOfMonth()->toDateTimeString()])
            ->exists();

        // Only include active quizzes assigned to THIS student's group (or all groups)
        $allActiveQuizzes = $subject->quizzes()
            ->where('is_active', true)
            ->with('groups:id')
            ->orderByDesc('start_time')
            ->get(['id', 'title', 'start_time', 'end_time', 'total_score']);

        $allActiveQuizIds = $allActiveQuizzes->pluck('id');

        $attemptsByQuiz = $allActiveQuizIds->isNotEmpty()
            ? QuizAttempt::where('student_id', $student->id)
                ->whereIn('quiz_id', $allActiveQuizIds)
                ->get(['id', 'quiz_id', 'student_id', 'score', 'status', 'is_completed', 'started_at', 'submitted_at'])
                ->keyBy('quiz_id')
            : collect();

        $quizzes = $allActiveQuizzes->filter(function ($quiz) use ($studentGroupId, $enrolledAt, $attemptsByQuiz) {
            if ($attemptsByQuiz->has($quiz->id)) {
                return true;
            }
            if ($enrolledAt && $quiz->end_time && $quiz->end_time->lt($enrolledAt)) {
                return false;
            }
            if ($quiz->groups->isEmpty()) {
                return true;
            }
            return $studentGroupId && $quiz->groups->contains('id', $studentGroupId);
        })->values();

        $quizIds = $quizzes->pluck('id');

        // Only include active assignments assigned to THIS student's group (or all groups)
        $submissions = AssignmentSubmission::where('student_id', $student->id)
            ->whereHas('assignment', fn ($q) => $q->where('subject_id', $subject->id))
            ->with('assignment:id,title,due_time,total_points')
            ->orderByDesc('submitted_at')
            ->get();

        $submissionsByAssignment = $submissions->keyBy('assignment_id');
        $allAssignments = $subject->assignments()
            ->where('is_active', true)
            ->with('groups:id')
            ->orderByDesc('due_time')
            ->get(['id', 'title', 'due_time', 'total_points'])
            ->filter(function ($assignment) use ($studentGroupId, $submissionsByAssignment) {
                if ($submissionsByAssignment->has($assignment->id)) {
                    return true;
                }
                if ($assignment->groups->isEmpty()) {
                    return true;
                }
                return $studentGroupId && $assignment->groups->contains('id', $studentGroupId);
            })
            ->values();

        // Cache subject-wide quiz benchmarks for 5 min (works on database/file cache & Redis)
        $subjectBenchmarks = Cache::remember("subject_report_benchmarks:{$subject->id}", now()->addMinutes(5), function () use ($subject, $allActiveQuizIds) {
            if ($allActiveQuizIds->isEmpty()) {
                return [
                    'per_quiz_avg' => [],
                    'class_avg_pct' => null,
                    'highest_pct' => null,
                    'student_avgs' => [],
                ];
            }

            $perQuizAvg = DB::table('quiz_attempts')
                ->whereIn('quiz_id', $allActiveQuizIds)
                ->where('is_completed', true)
                ->whereNotNull('score')
                ->groupBy('quiz_id')
                ->selectRaw('quiz_id, AVG(score) as avg_score, COUNT(*) as attempts_count')
                ->get()
                ->mapWithKeys(fn ($row) => [$row->quiz_id => round((float) $row->avg_score, 1)])
                ->all();

            $studentAvgs = DB::table('quiz_attempts')
                ->join('quizzes', 'quizzes.id', '=', 'quiz_attempts.quiz_id')
                ->where('quizzes.subject_id', $subject->id)
                ->where('quizzes.is_active', true)
                ->where('quizzes.total_score', '>', 0)
                ->where('quiz_attempts.is_completed', true)
                ->whereNotNull('quiz_attempts.score')
                ->groupBy('quiz_attempts.student_id')
                ->selectRaw('quiz_attempts.student_id, AVG(CASE WHEN (quiz_attempts.score * 1.0) / quizzes.total_score > 1 THEN 100 ELSE ((quiz_attempts.score * 1.0) / quizzes.total_score) * 100 END) as avg_pct')
                ->pluck('avg_pct', 'student_id')
                ->map(fn ($v) => round((float) $v, 1))
                ->all();

            $classAvgPct = count($studentAvgs) > 0 ? round(array_sum($studentAvgs) / count($studentAvgs)) : null;
            $highestPct = count($studentAvgs) > 0 ? round(max($studentAvgs)) : null;

            return [
                'per_quiz_avg' => $perQuizAvg,
                'class_avg_pct' => $classAvgPct,
                'highest_pct' => $highestPct,
                'student_avgs' => $studentAvgs,
            ];
        });

        // Compute student percentile rank from cached map (O(N) in PHP, 0 DB queries)
        $studentRankPercentile = null;
        $studentRankPosition = null;
        $rankedCount = count($subjectBenchmarks['student_avgs']);
        if ($rankedCount > 0 && isset($subjectBenchmarks['student_avgs'][$student->id])) {
            $myPct = $subjectBenchmarks['student_avgs'][$student->id];
            $betterOrEqual = collect($subjectBenchmarks['student_avgs'])->filter(fn ($pct) => $pct >= $myPct)->count();
            $higherCount = collect($subjectBenchmarks['student_avgs'])->filter(fn ($pct) => $pct > $myPct)->count();
            $studentRankPosition = $higherCount + 1;
            $studentRankPercentile = (int) max(1, min(100, ceil(($betterOrEqual / $rankedCount) * 100)));
        }

        // Only count materials/videos THIS student is actually subscribed to / eligible for (0 N+1!)
        $eligibleMaterialIds = \App\Models\Material::where('subject_id', $subject->id)
            ->where('is_active', true)
            ->with(['playlist:id,is_active,access_scope,requires_payment', 'playlist.groups:id', 'playlist.students:id'])
            ->get(['id', 'playlist_id', 'is_active'])
            ->filter(function ($material) use ($student, $studentGroupId, $hasPaidThisMonth) {
                $playlist = $material->playlist;
                if (! $playlist) {
                    return $hasPaidThisMonth;
                }
                if (! $playlist->is_active) {
                    return false;
                }
                if ($playlist->access_scope === 'groups') {
                    if (! $studentGroupId || ! $playlist->groups->contains('id', $studentGroupId)) {
                        return false;
                    }
                } elseif ($playlist->access_scope === 'students' && ! $playlist->students->contains('id', $student->id)) {
                    return false;
                }
                if ($playlist->requires_payment) {
                    $enrolled = $playlist->students->firstWhere('id', $student->id);
                    return (bool) ($enrolled?->pivot?->has_paid ?? false);
                }
                return $hasPaidThisMonth;
            })
            ->pluck('id');

        $totalActiveMaterials = $eligibleMaterialIds->count();

        $watchedMaterialsCount = $totalActiveMaterials > 0
            ? (int) DB::table('video_views')
                ->where('student_id', $student->id)
                ->whereIn('material_id', $eligibleMaterialIds)
                ->distinct('material_id')
                ->count('material_id')
            : 0;

        $totalSessionsCount = (int) DB::table('user_sessions')
            ->where('subject_id', $subject->id)
            ->count();

        $totalVideoViewsCount = $totalActiveMaterials > 0
            ? (int) DB::table('video_views')
                ->where('student_id', $student->id)
                ->whereIn('material_id', $eligibleMaterialIds)
                ->count()
            : 0;

        $videoCoveragePct = $totalActiveMaterials > 0
            ? (int) min(100, round(($watchedMaterialsCount / $totalActiveMaterials) * 100))
            : null;

        $unitEvaluations = DB::table('quiz_responses')
            ->join('quiz_attempts', 'quiz_responses.quiz_attempt_id', '=', 'quiz_attempts.id')
            ->join('quiz_questions', 'quiz_responses.quiz_question_id', '=', 'quiz_questions.id')
            ->leftJoin('quiz_options', 'quiz_responses.quiz_option_id', '=', 'quiz_options.id')
            ->join('questions', 'quiz_questions.question_id', '=', 'questions.id')
            ->join('units', 'questions.unit_id', '=', 'units.id')
            ->where('units.subject_id', $subject->id)
            ->where('quiz_attempts.student_id', $student->id)
            ->where('quiz_attempts.is_completed', true)
            ->selectRaw('units.id as unit_id, units.name as unit_name, COUNT(*) as total_answered, SUM(CASE WHEN COALESCE(quiz_options.is_correct, 0) = 1 OR COALESCE(quiz_responses.score, 0) > 0 THEN 1 ELSE 0 END) as correct_count')
            ->groupBy('units.id', 'units.name')
            ->orderBy('units.name')
            ->get()
            ->map(function ($u) {
                $pct = $u->total_answered > 0 ? round(($u->correct_count / $u->total_answered) * 100, 1) : 0;
                return [
                    'unit_name' => $u->unit_name,
                    'total_answered' => (int) $u->total_answered,
                    'correct_count' => (int) $u->correct_count,
                    'pct' => $pct,
                ];
            });

        $certificates = StudentCertificate::where('student_id', $student->id)
            ->where('teacher_id', $subject->user_id)
            ->where(fn ($q) => $q->where('subject_id', $subject->id)->orWhereNull('subject_id'))
            ->with('template:id,title')
            ->latest('issued_at')
            ->get();

        $completedAttempts = $attemptsByQuiz->where('is_completed', true)->whereNotNull('score');
        $avgQuizScore = $completedAttempts->count() ? round($completedAttempts->avg('score'), 1) : null;

        $gradedSubs = $submissions->whereNotNull('score');
        $avgAssignmentScore = $gradedSubs->count() ? round($gradedSubs->avg('score'), 1) : null;

        $pdf = Pdf::loadView('students.subject-report-pdf', [
            'subject' => $subject,
            'student' => $student,
            'displayName' => $displayName,
            'displayParentsPhone' => $displayParentsPhone,
            'groupName' => $groupName,
            'hasPaidThisMonth' => $hasPaidThisMonth,
            'quizzes' => $quizzes,
            'attemptsByQuiz' => $attemptsByQuiz,
            'submissions' => $submissions,
            'allAssignments' => $allAssignments,
            'submissionsByAssignment' => $submissionsByAssignment,
            'unitEvaluations' => $unitEvaluations,
            'certificates' => $certificates,
            'avgQuizScore' => $avgQuizScore,
            'avgAssignmentScore' => $avgAssignmentScore,
            'perQuizAvg' => $subjectBenchmarks['per_quiz_avg'],
            'classAvgPct' => $subjectBenchmarks['class_avg_pct'],
            'highestPct' => $subjectBenchmarks['highest_pct'],
            'studentRankPercentile' => $studentRankPercentile,
            'studentRankPosition' => $studentRankPosition,
            'rankedCount' => $rankedCount,
            'totalActiveMaterials' => $totalActiveMaterials,
            'watchedMaterialsCount' => $watchedMaterialsCount,
            'totalVideoViewsCount' => $totalVideoViewsCount,
            'videoCoveragePct' => $videoCoveragePct,
            'totalSessionsCount' => $totalSessionsCount,
            'lang' => $lang,
        ])->setPaper('a4', 'portrait')->setOptions([
            'isRemoteEnabled' => false,
            'chroot' => base_path(),
            'fontDir' => storage_path('fonts'),
            'fontCache' => storage_path('fonts'),
            'defaultFont' => 'Tajawal',
        ]);

        return $pdf->download("parent-report-{$subject->id}-{$student->id}-{$lang}.pdf");
    }
}
