<?php

namespace App\Http\Controllers;

use App\Jobs\BatchGradeAssignmentSubmissionsJob;
use App\Jobs\GradeAssignmentSubmissionJob;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Subject;
use App\Services\AssignmentAiGradingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AssignmentController extends Controller
{
    private const ALLOWED_STUDENT_EXTENSIONS = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'webp'];

    /**
     * Normalize and strictly whitelist student upload file extensions (blocks php/exe/js/html).
     */
    private function sanitizeAllowedFileTypes(mixed $input): string
    {
        if (is_array($input)) {
            $raw = $input;
        } else {
            $raw = explode(',', (string) ($input ?? ''));
        }

        $safe = [];
        foreach ($raw as $ext) {
            $cleaned = ltrim(strtolower(trim((string) $ext)), '.');
            if ($cleaned !== '' && in_array($cleaned, self::ALLOWED_STUDENT_EXTENSIONS, true)) {
                $safe[] = $cleaned;
            }
        }

        $safe = array_values(array_unique($safe));

        return !empty($safe)
            ? implode(',', $safe)
            : 'pdf,doc,docx,jpg,jpeg,png';
    }

    /**
     * Sanitize filename for Content-Disposition headers (prevents header injection).
     */
    private function sanitizeDownloadFilename(?string $filename, string $fallback): string
    {
        $name = basename((string) ($filename ?? ''));
        $name = preg_replace('/[\r\n\t\x00-\x1F\x7F"\\\\]+/', '_', $name) ?? '';
        $name = trim($name, " ._");

        return $name !== '' ? mb_substr($name, 0, 180) : $fallback;
    }

    /**
     * Resolve the storage disk holding an assignment attachment (private local preferred, public legacy fallback).
     */
    private function resolveAttachmentDisk(string $path): ?string
    {
        if (Storage::disk('local')->exists($path)) {
            return 'local';
        }
        if (Storage::disk('public')->exists($path)) {
            return 'public';
        }

        return null;
    }

    private function ensureAssignmentsEnabled(Subject $subject): void
    {
        abort_unless(
            \App\Services\AssignmentsAccessService::canSubjectUse($subject),
            403,
            __('Assignments feature is not currently enabled for this account.')
        );
    }

    /**
     * Display a listing of assignments for the subject.
     */
    public function index(Subject $subject)
    {
        $this->authorize('view', $subject);
        $this->ensureAssignmentsEnabled($subject);

        $assignments = $subject->assignments()
            ->withCount(['submissions as total_submissions', 'submissions as graded_submissions' => function ($q) {
                $q->whereIn('status', ['graded', 'missed']);
            }])
            ->withAvg(['submissions as avg_score' => function ($q) {
                $q->where('status', 'graded');
            }], 'score')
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
        $this->ensureAssignmentsEnabled($subject);

        $groups = $subject->groups()->orderBy('name')->get();

        return view('assignments.create', compact('subject', 'groups'));
    }

    /**
     * Store a newly created assignment.
     */
    public function store(Request $request, Subject $subject)
    {
        $this->authorize('update', $subject);
        $this->ensureAssignmentsEnabled($subject);

        $validated = $request->validate([
            'title'              => 'required|string|max:255',
            'description'        => 'nullable|string|max:5000',
            'instructions'       => 'nullable|string|max:5000',
            'start_time'         => 'required|date',
            'due_time'           => 'required|date|after:start_time',
            'total_points'          => 'required|numeric|min:0.5|max:1000',
            'grading_mode'          => ['nullable', Rule::in(['structured', 'manual', 'ai'])],
            'structured_answer_key' => 'nullable|required_if:grading_mode,structured|string|max:5000',
            'answer_format_hint'    => 'nullable|string|max:500',
            'model_answer'          => 'nullable|string|max:10000',
            'allowed_file_types' => 'nullable',
            'max_file_size_mb'   => 'required|integer|min:1|max:20',
            'groups'             => 'nullable|array|max:50',
            'groups.*'           => [
                'integer',
                Rule::exists('groups', 'id')->where(fn ($q) => $q->where('subject_id', $subject->id)),
            ],
            'attachment'         => 'nullable|file|mimes:pdf,doc,docx,png,jpg,jpeg,webp|max:20480',
        ]);

        $allowedTypes = $this->sanitizeAllowedFileTypes($request->input('allowed_file_types'));
        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store("assignments/{$subject->id}/attachments", 'local');
        }

        try {
            $assignment = DB::transaction(function () use ($subject, $validated, $request, $allowedTypes, $attachmentPath) {
                $assignment = $subject->assignments()->create([
                    'user_id'                  => auth()->id(),
                    'title'                    => $validated['title'],
                    'description'              => $validated['description'] ?? null,
                    'instructions'             => $validated['instructions'] ?? null,
                    'start_time'               => $validated['start_time'],
                    'due_time'                 => $validated['due_time'],
                    'total_points'             => $validated['total_points'],
                    'grading_mode'             => $validated['grading_mode'] ?? 'structured',
                    'structured_answer_key'    => $validated['structured_answer_key'] ?? null,
                    'answer_format_hint'       => $validated['answer_format_hint'] ?? null,
                    'model_answer'             => $validated['model_answer'] ?? null,
                    'allowed_file_types'       => $allowedTypes,
                    'max_file_size_mb'         => $validated['max_file_size_mb'],
                    'requires_monthly_payment' => $request->boolean('requires_monthly_payment', true),
                    'attachment_path'          => $attachmentPath,
                    'is_active'                => true,
                ]);

                if (!empty($validated['groups'])) {
                    $assignment->groups()->sync($validated['groups']);
                }

                return $assignment;
            });
        } catch (\Throwable $e) {
            if ($attachmentPath && Storage::disk('local')->exists($attachmentPath)) {
                Storage::disk('local')->delete($attachmentPath);
            }
            throw $e;
        }

        return redirect()->route('assignments.show', [$subject, $assignment])
            ->with('success', __('تم إنشاء الواجب المدرسي بنجاح.'));
    }

    /**
     * Display the specified assignment and its student submissions (paginated to avoid unbounded RAM).
     */
    public function show(Subject $subject, Assignment $assignment)
    {
        $this->authorize('view', $subject);
        abort_unless((int) $assignment->subject_id === (int) $subject->id, 404);

        $assignment->load(['groups:id,name', 'teacher:id,name']);

        // Paginated eligible students with per-teacher pivot name override (eliminates N+1 and RAM bloat)
        $targetGroupIds = $assignment->groups->pluck('id')->all();
        $eligibleStudents = $subject->students()
            ->when(!empty($targetGroupIds), fn ($q) => $q->whereIn('student_subjects.group_id', $targetGroupIds))
            ->orderBy('students.full_name')
            ->paginate(30)
            ->withQueryString();

        $pageStudentIds = $eligibleStudents->getCollection()->pluck('id')->all();
        $submissions = !empty($pageStudentIds)
            ? $assignment->submissions()
                ->whereIn('student_id', $pageStudentIds)
                ->with('student:id,full_name,phone')
                ->latest('submitted_at')
                ->get()
                ->keyBy('student_id')
            : collect();

        $cleanableFilesCount = $assignment->submissions()
            ->where('is_file_deleted', false)
            ->whereNotNull('file_path')
            ->whereIn('status', ['graded', 'missed'])
            ->count();

        $pendingAiCount = $assignment->submissions()
            ->where('status', 'submitted')
            ->where('is_manually_graded', false)
            ->where('is_file_deleted', false)
            ->whereNotNull('file_path')
            ->count();

        $batchStatus = Cache::get(BatchGradeAssignmentSubmissionsJob::statusKey($assignment->id));

        return view('assignments.show', compact('subject', 'assignment', 'eligibleStudents', 'submissions', 'cleanableFilesCount', 'pendingAiCount', 'batchStatus'));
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
            'description'        => 'nullable|string|max:5000',
            'instructions'       => 'nullable|string|max:5000',
            'start_time'         => 'required|date',
            'due_time'           => 'required|date|after:start_time',
            'total_points'          => 'required|numeric|min:0.5|max:1000',
            'grading_mode'          => ['nullable', Rule::in(['structured', 'manual', 'ai'])],
            'structured_answer_key' => 'nullable|required_if:grading_mode,structured|string|max:5000',
            'answer_format_hint'    => 'nullable|string|max:500',
            'model_answer'          => 'nullable|string|max:10000',
            'allowed_file_types' => 'nullable',
            'max_file_size_mb'   => 'required|integer|min:1|max:20',
            'groups'             => 'nullable|array|max:50',
            'groups.*'           => [
                'integer',
                Rule::exists('groups', 'id')->where(fn ($q) => $q->where('subject_id', $subject->id)),
            ],
            'is_active'          => 'nullable|boolean',
            'attachment'         => 'nullable|file|mimes:pdf,doc,docx,png,jpg,jpeg,webp|max:20480',
        ]);

        $allowedTypes = $this->sanitizeAllowedFileTypes($request->input('allowed_file_types'));
        $attachmentPath = $assignment->attachment_path;
        $oldAttachmentPath = null;
        if ($request->hasFile('attachment')) {
            $oldAttachmentPath = $attachmentPath;
            $attachmentPath = $request->file('attachment')->store("assignments/{$subject->id}/attachments", 'local');
        }

        try {
            DB::transaction(function () use ($assignment, $validated, $request, $allowedTypes, $attachmentPath) {
                $assignment->update([
                    'title'                    => $validated['title'],
                    'description'              => $validated['description'] ?? null,
                    'instructions'             => $validated['instructions'] ?? null,
                    'start_time'               => $validated['start_time'],
                    'due_time'                 => $validated['due_time'],
                    'total_points'             => $validated['total_points'],
                    'grading_mode'             => $validated['grading_mode'] ?? 'structured',
                    'structured_answer_key'    => $validated['structured_answer_key'] ?? null,
                    'answer_format_hint'       => $validated['answer_format_hint'] ?? null,
                    'model_answer'             => $validated['model_answer'] ?? null,
                    'allowed_file_types'       => $allowedTypes,
                    'max_file_size_mb'         => $validated['max_file_size_mb'],
                    'requires_monthly_payment' => $request->boolean('requires_monthly_payment', true),
                    'attachment_path'          => $attachmentPath,
                    'is_active'                => $request->boolean('is_active', true),
                ]);

                $assignment->groups()->sync($validated['groups'] ?? []);
            });
        } catch (\Throwable $e) {
            if ($request->hasFile('attachment') && $attachmentPath && Storage::disk('local')->exists($attachmentPath)) {
                Storage::disk('local')->delete($attachmentPath);
            }
            throw $e;
        }

        if ($oldAttachmentPath) {
            $oldDisk = $this->resolveAttachmentDisk($oldAttachmentPath);
            if ($oldDisk) {
                Storage::disk($oldDisk)->delete($oldAttachmentPath);
            }
        }

        return redirect()->route('assignments.show', [$subject, $assignment])
            ->with('success', __('تم تحديث بيانات الواجب بنجاح.'));
    }

    /**
     * Remove the specified assignment and batch-delete all associated files (no orphan storage bloat).
     */
    public function destroy(Subject $subject, Assignment $assignment)
    {
        $this->authorize('update', $subject);
        abort_unless((int) $assignment->subject_id === (int) $subject->id, 404);

        $submissionPaths = $assignment->submissions()
            ->whereNotNull('file_path')
            ->pluck('file_path')
            ->all();
        $attachmentPath = $assignment->attachment_path;

        $assignment->delete();

        $submissionPaths = array_values(array_unique(array_filter($submissionPaths)));
        if (!empty($submissionPaths)) {
            Storage::disk('public')->delete($submissionPaths);
        }

        if ($attachmentPath) {
            $attachmentDisk = $this->resolveAttachmentDisk($attachmentPath);
            if ($attachmentDisk) {
                Storage::disk($attachmentDisk)->delete($attachmentPath);
            }
        }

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
            'teacher_feedback' => 'nullable|string|max:2000',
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
     * Dispatch batch AI grading job (chunks ungraded text submissions by BATCH_SIZE to save AI tokens & load).
     */
    public function batchGrade(Subject $subject, Assignment $assignment)
    {
        $this->authorize('update', $subject);
        abort_unless((int) $assignment->subject_id === (int) $subject->id, 404);

        $pendingCount = $assignment->submissions()
            ->where('status', 'submitted')
            ->where('is_manually_graded', false)
            ->where('is_file_deleted', false)
            ->whereNotNull('file_path')
            ->count();

        if ($pendingCount === 0) {
            return back()->with('error', __('لا توجد تسليمات جديدة بانتظار التصحيح الذكي حالياً.'));
        }

        $cooldownKey = "assignment_batch_cooldown:{$assignment->id}";
        if (!Cache::add($cooldownKey, true, 120)) {
            return back()->with('error', __('التصحيح الجماعي قيد التشغيل بالفعل أو تم إرساله منذ أقل من دقيقتين. يرجى الانتظار قليلاً ثم التحديث.'));
        }

        $batchSize = max(1, min((int) config('services.ai.batch_size', AssignmentAiGradingService::BATCH_SIZE), 20));
        $batchCount = (int) ceil($pendingCount / $batchSize);

        Cache::put(BatchGradeAssignmentSubmissionsJob::statusKey($assignment->id), [
            'state' => 'queued',
            'total' => $pendingCount,
            'processed' => 0,
            'graded' => 0,
            'manual_review' => 0,
            'failed' => 0,
            'updated_at' => now()->toIso8601String(),
        ], 3600);

        BatchGradeAssignmentSubmissionsJob::dispatch($assignment->id);

        return back()->with('success', __('تم إرسال :count تسليم إلى طابور التصحيح الذكي في :batches دفعة (حتى :size طلاب لكل طلب). سيتم تحديث الدرجات تلقائياً خلال لحظات.', [
            'count' => $pendingCount,
            'batches' => $batchCount,
            'size' => $batchSize,
        ]));
    }

    /**
     * Re-trigger AI grading for a submission (with per-submission cooldown to protect AI quota).
     */
    public function regradeAi(Request $request, Subject $subject, Assignment $assignment, AssignmentSubmission $submission)
    {
        $this->authorize('update', $subject);
        abort_unless((int) $assignment->subject_id === (int) $subject->id, 404);
        abort_unless((int) $submission->assignment_id === (int) $assignment->id, 404);

        if (!$submission->hasFile()) {
            return back()->with('error', __('لا يوجد ملف متاح لإعادة التصحيح بالذكاء الاصطناعي.'));
        }

        $force = $request->boolean('force');
        if ($submission->is_manually_graded && !$force) {
            return back()->with('error', __('تم تصحيح هذا التسليم يدوياً من قبل، لذلك لم يتم استبدال درجتك تلقائياً.'));
        }

        $cooldownKey = "assignment_regrade_cooldown:{$submission->id}";
        if (!Cache::add($cooldownKey, true, 60)) {
            return back()->with('error', __('يرجى الانتظار دقيقة قبل إعادة إرسال نفس التسليم للتصحيح الذكي.'));
        }

        GradeAssignmentSubmissionJob::dispatch($submission, $force);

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
     * Authorized download for teacher's assignment attachment (private local preferred, legacy public fallback).
     */
    public function downloadAttachment(Subject $subject, Assignment $assignment)
    {
        $this->authorize('view', $subject);
        abort_unless((int) $assignment->subject_id === (int) $subject->id, 404);

        if (!$assignment->attachment_path) {
            abort(404, __('الملف المرفق غير متوفر.'));
        }

        $disk = $this->resolveAttachmentDisk($assignment->attachment_path);
        if (!$disk) {
            abort(404, __('الملف المرفق غير متوفر.'));
        }

        $filename = $this->sanitizeDownloadFilename(
            basename($assignment->attachment_path),
            'assignment_' . $assignment->id
        );

        return Storage::disk($disk)->download($assignment->attachment_path, $filename, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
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

        $filename = $this->sanitizeDownloadFilename(
            $submission->original_filename,
            'submission_' . $submission->id . ($submission->file_type ? '.' . $submission->file_type : '')
        );

        return Storage::disk('public')->download($submission->file_path, $filename, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Preview student submission file inline in the browser (strict safe MIME whitelist).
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
        $safeInlineMimeMap = [
            'pdf'  => 'application/pdf',
            'png'  => 'image/png',
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'gif'  => 'image/gif',
            'txt'  => 'text/plain; charset=utf-8',
        ];

        $filename = $this->sanitizeDownloadFilename(
            $submission->original_filename,
            'submission_' . $submission->id . ($ext !== '' ? '.' . $ext : '')
        );

        // Never render unknown/active types (html, svg, js, etc.) inline.
        if (!isset($safeInlineMimeMap[$ext])) {
            return Storage::disk('public')->download($submission->file_path, $filename, [
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        $headers = [
            'Content-Type'           => $safeInlineMimeMap[$ext],
            'Content-Disposition'    => 'inline; filename="' . $filename . '"',
            'X-Content-Type-Options' => 'nosniff',
        ];

        if ($ext === 'txt') {
            $headers['Content-Security-Policy'] = 'sandbox';
        }

        return response()->file($filePath, $headers);
    }
}
