<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TeacherVideoUsage;
use App\Models\User;
use App\Services\BunnyStreamService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;

class BunnyVideoMonitorController extends Controller
{
    public function index(BunnyStreamService $bunnyStream): View
    {
        $period = TeacherVideoUsage::currentPeriod();
        $isConfigured = $bunnyStream->isConfigured();
        $libraryId = $bunnyStream->libraryId();

        // 1. Teachers on protected video plans or who have Bunny videos (1 query)
        $teachers = User::where('role', 'teacher')
            ->with('plan:id,name,has_protected_video,video_storage_gb,video_bandwidth_gb,max_video_views_per_student')
            ->where(function ($q) {
                $q->whereHas('plan', fn ($pq) => $pq->where('has_protected_video', true))
                    ->orWhereHas('subjects.materials', fn ($mq) => $mq->where('file_type', 'bunny_video'));
            })
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'plan_id']);

        $teacherIds = $teachers->pluck('id');

        // 2. Aggregate Bunny video count & storage size per teacher (1 query)
        $storageStats = $teacherIds->isNotEmpty()
            ? DB::table('materiales')
                ->join('subjects', 'subjects.id', '=', 'materiales.subject_id')
                ->whereIn('subjects.user_id', $teacherIds)
                ->where('materiales.file_type', 'bunny_video')
                ->selectRaw('subjects.user_id as teacher_id, COUNT(*) as videos_count, COALESCE(SUM(materiales.file_size_bytes), 0) as total_bytes')
                ->groupBy('subjects.user_id')
                ->get()
                ->keyBy('teacher_id')
            : collect();

        // 3. Current month usage rows (1 query)
        $usages = $teacherIds->isNotEmpty()
            ? TeacherVideoUsage::whereIn('teacher_id', $teacherIds)
                ->where('period_month', $period)
                ->get()
                ->keyBy('teacher_id')
            : collect();

        $totalVideos = 0;
        $totalStorageBytes = 0;
        $totalBandwidthBytes = 0;
        $warningCount = 0;
        $blockedCount = 0;

        $rows = $teachers->map(function (User $teacher) use (
            $storageStats,
            $usages,
            &$totalVideos,
            &$totalStorageBytes,
            &$totalBandwidthBytes,
            &$warningCount,
            &$blockedCount
        ) {
            $stat = $storageStats->get($teacher->id);
            $usage = $usages->get($teacher->id);
            $plan = $teacher->plan;

            $videosCount = (int) ($stat->videos_count ?? 0);
            $storageBytes = (int) ($stat->total_bytes ?? 0);
            $bwBytes = (int) ($usage?->estimated_bandwidth_bytes ?? 0);
            $bonusGb = (float) ($usage?->bonus_bandwidth_gb ?? 0);
            $sessions = (int) ($usage?->playback_sessions_count ?? 0);

            $storageLimitGb = (float) ($plan?->video_storage_gb ?? 0);
            $planBwLimitGb = (float) ($plan?->video_bandwidth_gb ?? 0);
            $effectiveBwLimitGb = $planBwLimitGb + $bonusGb;

            $storageUsedGb = round($storageBytes / 1024 / 1024 / 1024, 2);
            $bwUsedGb = round($bwBytes / 1024 / 1024 / 1024, 2);

            $storagePct = $storageLimitGb > 0 ? min(100, round(($storageUsedGb / $storageLimitGb) * 100, 1)) : 0;
            $bwPct = $effectiveBwLimitGb > 0 ? min(100, round(($bwUsedGb / $effectiveBwLimitGb) * 100, 1)) : 0;

            $status = 'ok';
            if ($effectiveBwLimitGb > 0 && $bwPct >= 100) {
                $status = 'blocked';
                $blockedCount++;
            } elseif (($effectiveBwLimitGb > 0 && $bwPct >= 80) || ($storageLimitGb > 0 && $storagePct >= 80)) {
                $status = 'warning';
                $warningCount++;
            }

            $totalVideos += $videosCount;
            $totalStorageBytes += $storageBytes;
            $totalBandwidthBytes += $bwBytes;

            return [
                'teacher' => $teacher,
                'videos_count' => $videosCount,
                'storage_used_gb' => $storageUsedGb,
                'storage_limit_gb' => $storageLimitGb,
                'storage_pct' => $storagePct,
                'bw_used_gb' => $bwUsedGb,
                'plan_bw_limit_gb' => $planBwLimitGb,
                'bonus_gb' => $bonusGb,
                'effective_bw_limit_gb' => $effectiveBwLimitGb,
                'bw_pct' => $bwPct,
                'sessions' => $sessions,
                'status' => $status,
            ];
        });

        // Sort alerts first (blocked -> warning -> ok)
        $priority = ['blocked' => 0, 'warning' => 1, 'ok' => 2];
        $rows = $rows->sortBy(fn ($r) => $priority[$r['status']] ?? 2)->values();

        return view('admin.bunny.index', compact(
            'period',
            'isConfigured',
            'libraryId',
            'rows',
            'totalVideos',
            'totalStorageBytes',
            'totalBandwidthBytes',
            'warningCount',
            'blockedCount'
        ));
    }

    public function addBonusBandwidth(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === 'teacher', 404);

        $validated = $request->validate([
            'bonus_gb' => ['required', 'numeric', 'min:1', 'max:5000'],
        ]);

        $usage = TeacherVideoUsage::forTeacherCurrentMonth($user->id);
        $usage->increment('bonus_bandwidth_gb', (float) $validated['bonus_gb']);

        return back()->with('success', "تم إضافة +{$validated['bonus_gb']} GB باندويث إضافي للمدرس {$user->name} لهذا الشهر بنجاح.");
    }

    public function resetMonthlyUsage(User $user): RedirectResponse
    {
        abort_unless($user->role === 'teacher', 404);

        $usage = TeacherVideoUsage::forTeacherCurrentMonth($user->id);
        $usage->update([
            'estimated_bandwidth_bytes' => 0,
            'playback_sessions_count' => 0,
        ]);

        return back()->with('success', "تم تصفير عداد المشاهدة الشهري للمدرس {$user->name} بنجاح.");
    }

    public function testConnection(BunnyStreamService $bunnyStream): RedirectResponse
    {
        if (!$bunnyStream->isConfigured()) {
            return back()->with('error', 'مفاتيح Bunny Stream غير مكتملة في ملف .env (تأكد من تفعيل BUNNY_STREAM_ENABLED=true وإضافة LIBRARY_ID و API_KEY و TOKEN_KEY).');
        }

        try {
            $res = Http::withHeaders([
                'AccessKey' => (string) config('services.bunny_stream.api_key'),
                'Accept' => 'application/json',
            ])
                ->timeout(10)
                ->get('https://video.bunnycdn.com/library/' . $bunnyStream->libraryId() . '/videos', [
                    'itemsPerPage' => 1,
                ]);

            if ($res->successful()) {
                $total = (int) ($res->json('totalItems') ?? 0);

                return back()->with('success', "الاتصال بـ Bunny Stream شغال 100%! ✅ (Library ID: {$bunnyStream->libraryId()} — إجمالي الفيديوهات على السيرفر: {$total})");
            }

            return back()->with('error', "فشل الاتصال بـ Bunny Stream (HTTP {$res->status()}). راجع LIBRARY_ID و API_KEY في .env.");
        } catch (\Throwable $e) {
            return back()->with('error', 'تعذر الاتصال بـ Bunny Stream: ' . $e->getMessage());
        }
    }
}
