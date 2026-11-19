<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Session;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Models\Announcement;
use App\Models\QuizAttempt;
use App\Models\Playlist;
use App\Models\VideoView;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class DashboardController extends Controller
{
    public function index()
    {
        $now           = Carbon::now();
        $startOfMonth  = $now->copy()->startOfMonth();

        // Heavy aggregate stats — cached for 5 minutes (acceptable staleness for a dashboard)
        $stats = Cache::remember('admin_dashboard_stats', now()->addMinutes(5), function () use ($startOfMonth) {
            return [
                'teachersCount'       => User::where('role', 'teacher')->count(),
                'subjectsCount'       => Subject::count(),
                'studentsCount'       => Student::count(),
                'sessionsCount'       => Session::count(),
                'plansCount'          => Plan::count(),
                'activePlansCount'    => Plan::where('status', 'active')->count(),
                'videoViewsCount'     => VideoView::count(),
                'playlistsCount'      => Playlist::count(),
                'newTeachersThisMonth' => User::where('role', 'teacher')
                    ->where('created_at', '>=', $startOfMonth)
                    ->count(),
            ];
        });

        // Real-time data — cannot be cached
        $stats['liveStudentsCount']  = QuizAttempt::live()->count();
        $stats['recentTeachers']     = User::where('role', 'teacher')
            ->with('plan')
            ->latest()
            ->take(5)
            ->get();
        $stats['activeAnnouncement'] = Announcement::where('is_active', true)->first();
        $stats['totalAnnouncements'] = Announcement::count();

        return view('admin.dashboard', $stats);
    }
}

