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
     * Display a listing of assignments for the student in this subject.
     */
    public function index(Subject $subject)
    {
        $student = Auth::guard('student')->user();
        if (!$student || !$student->isEnrolledInSubject($subject)) {
            abort(403, 'Unauthorized access to this subject.');
        }

        // Get student's group in this subject
        $studentPivot = $subject->students()->whereKey($student->id)->first();
        $groupId = $studentPivot ? $studentPivot->pivot->group_id : null;

        $assignments = $subject->assignments()
            ->where('is_active', true)
            ->where(function ($query) use ($groupId) {
                // Available to all groups or targeted to student's group
                $query->whereDoesntHave('groups')
                    ->orWhereHas('groups', function ($q) use ($groupId) {
                        if ($groupId) {
                            $q->where('groups.id', $groupId);
                        }
                    });
            })
            ->with(['submissions' => function ($q) use ($student) {
                $q->where('student_id', $student->id);
            }])
            ->orderBy('due_time', 'asc')
            ->get();

        $paidThisMonth = $student->hasPaidForSubjectMonth($subject);

        return view('student.assignments.index', compact('subject', 'assignments', 'student', 'paidThisMonth'));
    }

    /**
     * Show assignment details and submission status for the student.
     */
    public function show(Subject $subject, Assignment $assignment)
    {
        $student = Auth::guard('student')->user();
        if (!$student || !$student->isEnrolledInSubject($subject)) {
            abort(403, 'Unauthorized access to this subject.');
        }
        abort_unless((int) $assignment->subject_id === (int) $subject->id, 404);

        $submission = $assignment->submissions()->where('student_id', $student->id)->first();
        $paidThisMonth = $student->hasPaidForSubjectMonth($subject);

        return view('student.assignments.show', compact('subject', 'assignment', 'submission', 'student', 'paidThisMonth'));
    }

    /**
     * Handle student homework file submission.
     */
    public function submit(Request $request, Subject $subject, Assignment $assignment)
    {
        $student = Auth::guard('student')->user();
        if (!$student || !$student->isEnrolledInSubject($subject)) {
            abort(403, 'Unauthorized access to this subject.');
        }
        abort_unless((int) $assignment->subject_id === (int) $subject->id, 404);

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

        $request->validate([
            'submission_file' => "required|file|mimes:{$extsString}|max:{$maxBytes}",
        ], [
            'submission_file.required' => __('يرجى اختيار ملف الواجب لرفعه.'),
            'submission_file.mimes'    => __('نوع الملف غير مدعوم. الصيغ المسموحة: ') . $assignment->allowed_file_types,
            'submission_file.max'      => __('حجم الملف يتجاوز الحد الأقصى المسموح به (') . $assignment->max_file_size_mb . __(' ميجابايت).'),
        ]);

        $file = $request->file('submission_file');
        $origName = $file->getClientOriginalName();
        $extension = strtolower($file->getClientOriginalExtension());
        $sizeKb = (int) round($file->getSize() / 1024);

        $existing = $assignment->submissions()->where('student_id', $student->id)->first();
        $oldPath = $existing?->file_path;

        $path = $file->store("assignments/{$assignment->id}/submissions/{$student->id}", 'public');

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
                'is_file_deleted'    => false,
                'submitted_at'       => now(),
                'status'             => 'submitted',
                'score'              => null,
                'ai_feedback'        => null,
                'teacher_feedback'   => null,
                'graded_at'          => null,
                'is_manually_graded' => false,
            ]
        );

        if ($oldPath && $oldPath !== $path && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }

        // Batch grading is triggered by the teacher after collecting submissions (saves AI tokens & server load)
        return redirect()->route('student.assignments.show', [$subject, $assignment])
            ->with('success', __('تم تسليم الواجب بنجاح! سيتم مراجعته وتصحيحه من قِبل المعلم.'));
    }

    /**
     * Download teacher attachment (e.g. worksheet / question sheet).
     */
    public function downloadAttachment(Subject $subject, Assignment $assignment)
    {
        $student = Auth::guard('student')->user();
        if (!$student || !$student->isEnrolledInSubject($subject)) {
            abort(403);
        }
        abort_unless((int) $assignment->subject_id === (int) $subject->id, 404);

        if (!$assignment->attachment_path) {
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
}
