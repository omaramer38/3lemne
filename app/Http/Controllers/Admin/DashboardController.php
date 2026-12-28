<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Plan;
use App\Models\Playlist;
use App\Models\QuizAttempt;
use App\Models\Session;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Models\VideoView;
use App\Services\SystemLoadMonitor;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class DashboardController extends Controller
{
    public function index(SystemLoadMonitor $monitor)
    {
        // Aggregate dashboard stats — cached for 5 minutes
        $stats = Cache::remember('admin_dashboard_stats', now()->addMinutes(5), function () {
            $planAgg = Plan::query()
                ->selectRaw("COUNT(*) as total_count, COALESCE(SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END), 0) as active_count")
                ->first();

            return [
                'teachersCount'    => User::where('role', 'teacher')->count(),
                'subjectsCount'    => Subject::count(),
                'studentsCount'    => Student::count(),
                'sessionsCount'    => Session::count(),
                'plansCount'       => (int) ($planAgg->total_count ?? 0),
                'activePlansCount' => (int) ($planAgg->active_count ?? 0),
                'playlistsCount'   => Playlist::count(),
            ];
        });

        // Longer TTL (30m) for growing append-only event log table
        $stats['videoViewsCount'] = Cache::remember(
            'admin_dashboard_video_views_count',
            now()->addMinutes(30),
            fn () => VideoView::count()
        );

        // Short-TTL cache for live count to prevent repeated subquery scans on rapid refreshes
        $stats['liveStudentsCount'] = Cache::remember(
            'admin_dashboard_live_students_count',
            now()->addSeconds(30),
            fn () => QuizAttempt::live()->count()
        );

        // Select only needed columns for recent teachers
        $stats['recentTeachers'] = User::where('role', 'teacher')
            ->select(['id', 'name', 'email', 'plan_id', 'created_at'])
            ->with('plan:id,name')
            ->latest()
            ->take(5)
            ->get();

        // Reuse the ONE shared announcement cache key
        $activeAnnouncement = Announcement::latestActiveForAdmin();
        if ($activeAnnouncement && !empty($activeAnnouncement['created_at'])) {
            $activeAnnouncement['created_at_formatted'] = Carbon::parse($activeAnnouncement['created_at'])
                ->locale(app()->getLocale())
                ->translatedFormat('M d, Y');
        }
        $stats['activeAnnouncement'] = $activeAnnouncement;

        // Real system status (backed by cached SystemLoadMonitor metrics)
        $systemStatus = $monitor->getSystemLoadStatus();
        $quizzesPaused = $monitor->isQuizPaused();
        $stats['systemStatus'] = $systemStatus;
        $stats['quizzesPaused'] = $quizzesPaused;
        $stats['networkLabel'] = match (true) {
            $quizzesPaused => __('Quizzes Paused'),
            $systemStatus === SystemLoadMonitor::STATUS_CRITICAL => __('Critical Load'),
            $systemStatus === SystemLoadMonitor::STATUS_HIGH => __('High Load'),
            default => __('Stable'),
        };
        $stats['networkColorClass'] = match (true) {
            $quizzesPaused => 'text-amber-600 dark:text-amber-400',
            $systemStatus === SystemLoadMonitor::STATUS_CRITICAL => 'text-rose-600 dark:text-rose-400',
            $systemStatus === SystemLoadMonitor::STATUS_HIGH => 'text-amber-600 dark:text-amber-400',
            default => 'text-emerald-600 dark:text-emerald-400',
        };

        return view('admin.dashboard', $stats);
    }
}

