<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    public function teachers(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'period' => ['nullable', 'in:1m,3m,6m'],
            'sort'   => ['nullable', 'in:revenue_desc,revenue_asc,students_desc,name_asc'],
            'filter' => ['nullable', 'in:all,with_revenue,no_revenue'],
        ]);

        $search = trim((string) ($validated['search'] ?? ''));
        $period = $validated['period'] ?? '1m';
        $sort   = $validated['sort'] ?? 'revenue_desc';
        $filter = $validated['filter'] ?? 'all';

        $months = match ($period) {
            '3m' => 3,
            '6m' => 6,
            default => 1,
        };

        $now = Carbon::now();
        $startOfCurrentPeriod = $now->copy()->subMonthsNoOverflow($months - 1)->startOfMonth();
        $endOfCurrentPeriod   = $now->copy();

        // Fair comparison window matching same length & elapsed day-of-month
        $startOfLastPeriod = $startOfCurrentPeriod->copy()->subMonthsNoOverflow($months)->startOfMonth();
        $endOfLastMonthCap = $now->copy()->subMonthsNoOverflow($months)->endOfMonth();
        $samePointLastPeriod = $now->copy()->subMonthsNoOverflow($months);
        $endOfLastPeriod = $samePointLastPeriod->gt($endOfLastMonthCap) ? $endOfLastMonthCap : $samePointLastPeriod;

        $currStartStr = $startOfCurrentPeriod->toDateTimeString();
        $currEndStr   = $endOfCurrentPeriod->toDateTimeString();
        $lastStartStr = $startOfLastPeriod->toDateTimeString();
        $lastEndStr   = $endOfLastPeriod->toDateTimeString();

        // Cached platform-wide KPIs & monthly trend for this period (ONE key per period)
        $overviewCacheKey = "admin_teacher_analytics_overview:{$period}";
        $overview = Cache::remember($overviewCacheKey, now()->addMinutes(5), function () use (
            $months,
            $now,
            $currStartStr,
            $currEndStr,
            $lastStartStr,
            $lastEndStr
        ) {
            $sumPayments = fn (string $table, string $start, string $end): float => (float) DB::table($table)
                ->join('subjects', 'subjects.id', '=', "{$table}.subject_id")
                ->join('users', 'users.id', '=', 'subjects.user_id')
                ->where('users.role', 'teacher')
                ->whereBetween("{$table}.paid_at", [$start, $end])
                ->sum("{$table}.amount");

            $totalCurrRev = $sumPayments('student_payments', $currStartStr, $currEndStr)
                + $sumPayments('playlist_payments', $currStartStr, $currEndStr);
            $totalLastRev = $sumPayments('student_payments', $lastStartStr, $lastEndStr)
                + $sumPayments('playlist_payments', $lastStartStr, $lastEndStr);

            $revDeltaPct = $totalLastRev > 0
                ? (($totalCurrRev - $totalLastRev) / $totalLastRev) * 100
                : ($totalCurrRev > 0 ? null : 0.0);

            // Distinct teachers who generated > 0 revenue in current period
            $spActive = DB::table('student_payments')
                ->join('subjects', 'subjects.id', '=', 'student_payments.subject_id')
                ->whereBetween('student_payments.paid_at', [$currStartStr, $currEndStr])
                ->selectRaw('subjects.user_id as teacher_id');

            $ppActive = DB::table('playlist_payments')
                ->join('subjects', 'subjects.id', '=', 'playlist_payments.subject_id')
                ->whereBetween('playlist_payments.paid_at', [$currStartStr, $currEndStr])
                ->selectRaw('subjects.user_id as teacher_id');

            $teachersWithRevenue = DB::query()
                ->fromSub($spActive->union($ppActive), 'active_teachers')
                ->join('users', 'users.id', '=', 'active_teachers.teacher_id')
                ->where('users.role', 'teacher')
                ->count();

            // Monthly trend buckets (always 1, 3, or 6 buckets — safe cross-DB SQL via PHP range queries)
            $trend = [];
            $totalNewStudents = 0;
            for ($i = $months - 1; $i >= 0; $i--) {
                $bucketStart = $now->copy()->subMonthsNoOverflow($i)->startOfMonth();
                $bucketEnd   = $i === 0 ? $now->copy() : $bucketStart->copy()->endOfMonth();
                $bStartStr   = $bucketStart->toDateTimeString();
                $bEndStr     = $bucketEnd->toDateTimeString();

                $bucketRev = $sumPayments('student_payments', $bStartStr, $bEndStr)
                    + $sumPayments('playlist_payments', $bStartStr, $bEndStr);

                $bucketStudents = (int) DB::table('students')
                    ->join('users', 'users.id', '=', 'students.user_id')
                    ->where('users.role', 'teacher')
                    ->whereNull('students.deleted_at')
                    ->whereBetween('students.created_at', [$bStartStr, $bEndStr])
                    ->count();

                $totalNewStudents += $bucketStudents;

                $trend[] = [
                    'month_start' => $bucketStart->toIso8601String(),
                    'revenue'     => round($bucketRev, 2),
                    'students'    => $bucketStudents,
                ];
            }

            return [
                'total_current_revenue' => round($totalCurrRev, 2),
                'total_last_revenue'    => round($totalLastRev, 2),
                'revenue_diff'          => round($totalCurrRev - $totalLastRev, 2),
                'revenue_delta_pct'     => $revDeltaPct !== null ? round($revDeltaPct, 1) : null,
                'teachers_with_revenue' => (int) $teachersWithRevenue,
                'total_new_students'    => $totalNewStudents,
                'trend'                 => $trend,
            ];
        });

        // Format localized month labels outside cache so EN/AR switch works immediately
        $trendSeries = array_map(function (array $bucket) {
            return [
                'label'    => Carbon::parse($bucket['month_start'])->locale(app()->getLocale())->translatedFormat('M Y'),
                'revenue'  => $bucket['revenue'],
                'students' => $bucket['students'],
            ];
        }, $overview['trend']);

        // Pre-aggregate current period revenue & new students per teacher in SQL for accurate filtering & sorting
        $spCurrentSub = DB::table('student_payments')
            ->join('subjects', 'subjects.id', '=', 'student_payments.subject_id')
            ->whereBetween('student_payments.paid_at', [$currStartStr, $currEndStr])
            ->selectRaw('subjects.user_id as teacher_id, SUM(student_payments.amount) as total')
            ->groupBy('subjects.user_id');

        $ppCurrentSub = DB::table('playlist_payments')
            ->join('subjects', 'subjects.id', '=', 'playlist_payments.subject_id')
            ->whereBetween('playlist_payments.paid_at', [$currStartStr, $currEndStr])
            ->selectRaw('subjects.user_id as teacher_id, SUM(playlist_payments.amount) as total')
            ->groupBy('subjects.user_id');

        // Unified per-teacher student first-join date for sorting by student growth
        $ownedSortSub = DB::table('students')
            ->whereNull('deleted_at')
            ->selectRaw('user_id as teacher_id, id as student_id, created_at as joined_at');

        $enrolledSortSub = DB::table('student_subjects')
            ->join('subjects', 'subjects.id', '=', 'student_subjects.subject_id')
            ->join('students', 'students.id', '=', 'student_subjects.student_id')
            ->whereNull('students.deleted_at')
            ->selectRaw('subjects.user_id as teacher_id, student_subjects.student_id as student_id, student_subjects.created_at as joined_at');

        $firstJoinSortSub = DB::query()
            ->fromSub($ownedSortSub->unionAll($enrolledSortSub), 'all_ts_pairs')
            ->selectRaw('teacher_id, student_id, MIN(joined_at) as first_joined_at')
            ->groupBy('teacher_id', 'student_id');

        $newStudentsCurrSub = DB::query()
            ->fromSub($firstJoinSortSub, 'all_first_joins')
            ->whereBetween('first_joined_at', [$currStartStr, $currEndStr])
            ->selectRaw('teacher_id, COUNT(*) as total')
            ->groupBy('teacher_id');

        $query = User::query()
            ->where('users.role', 'teacher')
            ->leftJoinSub($spCurrentSub, 'sp_curr', fn ($join) => $join->on('sp_curr.teacher_id', '=', 'users.id'))
            ->leftJoinSub($ppCurrentSub, 'pp_curr', fn ($join) => $join->on('pp_curr.teacher_id', '=', 'users.id'))
            ->leftJoinSub($newStudentsCurrSub, 'ns_curr', fn ($join) => $join->on('ns_curr.teacher_id', '=', 'users.id'))
            ->select(['users.id', 'users.name', 'users.email'])
            ->selectRaw('(COALESCE(sp_curr.total, 0) + COALESCE(pp_curr.total, 0)) as sort_current_revenue')
            ->selectRaw('COALESCE(ns_curr.total, 0) as sort_new_students');

        if ($search !== '') {
            $safe = addcslashes($search, '%_\\');
            $query->where('users.name', 'like', "%{$safe}%");
        }

        if ($filter === 'with_revenue') {
            $query->whereRaw('(COALESCE(sp_curr.total, 0) + COALESCE(pp_curr.total, 0)) > 0');
        } elseif ($filter === 'no_revenue') {
            $query->whereRaw('(COALESCE(sp_curr.total, 0) + COALESCE(pp_curr.total, 0)) = 0');
        }

        match ($sort) {
            'revenue_asc'   => $query->orderBy('sort_current_revenue')->orderBy('users.name'),
            'students_desc' => $query->orderByDesc('sort_new_students')->orderByDesc('sort_current_revenue')->orderBy('users.name'),
            'name_asc'      => $query->orderBy('users.name'),
            default         => $query->orderByDesc('sort_current_revenue')->orderBy('users.name'),
        };

        $teachers = $query->paginate(15)->withQueryString();
        $teacherIds = $teachers->pluck('id')->all();

        $subjectToTeacher = [];
        $subjectIds = [];
        $taughtCounts = [];
        $newStudentsCurrent = [];
        $newStudentsLast = [];
        $revenueCurrent = [];
        $revenueLast = [];

        if (! empty($teacherIds)) {
            $subjects = DB::table('subjects')
                ->whereIn('user_id', $teacherIds)
                ->select(['id', 'user_id'])
                ->get();

            foreach ($subjects as $s) {
                $subjectToTeacher[(int) $s->id] = (int) $s->user_id;
                $subjectIds[] = (int) $s->id;
            }

            $ownedPairs = DB::table('students')
                ->whereIn('user_id', $teacherIds)
                ->whereNull('deleted_at')
                ->selectRaw('user_id as teacher_id, id as student_id, created_at as joined_at');

            $enrolledPairs = DB::table('student_subjects')
                ->join('subjects', 'subjects.id', '=', 'student_subjects.subject_id')
                ->join('students', 'students.id', '=', 'student_subjects.student_id')
                ->whereIn('subjects.user_id', $teacherIds)
                ->whereNull('students.deleted_at')
                ->selectRaw('subjects.user_id as teacher_id, student_subjects.student_id as student_id, student_subjects.created_at as joined_at');

            $firstJoinSub = DB::query()
                ->fromSub($ownedPairs->unionAll($enrolledPairs), 'teacher_student_pairs')
                ->selectRaw('teacher_id, student_id, MIN(joined_at) as first_joined_at')
                ->groupBy('teacher_id', 'student_id');

            $studentStatsRows = DB::query()
                ->fromSub($firstJoinSub, 'first_joins')
                ->selectRaw(
                    'teacher_id,
                    COUNT(*) as total_students,
                    SUM(CASE WHEN first_joined_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as current_count,
                    SUM(CASE WHEN first_joined_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as last_count',
                    [$currStartStr, $currEndStr, $lastStartStr, $lastEndStr]
                )
                ->groupBy('teacher_id')
                ->get();

            foreach ($studentStatsRows as $row) {
                $tid = (int) $row->teacher_id;
                $taughtCounts[$tid] = (int) $row->total_students;
                $newStudentsCurrent[$tid] = (int) $row->current_count;
                $newStudentsLast[$tid] = (int) $row->last_count;
            }

            if (! empty($subjectIds)) {
                $aggregatePayments = function (string $table) use (
                    $subjectIds,
                    $subjectToTeacher,
                    $currStartStr,
                    $currEndStr,
                    $lastStartStr,
                    $lastEndStr,
                    &$revenueCurrent,
                    &$revenueLast
                ): void {
                    $rows = DB::table($table)
                        ->whereIn('subject_id', $subjectIds)
                        ->where(function ($q) use ($currStartStr, $currEndStr, $lastStartStr, $lastEndStr) {
                            $q->whereBetween('paid_at', [$currStartStr, $currEndStr])
                                ->orWhereBetween('paid_at', [$lastStartStr, $lastEndStr]);
                        })
                        ->selectRaw(
                            'subject_id,
                            COALESCE(SUM(CASE WHEN paid_at BETWEEN ? AND ? THEN amount ELSE 0 END), 0) as current_sum,
                            COALESCE(SUM(CASE WHEN paid_at BETWEEN ? AND ? THEN amount ELSE 0 END), 0) as last_sum',
                            [$currStartStr, $currEndStr, $lastStartStr, $lastEndStr]
                        )
                        ->groupBy('subject_id')
                        ->get();

                    foreach ($rows as $row) {
                        $tid = $subjectToTeacher[(int) $row->subject_id] ?? null;
                        if ($tid === null) {
                            continue;
                        }
                        $revenueCurrent[$tid] = ($revenueCurrent[$tid] ?? 0.0) + (float) $row->current_sum;
                        $revenueLast[$tid] = ($revenueLast[$tid] ?? 0.0) + (float) $row->last_sum;
                    }
                };

                $aggregatePayments('student_payments');
                $aggregatePayments('playlist_payments');
            }
        }

        $teachers->getCollection()->transform(function (User $teacher) use (
            $taughtCounts,
            $newStudentsCurrent,
            $newStudentsLast,
            $revenueCurrent,
            $revenueLast
        ) {
            $tid = (int) $teacher->id;
            $currRev = (float) ($revenueCurrent[$tid] ?? 0.0);
            $lastRev = (float) ($revenueLast[$tid] ?? 0.0);
            $currStudents = (int) ($newStudentsCurrent[$tid] ?? 0);
            $lastStudents = (int) ($newStudentsLast[$tid] ?? 0);

            $teacher->students_count = (int) ($taughtCounts[$tid] ?? 0);
            $teacher->current_revenue = $currRev;
            $teacher->last_revenue = $lastRev;
            $teacher->new_students_current = $currStudents;
            $teacher->new_students_last = $lastStudents;

            $teacher->revenue_change = $lastRev > 0
                ? (($currRev - $lastRev) / $lastRev) * 100
                : ($currRev > 0 ? null : 0.0);

            $teacher->student_change = $lastStudents > 0
                ? (($currStudents - $lastStudents) / $lastStudents) * 100
                : ($currStudents > 0 ? null : 0.0);

            return $teacher;
        });

        $periodLabel = $startOfCurrentPeriod->translatedFormat('d M') . ' – ' . $endOfCurrentPeriod->translatedFormat('d M Y');
        $lastPeriodLabel = $startOfLastPeriod->translatedFormat('d M') . ' – ' . $endOfLastPeriod->translatedFormat('d M Y');

        return view('admin.analytics.teachers', compact(
            'teachers',
            'overview',
            'trendSeries',
            'search',
            'period',
            'sort',
            'filter',
            'periodLabel',
            'lastPeriodLabel'
        ));
    }
}
