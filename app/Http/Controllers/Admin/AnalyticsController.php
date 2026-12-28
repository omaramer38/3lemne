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

        $query = User::query()
            ->where('role', 'teacher')
            ->select(['id', 'name', 'email']);

        if ($search !== '') {
            $safe = addcslashes($search, '%_\\');
            $query->where('name', 'like', "%{$safe}%");
        }

        // Paginate teachers first to keep memory & query work strictly bounded
        $teachers = $query->orderBy('name')->paginate(15)->withQueryString();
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

            // 2. Batch-count distinct taught students (owned OR enrolled via student_subjects)
            $ownedPairs = DB::table('students')
                ->whereIn('user_id', $teacherIds)
                ->whereNull('deleted_at')
                ->selectRaw('user_id as teacher_id, id as student_id');

            $enrolledPairs = DB::table('student_subjects')
                ->join('subjects', 'subjects.id', '=', 'student_subjects.subject_id')
                ->join('students', 'students.id', '=', 'student_subjects.student_id')
                ->whereIn('subjects.user_id', $teacherIds)
                ->whereNull('students.deleted_at')
                ->selectRaw('subjects.user_id as teacher_id, student_subjects.student_id as student_id');

            $taughtRows = DB::query()
                ->fromSub($ownedPairs->union($enrolledPairs), 'teacher_student_pairs')
                ->selectRaw('teacher_id, COUNT(DISTINCT student_id) as total_students')
                ->groupBy('teacher_id')
                ->get();

            foreach ($taughtRows as $row) {
                $taughtCounts[(int) $row->teacher_id] = (int) $row->total_students;
            }

            // 3. Batch-count new owned students for current MTD vs same period last month
            $studentGrowthRows = DB::table('students')
                ->whereIn('user_id', $teacherIds)
                ->whereNull('deleted_at')
                ->where(function ($q) use ($startOfLastMonth, $endOfLastPeriod, $startOfCurrentMonth, $endOfCurrentPeriod) {
                    $q->whereBetween('created_at', [$startOfCurrentMonth, $endOfCurrentPeriod])
                        ->orWhereBetween('created_at', [$startOfLastMonth, $endOfLastPeriod]);
                })
                ->selectRaw(
                    'user_id,
                    SUM(CASE WHEN created_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as current_count,
                    SUM(CASE WHEN created_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as last_count',
                    [
                        $startOfCurrentMonth->toDateTimeString(),
                        $endOfCurrentPeriod->toDateTimeString(),
                        $startOfLastMonth->toDateTimeString(),
                        $endOfLastPeriod->toDateTimeString(),
                    ]
                )
                ->groupBy('user_id')
                ->get();

            foreach ($studentGrowthRows as $row) {
                $newStudentsCurrent[(int) $row->user_id] = (int) $row->current_count;
                $newStudentsLast[(int) $row->user_id] = (int) $row->last_count;
            }

            // 4 & 5. Batch-sum revenue across student_payments and playlist_payments
            if (! empty($subjectIds)) {
                $aggregatePayments = function (string $table) use (
                    $subjectIds,
                    $subjectToTeacher,
                    $startOfCurrentMonth,
                    $endOfCurrentPeriod,
                    $startOfLastMonth,
                    $endOfLastPeriod,
                    &$revenueCurrent,
                    &$revenueLast
                ): void {
                    $rows = DB::table($table)
                        ->whereIn('subject_id', $subjectIds)
                        ->where(function ($q) use ($startOfLastMonth, $endOfLastPeriod, $startOfCurrentMonth, $endOfCurrentPeriod) {
                            $q->whereBetween('paid_at', [$startOfCurrentMonth, $endOfCurrentPeriod])
                                ->orWhereBetween('paid_at', [$startOfLastMonth, $endOfLastPeriod]);
                        })
                        ->selectRaw(
                            'subject_id,
                            COALESCE(SUM(CASE WHEN paid_at BETWEEN ? AND ? THEN amount ELSE 0 END), 0) as current_sum,
                            COALESCE(SUM(CASE WHEN paid_at BETWEEN ? AND ? THEN amount ELSE 0 END), 0) as last_sum',
                            [
                                $startOfCurrentMonth->toDateTimeString(),
                                $endOfCurrentPeriod->toDateTimeString(),
                                $startOfLastMonth->toDateTimeString(),
                                $endOfLastPeriod->toDateTimeString(),
                            ]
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
