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
            ->where(function ($q) {
                $q->whereNull('materiales.video_status')
                    ->orWhereNotIn('materiales.video_status', ['rejected_quota', 'rejected_quota_delete_pending']);
            })
            ->selectRaw('COUNT(*) as videos_count, COALESCE(SUM(materiales.file_size_bytes), 0) as total_bytes, SUM(CASE WHEN materiales.file_size_bytes IS NULL THEN 1 ELSE 0 END) as unknown_size_count')
            ->first();

        $totalVideos = (int) ($globalStorageAgg->videos_count ?? 0);
        $totalStorageBytes = (int) ($globalStorageAgg->total_bytes ?? 0);
        $totalUnknownSizeVideos = (int) ($globalStorageAgg->unknown_size_count ?? 0);
        $totalBandwidthBytes = (int) TeacherVideoUsage::where('period_month', $period)->sum('estimated_bandwidth_bytes');

        // Subquery aggregating Bunny video storage per teacher (excluding soft-deleted subjects)
        $storageSub = DB::table('materiales')
            ->join('subjects', 'subjects.id', '=', 'materiales.subject_id')
            ->whereNull('subjects.deleted_at')
            ->where('materiales.file_type', 'bunny_video')
            ->where(function ($q) {
                $q->whereNull('materiales.video_status')
                    ->orWhereNotIn('materiales.video_status', ['rejected_quota', 'rejected_quota_delete_pending']);
            })
            ->groupBy('subjects.user_id')
            ->selectRaw('
                subjects.user_id as teacher_id,
                COUNT(*) as videos_count,
                COALESCE(SUM(materiales.file_size_bytes), 0) as total_bytes,
                SUM(CASE WHEN materiales.file_size_bytes IS NULL THEN 1 ELSE 0 END) as unknown_size_count
            ');

        $bytesPerGb = 1073741824.0; // 1024^3
        $bwUsedGbExpr = "(COALESCE(tvu.estimated_bandwidth_bytes, 0) * 1.0 / {$bytesPerGb})";
        $storageUsedGbExpr = "(COALESCE(st.total_bytes, 0) * 1.0 / {$bytesPerGb})";
        $effectiveBwLimitExpr = "(CASE WHEN COALESCE(plans.video_bandwidth_gb, 0) > 0 THEN COALESCE(plans.video_bandwidth_gb, 0) + COALESCE(tvu.bonus_bandwidth_gb, 0) ELSE 0 END)";
        $storageLimitExpr = "COALESCE(plans.video_storage_gb, 0)";

        $statusCaseExpr = "CASE
            WHEN ({$effectiveBwLimitExpr} > 0 AND {$bwUsedGbExpr} >= {$effectiveBwLimitExpr})
              OR ({$storageLimitExpr} > 0 AND {$storageUsedGbExpr} >= {$storageLimitExpr}) THEN 'blocked'
            WHEN ({$effectiveBwLimitExpr} > 0 AND {$bwUsedGbExpr} >= ({$effectiveBwLimitExpr} * 0.8))
              OR ({$storageLimitExpr} > 0 AND {$storageUsedGbExpr} >= ({$storageLimitExpr} * 0.8)) THEN 'warning'
            ELSE 'ok'
        END";

        $statusPriorityExpr = "CASE
            WHEN ({$effectiveBwLimitExpr} > 0 AND {$bwUsedGbExpr} >= {$effectiveBwLimitExpr})
              OR ({$storageLimitExpr} > 0 AND {$storageUsedGbExpr} >= {$storageLimitExpr}) THEN 0
            WHEN ({$effectiveBwLimitExpr} > 0 AND {$bwUsedGbExpr} >= ({$effectiveBwLimitExpr} * 0.8))
              OR ({$storageLimitExpr} > 0 AND {$storageUsedGbExpr} >= ({$storageLimitExpr} * 0.8)) THEN 1
            ELSE 2
        END";

        // Base SQL query for ALL Bunny-eligible teachers (with global status counts & SQL filtering)
        $baseQuery = User::query()
            ->where('users.role', 'teacher')
            ->leftJoin('plans', 'plans.id', '=', 'users.plan_id')
            ->leftJoinSub($storageSub, 'st', 'st.teacher_id', '=', 'users.id')
            ->leftJoin('teacher_video_usages as tvu', function ($join) use ($period) {
                $join->on('tvu.teacher_id', '=', 'users.id')
                    ->where('tvu.period_month', '=', $period);
            })
            ->where(function ($q) {
                $q->where('plans.has_protected_video', true)
                    ->orWhereRaw('COALESCE(st.videos_count, 0) > 0');
            });

        if ($search !== '') {
            $safe = addcslashes($search, '%_\\');
            $isEmail = str_contains($search, '@');
            $baseQuery->where(function ($q) use ($safe, $isEmail) {
                if ($isEmail) {
                    $q->where('users.email', 'like', "{$safe}%");
                } else {
                    $q->where('users.name', 'like', "{$safe}%")
                        ->orWhere('users.email', 'like', "{$safe}%");
                }
            });
        }

        // Global blocked / warning counts across ALL matching teachers (not just current page)
        $alertCounts = (clone $baseQuery)
            ->selectRaw("
                SUM(CASE WHEN ({$statusCaseExpr}) = 'blocked' THEN 1 ELSE 0 END) as blocked_count,
                SUM(CASE WHEN ({$statusCaseExpr}) = 'warning' THEN 1 ELSE 0 END) as warning_count
            ")
            ->first();

        $blockedCount = (int) ($alertCounts->blocked_count ?? 0);
        $warningCount = (int) ($alertCounts->warning_count ?? 0);

        if ($statusFilter !== null) {
            $baseQuery->whereRaw("({$statusCaseExpr}) = ?", [$statusFilter]);
        }

        $paginatedTeachers = $baseQuery
            ->with('plan:id,name,has_protected_video,video_storage_gb,video_bandwidth_gb,max_video_views_per_student')
            ->select([
                'users.id',
                'users.name',
                'users.email',
                'users.plan_id',
                DB::raw('COALESCE(st.videos_count, 0) as bunny_videos_count'),
                DB::raw('COALESCE(st.total_bytes, 0) as bunny_storage_bytes'),
                DB::raw('COALESCE(st.unknown_size_count, 0) as bunny_unknown_size_count'),
                DB::raw('COALESCE(tvu.estimated_bandwidth_bytes, 0) as bunny_bw_bytes'),
                DB::raw('COALESCE(tvu.bonus_bandwidth_gb, 0) as bunny_bonus_gb'),
                DB::raw('COALESCE(tvu.playback_sessions_count, 0) as bunny_sessions_count'),
                DB::raw("({$statusCaseExpr}) as bunny_status"),
            ])
            ->orderByRaw($statusPriorityExpr)
            ->orderBy('users.name')
            ->paginate(20)
            ->withQueryString();

        $transformedRows = $paginatedTeachers->getCollection()->map(function (User $teacher) {
            $plan = $teacher->plan;
            $videosCount = (int) $teacher->bunny_videos_count;
            $storageBytes = (int) $teacher->bunny_storage_bytes;
            $unknownSizeCount = (int) $teacher->bunny_unknown_size_count;
            $bwBytes = (int) $teacher->bunny_bw_bytes;
            $bonusGb = (float) $teacher->bunny_bonus_gb;
            $sessions = (int) $teacher->bunny_sessions_count;

            $storageLimitGb = (float) ($plan?->video_storage_gb ?? 0);
            $planBwLimitGb = (float) ($plan?->video_bandwidth_gb ?? 0);
            $effectiveBwLimitGb = $planBwLimitGb + $bonusGb;

            $storageUsedGb = round($storageBytes / 1024 / 1024 / 1024, 2);
            $bwUsedGb = round($bwBytes / 1024 / 1024 / 1024, 2);

            $storagePct = $storageLimitGb > 0 ? min(100, round(($storageUsedGb / $storageLimitGb) * 100, 1)) : 0;
            $bwPct = $effectiveBwLimitGb > 0 ? min(100, round(($bwUsedGb / $effectiveBwLimitGb) * 100, 1)) : 0;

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
                'status' => (string) $teacher->bunny_status,
            ];
        });

        $rows = new LengthAwarePaginator(
            $transformedRows,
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
            TeacherVideoUsage::firstOrCreate(
                ['teacher_id' => $user->id, 'period_month' => $period],
                [
                    'storage_bytes' => 0,
                    'estimated_bandwidth_bytes' => 0,
                    'playback_sessions_count' => 0,
                ]
            );

            $usage = TeacherVideoUsage::query()
                ->where('teacher_id', $user->id)
                ->where('period_month', $period)
                ->lockForUpdate()
                ->firstOrFail();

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

        $period = TeacherVideoUsage::currentPeriod();
        DB::transaction(function () use ($user, $period): void {
            TeacherVideoUsage::firstOrCreate(
                ['teacher_id' => $user->id, 'period_month' => $period],
                [
                    'storage_bytes' => 0,
                    'estimated_bandwidth_bytes' => 0,
                    'playback_sessions_count' => 0,
                ]
            );

            TeacherVideoUsage::query()
                ->where('teacher_id', $user->id)
                ->where('period_month', $period)
                ->lockForUpdate()
                ->update([
                    'estimated_bandwidth_bytes' => 0,
                    'playback_sessions_count' => 0,
                ]);
        });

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
