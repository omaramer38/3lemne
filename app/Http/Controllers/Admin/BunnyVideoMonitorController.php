<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\TeacherVideoUsage;
use App\Models\User;
use App\Services\BunnyStreamService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BunnyVideoMonitorController extends Controller
{
    public function index(Request $request, BunnyStreamService $bunnyStream): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['blocked', 'warning', 'ok'])],
        ]);

        $search = isset($validated['search']) ? trim($validated['search']) : '';
        $statusFilter = $validated['status'] ?? null;

        $period = TeacherVideoUsage::currentPeriod();
        $isConfigured = $bunnyStream->isConfigured();
        $libraryId = $bunnyStream->libraryId();
        $videoSystemActive = (string) Setting::get('video_system_active', '1') === '1';

        $estBwRateEgp = (float) config('services.bunny_stream.estimated_bandwidth_egp_per_gb', 3.0);
        $estStorageRateEgp = (float) config('services.bunny_stream.estimated_storage_egp_per_gb', 0.5);
        $maxBonusGbPerMonth = (float) config('services.bunny_stream.max_bonus_bandwidth_gb_per_month', 2000.0);

        // Global Bunny KPI totals via lightweight SQL aggregates (independent of current page)
        $globalStorageAgg = DB::table('materiales')
            ->join('subjects', 'subjects.id', '=', 'materiales.subject_id')
            ->whereNull('subjects.deleted_at')
            ->where('materiales.file_type', 'bunny_video')
            ->selectRaw('COUNT(*) as videos_count, COALESCE(SUM(materiales.file_size_bytes), 0) as total_bytes, SUM(CASE WHEN materiales.file_size_bytes IS NULL THEN 1 ELSE 0 END) as unknown_size_count')
            ->first();

        $totalVideos = (int) ($globalStorageAgg->videos_count ?? 0);
        $totalStorageBytes = (int) ($globalStorageAgg->total_bytes ?? 0);
        $totalUnknownSizeVideos = (int) ($globalStorageAgg->unknown_size_count ?? 0);
        $totalBandwidthBytes = (int) TeacherVideoUsage::where('period_month', $period)->sum('estimated_bandwidth_bytes');

        // 1. Real DB-level pagination for teachers (only 20 rows loaded into memory per page)
        $teachersQuery = User::where('role', 'teacher')
            ->with('plan:id,name,has_protected_video,video_storage_gb,video_bandwidth_gb,max_video_views_per_student')
            ->where(function ($q) {
                $q->whereHas('plan', fn ($pq) => $pq->where('has_protected_video', true))
                    ->orWhereHas('subjects.materials', fn ($mq) => $mq->where('file_type', 'bunny_video'));
            })
            ->orderBy('name');

        if ($search !== '') {
            $safe = addcslashes($search, '%_\\');
            $isEmail = str_contains($search, '@');
            $teachersQuery->where(function ($q) use ($safe, $isEmail) {
                if ($isEmail) {
                    $q->where('email', 'like', "{$safe}%");
                } else {
                    $q->where('name', 'like', "{$safe}%")
                        ->orWhere('email', 'like', "{$safe}%");
                }
            });
        }

        $paginatedTeachers = $teachersQuery->paginate(20, ['id', 'name', 'email', 'plan_id'])->withQueryString();
        $teacherIds = $paginatedTeachers->getCollection()->pluck('id');

        // 2. Aggregate Bunny video count, real storage size & unmeasured count ONLY for current page teachers
        $storageStats = $teacherIds->isNotEmpty()
            ? DB::table('materiales')
                ->join('subjects', 'subjects.id', '=', 'materiales.subject_id')
                ->whereNull('subjects.deleted_at')
                ->whereIn('subjects.user_id', $teacherIds)
                ->where('materiales.file_type', 'bunny_video')
                ->selectRaw('
                    subjects.user_id as teacher_id,
                    COUNT(*) as videos_count,
                    COALESCE(SUM(materiales.file_size_bytes), 0) as total_bytes,
                    SUM(CASE WHEN materiales.file_size_bytes IS NULL THEN 1 ELSE 0 END) as unknown_size_count
                ')
                ->groupBy('subjects.user_id')
                ->get()
                ->keyBy('teacher_id')
            : collect();

        // 3. Current month usage rows ONLY for current page teachers
        $usages = $teacherIds->isNotEmpty()
            ? TeacherVideoUsage::whereIn('teacher_id', $teacherIds)
                ->where('period_month', $period)
                ->get()
                ->keyBy('teacher_id')
            : collect();

        $warningCount = 0;
        $blockedCount = 0;

        $pageRows = $paginatedTeachers->getCollection()->map(function (User $teacher) use (
            $storageStats,
            $usages,
            &$warningCount,
            &$blockedCount
        ) {
            $stat = $storageStats->get($teacher->id);
            $usage = $usages->get($teacher->id);
            $plan = $teacher->plan;

            $videosCount = (int) ($stat->videos_count ?? 0);
            $storageBytes = (int) ($stat->total_bytes ?? 0);
            $unknownSizeCount = (int) ($stat->unknown_size_count ?? 0);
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
            if (($effectiveBwLimitGb > 0 && $bwPct >= 100) || ($storageLimitGb > 0 && $storagePct >= 100)) {
                $status = 'blocked';
                $blockedCount++;
            } elseif (($effectiveBwLimitGb > 0 && $bwPct >= 80) || ($storageLimitGb > 0 && $storagePct >= 80)) {
                $status = 'warning';
                $warningCount++;
            }

            return [
                'teacher' => $teacher,
                'videos_count' => $videosCount,
                'unknown_size_count' => $unknownSizeCount,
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

        // Sort alerts first on the current page (blocked -> warning -> ok) and apply optional status filter
        $priority = ['blocked' => 0, 'warning' => 1, 'ok' => 2];
        $sortedRows = $pageRows
            ->when($statusFilter !== null, fn ($c) => $c->where('status', $statusFilter))
            ->sortBy(fn ($r) => $priority[$r['status']] ?? 2)
            ->values();

        $rows = new LengthAwarePaginator(
            $sortedRows,
            $paginatedTeachers->total(),
            $paginatedTeachers->perPage(),
            $paginatedTeachers->currentPage(),
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $hasFilters = $search !== '' || $statusFilter !== null;

        return view('admin.bunny.index', compact(
            'period',
            'isConfigured',
            'libraryId',
            'videoSystemActive',
            'estBwRateEgp',
            'estStorageRateEgp',
            'maxBonusGbPerMonth',
            'rows',
            'totalVideos',
            'totalStorageBytes',
            'totalBandwidthBytes',
            'totalUnknownSizeVideos',
            'warningCount',
            'blockedCount',
            'hasFilters'
        ));
    }

    public function addBonusBandwidth(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === 'teacher', 404);

        $maxPerRequest = 500;
        $maxMonthlyCumulative = (float) config('services.bunny_stream.max_bonus_bandwidth_gb_per_month', 2000.0);

        $validated = $request->validate([
            'bonus_gb' => ['required', 'numeric', 'min:1', "max:{$maxPerRequest}"],
        ]);

        $requestedGb = (float) $validated['bonus_gb'];
        $period = TeacherVideoUsage::currentPeriod();

        $result = DB::transaction(function () use ($user, $period, $requestedGb, $maxMonthlyCumulative) {
            $usage = TeacherVideoUsage::query()
                ->where('teacher_id', $user->id)
                ->where('period_month', $period)
                ->lockForUpdate()
                ->first();

            if (! $usage) {
                $usage = TeacherVideoUsage::create([
                    'teacher_id' => $user->id,
                    'period_month' => $period,
                    'storage_bytes' => 0,
                    'estimated_bandwidth_bytes' => 0,
                    'playback_sessions_count' => 0,
                ]);
            }

            $currentBonusGb = (float) $usage->bonus_bandwidth_gb;
            if (($currentBonusGb + $requestedGb) > $maxMonthlyCumulative) {
                return ['ok' => false, 'current' => $currentBonusGb];
            }

            $usage->bonus_bandwidth_gb = $currentBonusGb + $requestedGb;
            $usage->save();

            return ['ok' => true, 'current' => (float) $usage->bonus_bandwidth_gb];
        });

        if (! $result['ok']) {
            return back()->with('error', "تجاوز السقف التراكمي الشهري للباندويث الإضافي ({$maxMonthlyCumulative} GB). المضاف حالياً لهذا المدرس: {$result['current']} GB.");
        }

        return back()->with('success', "تم إضافة +{$requestedGb} GB باندويث إضافي للمدرس {$user->name} لهذا الشهر بنجاح.");
    }

    public function resetMonthlyUsage(User $user): RedirectResponse
    {
        abort_unless($user->role === 'teacher', 404);

        $usage = TeacherVideoUsage::forTeacherCurrentMonth($user->id);
        $usage->update([
            'estimated_bandwidth_bytes' => 0,
            'playback_sessions_count' => 0,
        ]);

        return back()->with('success', "تم تصفير عداد المشاهدة التقديري للمدرس {$user->name} لهذا الشهر (تنبيه: لا يصفّر فاتورة Bunny الفعلية).");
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

                return back()->with('success', "الاتصال بـ Bunny Stream شغال 100%! (Library ID: {$bunnyStream->libraryId()} — إجمالي الفيديوهات على السيرفر: {$total})");
            }

            return back()->with('error', "فشل الاتصال بـ Bunny Stream (HTTP {$res->status()}). راجع LIBRARY_ID و API_KEY في .env.");
        } catch (\Throwable $e) {
            Log::warning('Bunny Stream connection test failed.', ['error' => $e->getMessage()]);

            return back()->with('error', 'تعذر الاتصال بخدمة Bunny Stream حالياً. يرجى المحاولة لاحقاً أو مراجعة السجل.');
        }
    }
}
