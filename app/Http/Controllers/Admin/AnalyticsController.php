<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    public function teachers(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $search = trim((string) ($validated['search'] ?? ''));

        $now = Carbon::now();
        $startOfCurrentMonth = $now->copy()->startOfMonth();
        $endOfCurrentPeriod = $now->copy();

        // Fair month-to-date vs same day/time of previous month (safe at month boundaries)
        $startOfLastMonth = $now->copy()->subMonthNoOverflow()->startOfMonth();
        $endOfLastMonth = $startOfLastMonth->copy()->endOfMonth();
        $samePointLastMonth = $now->copy()->subMonthNoOverflow();
        $endOfLastPeriod = $samePointLastMonth->gt($endOfLastMonth) ? $endOfLastMonth : $samePointLastMonth;

        $currStartStr = $startOfCurrentMonth->toDateTimeString();
        $currEndStr = $endOfCurrentPeriod->toDateTimeString();
        $lastStartStr = $startOfLastMonth->toDateTimeString();
        $lastEndStr = $endOfLastPeriod->toDateTimeString();

        // Pre-aggregate current MTD revenue per teacher in SQL so we can paginate sorted by highest revenue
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

        $query = User::query()
            ->where('users.role', 'teacher')
            ->leftJoinSub($spCurrentSub, 'sp_curr', fn ($join) => $join->on('sp_curr.teacher_id', '=', 'users.id'))
            ->leftJoinSub($ppCurrentSub, 'pp_curr', fn ($join) => $join->on('pp_curr.teacher_id', '=', 'users.id'))
            ->select(['users.id', 'users.name', 'users.email'])
            ->selectRaw('(COALESCE(sp_curr.total, 0) + COALESCE(pp_curr.total, 0)) as sort_current_revenue');

        if ($search !== '') {
            $safe = addcslashes($search, '%_\\');
            $query->where('users.name', 'like', "%{$safe}%");
        }

        // Paginate sorted by current MTD revenue DESC (tie-break by name ASC)
        $teachers = $query
            ->orderByDesc('sort_current_revenue')
            ->orderBy('users.name')
            ->paginate(15)
            ->withQueryString();

        $teacherIds = $teachers->pluck('id')->all();

        $subjectToTeacher = [];
        $subjectIds = [];
        $taughtCounts = [];
        $newStudentsCurrent = [];
        $newStudentsLast = [];
        $revenueCurrent = [];
        $revenueLast = [];

        if (! empty($teacherIds)) {
            // 1. Batch-load subject ownership for paginated teachers
            $subjects = DB::table('subjects')
                ->whereIn('user_id', $teacherIds)
                ->select(['id', 'user_id'])
                ->get();

            foreach ($subjects as $s) {
                $subjectToTeacher[(int) $s->id] = (int) $s->user_id;
                $subjectIds[] = (int) $s->id;
            }

            // 2. Unified per-teacher student first-join date (owned OR enrolled via student_subjects)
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

            // Deduplicate each (teacher_id, student_id) pair by their earliest join timestamp
            $firstJoinSub = DB::query()
                ->fromSub($ownedPairs->unionAll($enrolledPairs), 'teacher_student_pairs')
                ->selectRaw('teacher_id, student_id, MIN(joined_at) as first_joined_at')
                ->groupBy('teacher_id', 'student_id');

            // Compute total taught students AND new students (MTD vs same period last month) in ONE SQL query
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

            // 3 & 4. Batch-sum revenue across student_payments and playlist_payments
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

            // Undefined percentage when previous period is 0 and current > 0 -> null ("New")
            $teacher->revenue_change = $lastRev > 0
                ? (($currRev - $lastRev) / $lastRev) * 100
                : ($currRev > 0 ? null : 0.0);

            $teacher->student_change = $lastStudents > 0
                ? (($currStudents - $lastStudents) / $lastStudents) * 100
                : ($currStudents > 0 ? null : 0.0);

            return $teacher;
        });

        $periodLabel = $startOfCurrentMonth->translatedFormat('d M') . ' – ' . $endOfCurrentPeriod->translatedFormat('d M Y');
        $lastPeriodLabel = $startOfLastMonth->translatedFormat('d M') . ' – ' . $endOfLastPeriod->translatedFormat('d M Y');

        return view('admin.analytics.teachers', compact('teachers', 'search', 'periodLabel', 'lastPeriodLabel'));
    }
}
