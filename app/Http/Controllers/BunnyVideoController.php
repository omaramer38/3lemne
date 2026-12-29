<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\Subject;
use App\Models\TeacherVideoUsage;
use App\Services\BunnyStreamService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BunnyVideoController extends Controller
{
    public function __construct(private readonly BunnyStreamService $bunnyStream)
    {
        $this->middleware(['auth', 'role:teacher']);
    }

    /**
     * Step 1: Validate teacher plan & storage quota, create Bunny video slot, and return signed TUS upload credentials.
     * The raw video uploads DIRECTLY from the teacher's browser to Bunny Stream (zero load on Hostinger).
     */
    public function initUpload(Request $request, Subject $subject): JsonResponse
    {
        $this->authorize('update', $subject);

        $teacher = Auth::user()->loadMissing('plan');
        $plan = $teacher->plan;

        if (! $plan || ! $plan->has_protected_video) {
            return response()->json([
                'message' => app()->getLocale() === 'ar'
                    ? 'باقتك الحالية تدعم يوتيوب فقط. قم بالترقية لباقة الفيديو المحمي (Bunny Stream).'
                    : 'Your current plan supports YouTube only. Upgrade to a protected video plan.',
            ], 403);
        }

        if ((string) \App\Models\Setting::get('video_system_active', '1') !== '1') {
            return response()->json([
                'message' => app()->getLocale() === 'ar'
                    ? 'نظام الفيديو متوقف مؤقتاً من الإدارة للصيانة.'
                    : 'Video system is temporarily paused by administration.',
            ], 503);
        }

        if (! $this->bunnyStream->isConfigured()) {
            return response()->json([
                'message' => app()->getLocale() === 'ar'
                    ? 'خدمة الفيديو المحمي غير مفعّلة حالياً من الإدارة.'
                    : 'Protected video hosting is not configured yet.',
            ], 503);
        }

        $rawName = $request->input('name');
        if (is_string($rawName)) {
            $request->merge(['name' => trim($rawName)]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'file_size_bytes' => ['required', 'integer', 'min:1024', 'max:5368709120'], // max 5 GB
            'playlist_id' => [
                'nullable',
                'integer',
                Rule::exists('playlists', 'id')->where(fn ($q) => $q->where('subject_id', $subject->id)),
            ],
            'max_views_per_student' => ['nullable', 'integer', 'min:0', 'max:100'],
        ]);

        $requestedSizeBytes = (int) $validated['file_size_bytes'];
        $storageLimitBytes = $plan->video_storage_limit_bytes;
        $period = TeacherVideoUsage::currentPeriod();

        // Atomically lock teacher usage row, check storage quota, and create reservation row.
        $reservation = DB::transaction(function () use ($subject, $teacher, $validated, $requestedSizeBytes, $storageLimitBytes, $period) {
            $usage = TeacherVideoUsage::query()
                ->where('teacher_id', $teacher->id)
                ->where('period_month', $period)
                ->lockForUpdate()
                ->first();

            if (! $usage) {
                $usage = TeacherVideoUsage::create([
                    'teacher_id' => $teacher->id,
                    'period_month' => $period,
                    'storage_bytes' => 0,
                    'estimated_bandwidth_bytes' => 0,
                    'playback_sessions_count' => 0,
                ]);
            }

            if ($storageLimitBytes > 0) {
                $usedStorageBytes = (int) Material::whereHas('subject', fn ($q) => $q->where('user_id', $teacher->id))
                    ->where('file_type', 'bunny_video')
                    ->whereNotIn('video_status', ['rejected_quota', 'rejected_quota_delete_pending'])
                    ->sum('file_size_bytes');

                if (($usedStorageBytes + $requestedSizeBytes) > $storageLimitBytes) {
                    return [
                        'ok' => false,
                        'remaining_bytes' => max(0, $storageLimitBytes - $usedStorageBytes),
                    ];
                }
            }

            $mat = $subject->materials()->create([
                'playlist_id' => $validated['playlist_id'] ?? null,
                'name' => $validated['name'],
                'file_path' => 'bunny://pending',
                'file_size_bytes' => $requestedSizeBytes,
                'file_type' => 'bunny_video',
                'provider' => 'bunny',
                'external_video_id' => null,
                'video_status' => 'pending',
                'max_views_per_student' => $validated['max_views_per_student'] ?? null,
                'is_active' => false,
            ]);

            $usage->increment('storage_bytes', $requestedSizeBytes);

            return ['ok' => true, 'material' => $mat];
        });

        if (! $reservation['ok']) {
            $remainingMb = number_format($reservation['remaining_bytes'] / 1024 / 1024, 1);

            return response()->json([
                'message' => app()->getLocale() === 'ar'
                    ? "مساحة الفيديو المحمي غير كافية في باقتك. المتبقي: {$remainingMb} MB."
                    : "Insufficient protected video storage quota. Remaining: {$remainingMb} MB.",
            ], 422);
        }

        /** @var Material $material */
        $material = $reservation['material'];

        try {
            $upload = $this->bunnyStream->createVideoWithDirectUpload($validated['name']);
        } catch (\Throwable $e) {
            report($e);

            // Release the reserved storage slot if Bunny failed to create the video
            DB::transaction(function () use ($material, $teacher, $period, $requestedSizeBytes) {
                $material->delete();
                $maxFn = DB::getDriverName() === 'sqlite' ? 'MAX' : 'GREATEST';
                TeacherVideoUsage::where('teacher_id', $teacher->id)
                    ->where('period_month', $period)
                    ->update(['storage_bytes' => DB::raw("{$maxFn}(0, storage_bytes - {$requestedSizeBytes})")]);
            });

            return response()->json([
                'message' => app()->getLocale() === 'ar'
                    ? 'تعذر إنشاء الفيديو على سيرفر الحماية. حاول مرة أخرى.'
                    : 'Failed to initialize protected video upload.',
            ], 502);
        }

        $material->update([
            'file_path' => $upload['video_id'],
            'external_video_id' => $upload['video_id'],
            'is_active' => false,
        ]);

        return response()->json([
            'material_id' => $material->id,
            'video_id' => $upload['video_id'],
            'library_id' => $upload['library_id'],
            'tus_endpoint' => $upload['tus_endpoint'],
            'authorization_signature' => $upload['authorization_signature'],
            'authorization_expire' => $upload['authorization_expire'],
        ], 201);
    }

    /**
     * Step 2: Called by the browser once TUS direct upload finishes to sync real metadata and activate the lesson.
     */
    public function completeUpload(Request $request, Material $material): JsonResponse
    {
        $material->loadMissing('subject:id,user_id');
        $subject = $material->subject;
        abort_unless($subject, 404);

        $this->authorize('update', $subject);
        abort_unless($material->isBunnyVideo(), 404);

        $details = $this->bunnyStream->getVideoDetails($material->external_video_id);

        if (! $details || (int) $details['storage_bytes'] <= 0) {
            return response()->json([
                'message' => app()->getLocale() === 'ar'
                    ? 'جاري تجهيز الفيديو والتحقق من حجمه الفعلي من سيرفر Bunny. يرجى إعادة المحاولة بعد قليل.'
                    : 'Video is still processing or actual size is not available from Bunny Stream yet. Please retry shortly.',
            ], 503);
        }

        $oldSize = (int) $material->file_size_bytes;
        $newSize = (int) $details['storage_bytes'];
        $teacher = Auth::user()->loadMissing('plan');
        $storageLimitBytes = (int) ($teacher->plan?->video_storage_limit_bytes ?? 0);
        $period = TeacherVideoUsage::currentPeriod();

        $outcome = DB::transaction(function () use ($material, $subject, $details, $oldSize, $newSize, $storageLimitBytes, $period) {
            $usage = TeacherVideoUsage::query()
                ->where('teacher_id', $subject->user_id)
                ->where('period_month', $period)
                ->lockForUpdate()
                ->first();

            if (! $usage) {
                $usage = TeacherVideoUsage::create([
                    'teacher_id' => $subject->user_id,
                    'period_month' => $period,
                    'storage_bytes' => 0,
                    'estimated_bandwidth_bytes' => 0,
                    'playback_sessions_count' => 0,
                ]);
            }

            if ($storageLimitBytes > 0) {
                $otherUsedBytes = (int) Material::whereHas('subject', fn ($q) => $q->where('user_id', $subject->user_id))
                    ->where('file_type', 'bunny_video')
                    ->whereNotIn('video_status', ['rejected_quota', 'rejected_quota_delete_pending'])
                    ->where('id', '!=', $material->id)
                    ->sum('file_size_bytes');

                if (($otherUsedBytes + $newSize) > $storageLimitBytes) {
                    $material->update([
                        'is_active' => false,
                        'video_status' => 'rejected_quota_delete_pending',
                        'file_size_bytes' => 0,
                    ]);

                    $usage->update([
                        'storage_bytes' => max(0, (int) $usage->storage_bytes - $oldSize),
                    ]);

                    return ['status' => 'over_quota'];
                }
            }

            $delta = $newSize - $oldSize;
            $material->update([
                'video_duration_seconds' => $details['duration_seconds'],
                'file_size_bytes' => $newSize,
                'video_status' => 'ready',
                'is_active' => true,
            ]);

            if ($delta !== 0) {
                $usage->update([
                    'storage_bytes' => max(0, (int) $usage->storage_bytes + $delta),
                ]);
            }

            return ['status' => 'ready'];
        });

        if ($outcome['status'] === 'over_quota') {
            $deleted = $this->bunnyStream->deleteVideo((string) $material->external_video_id);

            if ($deleted) {
                $material->update(['video_status' => 'rejected_quota']);
            } else {
                \Illuminate\Support\Facades\Log::warning('Failed to delete oversized Bunny video after quota rejection.', [
                    'material_id' => $material->id,
                    'external_video_id' => $material->external_video_id,
                    'teacher_id' => $subject->user_id,
                ]);
            }

            return response()->json([
                'message' => app()->getLocale() === 'ar'
                    ? 'الحجم الفعلي للفيديو بعد الرفع يتجاوز المساحة المتاحة في باقتك وتم تعطيله.'
                    : 'Actual uploaded video size exceeds your storage quota and was rejected.',
            ], 422);
        }

        return response()->json([
            'status' => 'ready',
            'material_id' => $material->id,
            'message' => app()->getLocale() === 'ar'
                ? 'تم رفع الفيديو المحمي بنجاح وجاري تجهيز الجودات على السيرفر.'
                : 'Protected video uploaded and encoding has started.',
        ]);
    }
}
