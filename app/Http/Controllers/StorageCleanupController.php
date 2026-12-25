<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Material;
use App\Models\StudentCertificate;
use App\Models\Subject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StorageCleanupController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'role:teacher']);
    }

    /**
     * Teacher storage overview & safe cleanup center (zero N+1, aggregate SQL only).
     */
    public function index(Request $request): View
    {
        $teacher = Auth::user();
        $subjects = Subject::where('user_id', $teacher->id)
            ->orderBy('name')
            ->get(['id', 'name']);

        $subjectIds = $subjects->pluck('id');

        // 1. Materials storage per subject (1 query)
        $materialsBySubject = $subjectIds->isNotEmpty()
            ? Material::whereIn('subject_id', $subjectIds)
                ->whereNotIn('file_type', ['youtube_video', 'bunny_video'])
                ->whereNotNull('file_size_bytes')
                ->selectRaw('subject_id, COUNT(*) as files_count, COALESCE(SUM(file_size_bytes), 0) as total_bytes')
                ->groupBy('subject_id')
                ->get()
                ->keyBy('subject_id')
            : collect();

        // 2. Active (not deleted) graded/missed assignment submission files per subject (1 query)
        $submissionsBySubject = $subjectIds->isNotEmpty()
            ? DB::table('assignment_submissions')
                ->join('assignments', 'assignments.id', '=', 'assignment_submissions.assignment_id')
                ->whereIn('assignments.subject_id', $subjectIds)
                ->where('assignment_submissions.is_file_deleted', false)
                ->whereNotNull('assignment_submissions.file_path')
                ->whereIn('assignment_submissions.status', ['graded', 'missed'])
                ->selectRaw('assignments.subject_id, COUNT(*) as files_count, COALESCE(SUM(assignment_submissions.file_size_kb), 0) as total_kb')
                ->groupBy('assignments.subject_id')
                ->get()
                ->keyBy('subject_id')
            : collect();

        // 3. Pending (ungraded) submission files count (shown so teacher knows they are protected) (1 query)
        $protectedSubmissionsCount = $subjectIds->isNotEmpty()
            ? DB::table('assignment_submissions')
                ->join('assignments', 'assignments.id', '=', 'assignment_submissions.assignment_id')
                ->whereIn('assignments.subject_id', $subjectIds)
                ->where('assignment_submissions.is_file_deleted', false)
                ->whereNotNull('assignment_submissions.file_path')
                ->whereNotIn('assignment_submissions.status', ['graded', 'missed'])
                ->count()
            : 0;

        // 4. Cached certificate PDFs count (1 query)
        $cachedCertificatesCount = StudentCertificate::where('teacher_id', $teacher->id)
            ->whereNotNull('pdf_path')
            ->count();

        // 5. Protected Video (Bunny Stream) monthly usage (1 query, safe even before migration)
        $teacher->loadMissing('plan');
        $hasProtectedVideo = (bool) ($teacher->plan?->has_protected_video ?? false);
        $videoStorageLimitGb = (float) ($teacher->plan?->video_storage_gb ?? 0);
        $videoBandwidthLimitGb = (float) ($teacher->plan?->video_bandwidth_gb ?? 0);
        $videoStorageUsedBytes = 0;
        $videoBandwidthUsedBytes = 0;
        $videoPlaybackSessions = 0;

        if ($hasProtectedVideo) {
            try {
                $videoStorageUsedBytes = (int) Material::whereIn('subject_id', $subjectIds)
                    ->where('file_type', 'bunny_video')
                    ->sum('file_size_bytes');
                $usage = \App\Models\TeacherVideoUsage::forTeacherCurrentMonth($teacher->id);
                $videoBandwidthUsedBytes = (int) $usage->estimated_bandwidth_bytes;
                $videoPlaybackSessions = (int) $usage->playback_sessions_count;
                $videoBandwidthLimitGb += (float) ($usage->bonus_bandwidth_gb ?? 0);
            } catch (\Throwable) {
                // Safe fallback before migration runs
            }
        }

        $totalMaterialsBytes = (int) $materialsBySubject->sum('total_bytes');
        $totalSubmissionKb = (int) $submissionsBySubject->sum('total_kb');
        $totalSubmissionFiles = (int) $submissionsBySubject->sum('files_count');
        $storageLimitBytes = (int) $teacher->getStorageLimitBytes();

        $subjectBreakdown = $subjects->map(function (Subject $subject) use ($materialsBySubject, $submissionsBySubject) {
            $mat = $materialsBySubject->get($subject->id);
            $sub = $submissionsBySubject->get($subject->id);

            return [
                'id' => $subject->id,
                'name' => $subject->name,
                'materials_count' => (int) ($mat->files_count ?? 0),
                'materials_mb' => round(((int) ($mat->total_bytes ?? 0)) / 1024 / 1024, 2),
                'submission_files_count' => (int) ($sub->files_count ?? 0),
                'submissions_mb' => round(((int) ($sub->total_kb ?? 0)) / 1024, 2),
            ];
        });

        return view('storage.index', compact(
            'subjects',
            'subjectBreakdown',
            'totalMaterialsBytes',
            'totalSubmissionKb',
            'totalSubmissionFiles',
            'protectedSubmissionsCount',
            'cachedCertificatesCount',
            'storageLimitBytes',
            'hasProtectedVideo',
            'videoStorageLimitGb',
            'videoBandwidthLimitGb',
            'videoStorageUsedBytes',
            'videoBandwidthUsedBytes',
            'videoPlaybackSessions'
        ));
    }

    /**
     * Safely delete physical files for graded/missed assignment submissions.
     * NEVER deletes grades, AI feedback, teacher feedback, question banks, or ungraded submissions.
     */
    public function cleanSubmissions(Request $request): RedirectResponse
    {
        $teacher = Auth::user();

        $validated = $request->validate([
            'subject_id' => [
                'nullable',
                'integer',
                Rule::exists('subjects', 'id')->where(fn ($q) => $q->where('user_id', $teacher->id)),
            ],
            'older_than_days' => ['required', 'integer', Rule::in([0, 30, 90, 180, 365])],
        ]);

        $subjectIds = !empty($validated['subject_id'])
            ? [(int) $validated['subject_id']]
            : Subject::where('user_id', $teacher->id)->pluck('id')->all();

        if (empty($subjectIds)) {
            return back()->with('error', app()->getLocale() === 'ar'
                ? 'لا توجد مواد متاحة للتنظيف.'
                : 'No subjects found to clean.');
        }

        $query = AssignmentSubmission::query()
            ->whereHas('assignment', fn ($q) => $q->whereIn('subject_id', $subjectIds))
            ->where('is_file_deleted', false)
            ->whereNotNull('file_path')
            ->whereIn('status', ['graded', 'missed']);

        $days = (int) $validated['older_than_days'];
        if ($days > 0) {
            $cutoff = now()->subDays($days);
            $query->where(function ($q) use ($cutoff) {
                $q->where('graded_at', '<=', $cutoff)
                    ->orWhere(function ($sq) use ($cutoff) {
                        $sq->whereNull('graded_at')->where('submitted_at', '<=', $cutoff);
                    });
            });
        }

        $deletedCount = 0;
        $freedKb = 0;

        $query->select(['id', 'file_path', 'file_size_kb'])
            ->chunkById(100, function ($submissions) use (&$deletedCount, &$freedKb) {
                $ids = [];
                $paths = [];
                foreach ($submissions as $submission) {
                    if ($submission->file_path) {
                        $paths[] = $submission->file_path;
                    }
                    $freedKb += (int) ($submission->file_size_kb ?? 0);
                    $ids[] = $submission->id;
                    $deletedCount++;
                }

                if (!empty($paths)) {
                    Storage::disk('public')->delete($paths);
                }

                if (!empty($ids)) {
                    AssignmentSubmission::whereIn('id', $ids)->update([
                        'is_file_deleted' => true,
                        'file_path' => null,
                    ]);
                }
            });

        if ($deletedCount === 0) {
            return back()->with('error', app()->getLocale() === 'ar'
                ? 'لا توجد ملفات تسليمات مصحّحة تطابق المدة والمادة المحددة.'
                : 'No graded submission files matched the selected filters.');
        }

        $freedMb = number_format($freedKb / 1024, 2);

        return back()->with('success', app()->getLocale() === 'ar'
            ? "تم حذف {$deletedCount} ملف تسليم مصحّح وتوفير {$freedMb} MB — جميع الدرجات وملاحظات الـ AI محفوظة بالكامل."
            : "Deleted {$deletedCount} graded submission file(s) and freed {$freedMb} MB. All grades and feedback are preserved.");
    }

    /**
     * Clear cached generated certificate PDFs for this teacher.
     * Records are preserved; PDFs regenerate automatically when downloaded.
     */
    public function cleanCertificatesCache(): RedirectResponse
    {
        $teacher = Auth::user();
        $cleared = 0;

        StudentCertificate::where('teacher_id', $teacher->id)
            ->whereNotNull('pdf_path')
            ->select(['id', 'pdf_path'])
            ->chunkById(100, function ($certs) use (&$cleared) {
                $ids = [];
                $paths = [];
                foreach ($certs as $cert) {
                    if ($cert->pdf_path) {
                        $paths[] = $cert->pdf_path;
                    }
                    $ids[] = $cert->id;
                    $cleared++;
                }

                if (!empty($paths)) {
                    Storage::disk('local')->delete($paths);
                }

                if (!empty($ids)) {
                    StudentCertificate::whereIn('id', $ids)->update(['pdf_path' => null]);
                }
            });

        if ($cleared === 0) {
            return back()->with('error', app()->getLocale() === 'ar'
                ? 'لا توجد ملفات PDF مؤقتة للشهادات حالياً.'
                : 'No cached certificate PDFs to clear.');
        }

        return back()->with('success', app()->getLocale() === 'ar'
            ? "تم تنظيف {$cleared} ملف شهادة مؤقت — ستُعاد طباعة أي شهادة تلقائياً فور تحميلها."
            : "Cleared {$cleared} cached certificate PDF(s). They will regenerate automatically on download.");
    }

    /**
     * Bulk delete all physical files of graded/missed submissions for a single assignment.
     */
    public function cleanAssignmentFiles(Subject $subject, Assignment $assignment): RedirectResponse
    {
        $this->authorize('update', $subject);
        abort_unless((int) $assignment->subject_id === (int) $subject->id, 404);

        $deletedCount = 0;
        $freedKb = 0;

        $assignment->submissions()
            ->where('is_file_deleted', false)
            ->whereNotNull('file_path')
            ->whereIn('status', ['graded', 'missed'])
            ->select(['id', 'file_path', 'file_size_kb'])
            ->chunkById(100, function ($submissions) use (&$deletedCount, &$freedKb) {
                $ids = [];
                foreach ($submissions as $submission) {
                    if ($submission->file_path && Storage::disk('public')->exists($submission->file_path)) {
                        Storage::disk('public')->delete($submission->file_path);
                    }
                    $freedKb += (int) ($submission->file_size_kb ?? 0);
                    $ids[] = $submission->id;
                    $deletedCount++;
                }

                if (!empty($ids)) {
                    AssignmentSubmission::whereIn('id', $ids)->update([
                        'is_file_deleted' => true,
                        'file_path' => null,
                    ]);
                }
            });

        if ($deletedCount === 0) {
            return back()->with('error', app()->getLocale() === 'ar'
                ? 'لا توجد ملفات تسليمات مصحّحة متبقية لحذفها في هذا الواجب.'
                : 'No graded submission files left to delete for this assignment.');
        }

        $freedMb = number_format($freedKb / 1024, 2);

        return back()->with('success', app()->getLocale() === 'ar'
            ? "تم تنظيف {$deletedCount} ملف وتوفير {$freedMb} MB مع الاحتفاظ بجميع الدرجات والملاحظات."
            : "Cleaned {$deletedCount} file(s) and freed {$freedMb} MB while preserving all grades and feedback.");
    }
}
