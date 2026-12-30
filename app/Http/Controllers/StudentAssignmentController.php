<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class StudentAssignmentController extends Controller
{
    /**
     * Display a paginated listing of assignments eligible for the student in this subject.
     */
    public function index(Subject $subject)
    {
        $student = Auth::guard('student')->user();
        if (!$student || !$student->isEnrolledInSubject($subject)) {
            abort(403, 'Unauthorized access to this subject.');
        }

        abort_unless(
            \App\Services\AssignmentsAccessService::canSubjectUse($subject),
            403,
            __('Assignments feature is not currently enabled for this subject.')
        );

        // Reuse already-loaded subjects pivot to avoid a duplicate query
        $student->loadMissing('subjects:id');
        $groupId = $student->subjects->firstWhere('id', $subject->id)?->pivot?->group_id;

        $assignments = $subject->assignments()
            ->where('is_active', true)
            ->where(function ($query) use ($groupId) {
                // Available to all groups OR strictly targeted to this student's group (never leak when group_id is null!)
                $query->whereDoesntHave('groups')
                    ->orWhereHas('groups', function ($q) use ($groupId) {
                        if ($groupId) {
                            $q->where('groups.id', $groupId);
                        } else {
                            $q->whereRaw('0=1');
                        }
                    });
            })
            ->with(['submissions' => function ($q) use ($student) {
                $q->where('student_id', $student->id)
                    ->select(['id', 'assignment_id', 'student_id', 'status', 'score', 'submitted_at']);
            }])
            ->select(['id', 'subject_id', 'title', 'description', 'start_time', 'due_time', 'total_points', 'requires_monthly_payment', 'is_active'])
            ->orderBy('due_time', 'asc')
            ->paginate(15)
            ->withQueryString();

        $paidThisMonth = $student->hasPaidForSubjectMonth($subject);

        return view('student.assignments.index', compact('subject', 'assignments', 'student', 'paidThisMonth'));
    }

    /**
     * Show assignment details and submission status for the student.
     */
    public function show(Subject $subject, Assignment $assignment)
    {
        $student = $this->authorizeAssignmentAccess($subject, $assignment);

        $submission = $assignment->submissions()->where('student_id', $student->id)->first();
        $paidThisMonth = $student->hasPaidForSubjectMonth($subject);

        return view('student.assignments.show', compact('subject', 'assignment', 'submission', 'student', 'paidThisMonth'));
    }

    /**
     * Handle student homework file submission.
     */
    public function submit(Request $request, Subject $subject, Assignment $assignment)
    {
        $student = $this->authorizeAssignmentAccess($subject, $assignment);

        // Check if assignment is open
        if (!$assignment->isOpen()) {
            return back()->with('error', __('عذراً، موعد تسليم الواجب انتهى أو غير متاح حالياً للتسليم.'));
        }

        // Check if assignment requires monthly payment and student hasn't paid
        if ($assignment->requires_monthly_payment && !$student->hasPaidForSubjectMonth($subject)) {
            return back()->with('error', __('عذراً، يجب سداد اشتراك الشهر الحالي لمادة (:subject) لتتمكن من تسليم الواجب.', ['subject' => $subject->name]));
        }

        $allowedExts = $assignment->allowedExtensions();
        $extsString = implode(',', $allowedExts);
        $maxBytes = $assignment->max_file_size_mb * 1024; // KB for Laravel validation
        $isStructured = ($assignment->grading_mode ?? 'manual') === 'structured'
            && trim((string) ($assignment->structured_answer_key ?? '')) !== '';

        $rules = $isStructured
            ? [
                'student_answers' => 'required|string|max:5000',
                'submission_file' => "nullable|file|mimes:{$extsString}|max:{$maxBytes}",
            ]
            : [
                'student_answers' => 'nullable|string|max:5000',
                'submission_file' => "required|file|mimes:{$extsString}|max:{$maxBytes}",
            ];

        $request->validate($rules, [
            'student_answers.required' => __('يرجى كتابة إجاباتك قبل التسليم.'),
            'submission_file.required' => __('يرجى اختيار ملف الواجب لرفعه.'),
            'submission_file.mimes'    => __('نوع الملف غير مدعوم. الصيغ المسموحة: ') . $assignment->allowed_file_types,
            'submission_file.max'      => __('حجم الملف يتجاوز الحد الأقصى المسموح به (') . $assignment->max_file_size_mb . __(' ميجابايت).'),
        ]);

        $existing = $assignment->submissions()->where('student_id', $student->id)->first();
        $oldPath = $existing?->file_path;

        $path = $oldPath;
        $origName = $existing?->original_filename;
        $extension = $existing?->file_type;
        $sizeKb = $existing?->file_size_kb;
        $isFileDeleted = $existing?->is_file_deleted ?? false;

        if ($request->hasFile('submission_file')) {
            $file = $request->file('submission_file');
            $origName = $file->getClientOriginalName();
            $extension = strtolower($file->getClientOriginalExtension());
            $sizeKb = (int) round($file->getSize() / 1024);
            $path = $file->store("assignments/{$assignment->id}/submissions/{$student->id}", 'public');
            $isFileDeleted = false;
        }

        $now = now();
        $studentAnswers = $request->input('student_answers');
        $status = 'submitted';
        $score = null;
        $structuredResult = null;
        $gradedAt = null;

        if ($isStructured) {
            $gradeResult = \App\Services\StructuredAnswerGrader::grade(
                $assignment->structured_answer_key,
                $studentAnswers,
                (float) $assignment->total_points
            );
            $structuredResult = $gradeResult;
            $score = $gradeResult['score'];
            $status = 'graded';
            $gradedAt = $now;
        }

        AssignmentSubmission::updateOrCreate(
            [
                'assignment_id' => $assignment->id,
                'student_id'    => $student->id,
            ],
            [
                'file_path'          => $path,
                'original_filename'  => $origName,
                'file_type'          => $extension,
                'file_size_kb'       => $sizeKb,
                'student_answers'    => $studentAnswers,
                'structured_result'  => $structuredResult,
                'is_file_deleted'    => $isFileDeleted,
                'submitted_at'       => $now,
                'status'             => $status,
                'score'              => $score,
                'ai_feedback'        => null,
                'teacher_feedback'   => null,
                'graded_at'          => $gradedAt,
                'is_manually_graded' => false,
            ]
        );

        if ($oldPath && $oldPath !== $path && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }

        $message = $isStructured
            ? __('تم تسليم الواجب وتصحيحه تلقائياً بنجاح! درجتك: :score / :total', [
                'score' => $score,
                'total' => (float) $assignment->total_points,
            ])
            : __('تم تسليم الواجب بنجاح! سيتم مراجعته وتصحيحه من قِبل المعلم.');

        return redirect()->route('student.assignments.show', [$subject, $assignment])
            ->with('success', $message);
    }

    /**
     * Download teacher attachment (e.g. worksheet / question sheet).
     */
    public function downloadAttachment(Subject $subject, Assignment $assignment)
    {
        $this->authorizeAssignmentAccess($subject, $assignment);

        if (!$assignment->attachment_path || str_contains($assignment->attachment_path, '..')) {
            abort(404, __('الملف المرفق غير متوفر.'));
        }

        $disk = Storage::disk('local')->exists($assignment->attachment_path)
            ? 'local'
            : (Storage::disk('public')->exists($assignment->attachment_path) ? 'public' : null);

        if (!$disk) {
            abort(404, __('الملف المرفق غير متوفر.'));
        }

        return Storage::disk($disk)->download($assignment->attachment_path, null, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Authorized download/preview for the authenticated student's OWN submitted file.
     * Closes direct storage URL exposure and works on shared hosting without a symlink.
     */
    public function downloadMySubmission(Subject $subject, Assignment $assignment)
    {
        $student = $this->authorizeAssignmentAccess($subject, $assignment);

        $submission = $assignment->submissions()
            ->where('student_id', $student->id)
            ->first();

        abort_unless(
            $submission && $submission->hasFile() && !str_contains($submission->file_path, '..'),
            404,
            __('الملف غير متوفر.')
        );

        $disk = Storage::disk('local')->exists($submission->file_path)
            ? 'local'
            : (Storage::disk('public')->exists($submission->file_path) ? 'public' : null);

        abort_unless($disk, 404, __('الملف غير متوفر.'));

        $ext = strtolower((string) pathinfo($submission->file_path, PATHINFO_EXTENSION));
        $inline = in_array($ext, ['pdf', 'png', 'jpg', 'jpeg', 'webp'], true);

        $headers = [
            'X-Content-Type-Options' => 'nosniff',
        ];

        if ($inline) {
            return Storage::disk($disk)->response($submission->file_path, null, $headers);
        }

        return Storage::disk($disk)->download($submission->file_path, null, $headers);
    }

    /**
     * Enforce enrollment, subject ownership, active flag, and strict group isolation.
     */
    private function authorizeAssignmentAccess(Subject $subject, Assignment $assignment): \App\Models\Student
    {
        $student = Auth::guard('student')->user();
        if (!$student || !$student->isEnrolledInSubject($subject)) {
            abort(403, 'Unauthorized access to this subject.');
        }

        abort_unless(
            \App\Services\AssignmentsAccessService::canSubjectUse($subject),
            403,
            __('Assignments feature is not currently enabled for this subject.')
        );

        abort_unless((int) $assignment->subject_id === (int) $subject->id && $assignment->is_active, 404);

        $assignment->loadMissing('groups:id');
        if ($assignment->groups->isNotEmpty()) {
            $student->loadMissing('subjects:id');
            $groupId = $student->subjects->firstWhere('id', $subject->id)?->pivot?->group_id;
            if (!$groupId || !$assignment->groups->contains('id', (int) $groupId)) {
                abort(403, 'Unauthorized access to this assignment.');
            }
        }

        return $student;
    }
}
