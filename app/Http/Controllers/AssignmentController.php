<?php

namespace App\Http\Controllers;

use App\Jobs\GradeAssignmentSubmissionJob;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AssignmentController extends Controller
{
    /**
     * Display a listing of assignments for the subject.
     */
    public function index(Subject $subject)
    {
        $this->authorize('view', $subject);

        $assignments = $subject->assignments()
            ->withCount(['submissions as total_submissions', 'submissions as graded_submissions' => function ($q) {
                $q->whereIn('status', ['graded', 'missed']);
            }])
            ->withAvg('submissions as avg_score', 'score')
            ->latest('due_time')
            ->paginate(15);

        return view('assignments.index', compact('subject', 'assignments'));
    }

    /**
     * Show the form for creating a new assignment.
     */
    public function create(Subject $subject)
    {
        $this->authorize('update', $subject);

        $groups = $subject->groups()->orderBy('name')->get();

        return view('assignments.create', compact('subject', 'groups'));
    }

    /**
     * Store a newly created assignment.
     */
    public function store(Request $request, Subject $subject)
    {
        $this->authorize('update', $subject);

        $validated = $request->validate([
            'title'              => 'required|string|max:255',
            'description'        => 'nullable|string',
            'instructions'       => 'nullable|string',
            'start_time'         => 'required|date',
            'due_time'           => 'required|date|after:start_time',
            'total_points'       => 'required|numeric|min:0.5|max:1000',
            'model_answer'       => 'nullable|string',
            'allowed_file_types' => 'nullable|string',
            'max_file_size_mb'   => 'required|integer|min:1|max:50',
            'groups'             => 'nullable|array',
            'groups.*'           => [
                'integer',
                Rule::exists('groups', 'id')->where(fn ($q) => $q->where('subject_id', $subject->id)),
            ],
            'attachment'         => 'nullable|file|mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,txt,csv,jpg,jpeg,png,webp,zip,rar|max:20480', // Max 20MB teacher attachment
        ]);

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store("assignments/{$subject->id}/attachments", 'public');
        }

        $assignment = $subject->assignments()->create([
            'user_id'                  => auth()->id(),
            'title'                    => $validated['title'],
            'description'              => $validated['description'] ?? null,
            'instructions'             => $validated['instructions'] ?? null,
            'start_time'               => $validated['start_time'],
            'due_time'                 => $validated['due_time'],
            'total_points'             => $validated['total_points'],
            'model_answer'             => $validated['model_answer'] ?? null,
            'allowed_file_types'       => $validated['allowed_file_types'] ?? 'pdf,doc,docx,jpg,jpeg,png',
            'max_file_size_mb'         => $validated['max_file_size_mb'],
            'requires_monthly_payment' => $request->boolean('requires_monthly_payment', true),
            'attachment_path'          => $attachmentPath,
            'is_active'                => true,
        ]);

        if (!empty($validated['groups'])) {
            $assignment->groups()->sync($validated['groups']);
        }

        return redirect()->route('assignments.show', [$subject, $assignment])
            ->with('success', __('تم إنشاء الواجب المدرسي بنجاح.'));
    }

    /**
     * Display the specified assignment and its student submissions.
     */
    public function show(Subject $subject, Assignment $assignment)
    {
        $this->authorize('view', $subject);
        abort_unless((int) $assignment->subject_id === (int) $subject->id, 404);

        $assignment->load(['groups', 'teacher']);

        // Determine eligible students (from targeted groups or whole subject)
        if ($assignment->groups->isNotEmpty()) {
            $eligibleStudents = $assignment->groups->flatMap->students->unique('id');
        } else {
            $eligibleStudents = $subject->students;
        }

        $submissions = $assignment->submissions()
            ->with('student')
            ->latest('submitted_at')
            ->get()
            ->keyBy('student_id');

        return view('assignments.show', compact('subject', 'assignment', 'eligibleStudents', 'submissions'));
    }

    /**
     * Show the form for editing the assignment.
     */
    public function edit(Subject $subject, Assignment $assignment)
    {
        $this->authorize('update', $subject);
        abort_unless((int) $assignment->subject_id === (int) $subject->id, 404);

        $groups = $subject->groups()->orderBy('name')->get();
        $selectedGroups = $assignment->groups()->pluck('groups.id')->toArray();

        return view('assignments.edit', compact('subject', 'assignment', 'groups', 'selectedGroups'));
    }

    /**
     * Update the specified assignment.
     */
    public function update(Request $request, Subject $subject, Assignment $assignment)
    {
        $this->authorize('update', $subject);
        abort_unless((int) $assignment->subject_id === (int) $subject->id, 404);

        $validated = $request->validate([
            'title'              => 'required|string|max:255',
            'description'        => 'nullable|string',
            'instructions'       => 'nullable|string',
            'start_time'         => 'required|date',
            'due_time'           => 'required|date|after:start_time',
            'total_points'       => 'required|numeric|min:0.5|max:1000',
            'model_answer'       => 'nullable|string',
            'allowed_file_types' => 'nullable|string',
            'max_file_size_mb'   => 'required|integer|min:1|max:50',
            'groups'             => 'nullable|array',
            'groups.*'           => [
                'integer',
                Rule::exists('groups', 'id')->where(fn ($q) => $q->where('subject_id', $subject->id)),
            ],
            'is_active'          => 'nullable|boolean',
            'attachment'         => 'nullable|file|mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,txt,csv,jpg,jpeg,png,webp,zip,rar|max:20480',
        ]);

        $attachmentPath = $assignment->attachment_path;
        if ($request->hasFile('attachment')) {
            if ($attachmentPath && Storage::disk('public')->exists($attachmentPath)) {
                Storage::disk('public')->delete($attachmentPath);
            }
            $attachmentPath = $request->file('attachment')->store("assignments/{$subject->id}/attachments", 'public');
        }

        $assignment->update([
            'title'                    => $validated['title'],
            'description'              => $validated['description'] ?? null,
            'instructions'             => $validated['instructions'] ?? null,
            'start_time'               => $validated['start_time'],
            'due_time'                 => $validated['due_time'],
            'total_points'             => $validated['total_points'],
            'model_answer'             => $validated['model_answer'] ?? null,
            'allowed_file_types'       => $validated['allowed_file_types'] ?? 'pdf,doc,docx,jpg,jpeg,png',
            'max_file_size_mb'         => $validated['max_file_size_mb'],
            'requires_monthly_payment' => $request->boolean('requires_monthly_payment', true),
            'attachment_path'          => $attachmentPath,
            'is_active'                => $request->boolean('is_active', true),
        ]);

        $assignment->groups()->sync($validated['groups'] ?? []);

        return redirect()->route('assignments.show', [$subject, $assignment])
            ->with('success', __('تم تحديث بيانات الواجب بنجاح.'));
    }

    /**
     * Remove the specified assignment.
     */
    public function destroy(Subject $subject, Assignment $assignment)
    {
        $this->authorize('update', $subject);
        abort_unless((int) $assignment->subject_id === (int) $subject->id, 404);

        $assignment->delete();

        return redirect()->route('subjects.show', $subject)
            ->with('success', __('تم حذف الواجب بنجاح.'));
    }

    /**
     * Teacher manual grade and feedback override.
     */
    public function overrideGrade(Request $request, Subject $subject, Assignment $assignment, AssignmentSubmission $submission)
    {
        $this->authorize('update', $subject);
        abort_unless((int) $assignment->subject_id === (int) $subject->id, 404);
        abort_unless((int) $submission->assignment_id === (int) $assignment->id, 404);

        $validated = $request->validate([
            'score'            => 'required|numeric|min:0|max:' . $assignment->total_points,
            'teacher_feedback' => 'nullable|string',
        ]);

        $submission->update([
            'score'              => $validated['score'],
            'teacher_feedback'   => $validated['teacher_feedback'] ?? null,
            'is_manually_graded' => true,
            'status'             => 'graded',
            'graded_at'          => now(),
        ]);

        return back()->with('success', __('تم تعديل درجة الطالب والملاحظات بنجاح.'));
    }

    /**
     * Re-trigger AI grading for a submission.
     */
    public function regradeAi(Subject $subject, Assignment $assignment, AssignmentSubmission $submission)
    {
        $this->authorize('update', $subject);
        abort_unless((int) $assignment->subject_id === (int) $subject->id, 404);
        abort_unless((int) $submission->assignment_id === (int) $assignment->id, 404);

        if (!$submission->hasFile()) {
            return back()->with('error', __('لا يوجد ملف متاح لإعادة التصحيح بالذكاء الاصطناعي.'));
        }

        GradeAssignmentSubmissionJob::dispatch($submission);

        return back()->with('success', __('تم إرسال الواجب لإعادة التصحيح التلقائي بالذكاء الاصطناعي في الخلفية.'));
    }

    /**
     * Delete student's uploaded file to save disk space without losing grade or student data.
     */
    public function deleteFile(Subject $subject, Assignment $assignment, AssignmentSubmission $submission)
    {
        $this->authorize('update', $subject);
        abort_unless((int) $assignment->subject_id === (int) $subject->id, 404);
        abort_unless((int) $submission->assignment_id === (int) $assignment->id, 404);

        $submission->deletePhysicalFile();

        return back()->with('success', __('تم حذف الملف الفعلي لتوفير مساحة السيرفر مع الاحتفاظ بدرجة الطالب وملاحظاته كاملة.'));
    }

    /**
     * Download student submission file.
     */
    public function downloadFile(Subject $subject, Assignment $assignment, AssignmentSubmission $submission)
    {
        $this->authorize('view', $subject);
        abort_unless((int) $assignment->subject_id === (int) $subject->id, 404);
        abort_unless((int) $submission->assignment_id === (int) $assignment->id, 404);

        if (!$submission->hasFile()) {
            abort(404, __('الملف غير موجود أو تم حذفه مسبقاً لتوفير المساحة.'));
        }

        return Storage::disk('public')->download(
            $submission->file_path,
            $submission->original_filename ?? ('submission_' . $submission->id . '.' . $submission->file_type)
        );
    }

    /**
     * Preview student submission file inline in the browser.
     */
    public function previewFile(Subject $subject, Assignment $assignment, AssignmentSubmission $submission)
    {
        $this->authorize('view', $subject);
        abort_unless((int) $assignment->subject_id === (int) $subject->id, 404);
        abort_unless((int) $submission->assignment_id === (int) $assignment->id, 404);

        if (!$submission->hasFile()) {
            abort(404, __('الملف غير موجود أو تم حذفه مسبقاً لتوفير المساحة.'));
        }

        $filePath = Storage::disk('public')->path($submission->file_path);
        
        $ext = strtolower($submission->file_type ?: pathinfo($filePath, PATHINFO_EXTENSION));
        $mimeMap = [
            'pdf'  => 'application/pdf',
            'png'  => 'image/png',
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'gif'  => 'image/gif',
            'txt'  => 'text/plain; charset=utf-8',
        ];
        $mime = $mimeMap[$ext] ?? (Storage::disk('public')->mimeType($submission->file_path) ?: 'application/octet-stream');

        return response()->file($filePath, [
            'Content-Type'        => $mime,
            'Content-Disposition' => 'inline; filename="' . ($submission->original_filename ?: 'submission_' . $submission->id) . '"',
        ]);
    }
}
