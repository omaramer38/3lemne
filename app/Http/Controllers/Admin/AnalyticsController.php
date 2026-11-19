<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Student;
use App\Models\StudentPayment;
use App\Models\PlaylistPayment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    public function teachers(Request $request)
    {
        $now = Carbon::now();
        $startOfCurrentMonth = $now->copy()->startOfMonth();
        $endOfCurrentMonth = $now->copy()->endOfMonth();
        $startOfLastMonth = $now->copy()->subMonth()->startOfMonth();
        $endOfLastMonth = $now->copy()->subMonth()->endOfMonth();

        $query = User::where('role', 'teacher');

        if ($request->filled('search')) {
            $safe = addcslashes($request->search, '%_\\');
            $query->where('name', 'like', "%{$safe}%");
        }

        $teachers = $query->withCount('students')
            ->get()
            ->map(function ($teacher) use ($startOfCurrentMonth, $endOfCurrentMonth, $startOfLastMonth, $endOfLastMonth) {
                $subjectIds = $teacher->subjects()->pluck('id');

                // Revenue
                $teacher->current_revenue = StudentPayment::whereIn('subject_id', $subjectIds)
                    ->whereBetween('paid_at', [$startOfCurrentMonth, $endOfCurrentMonth])
                    ->sum('amount')
                    + PlaylistPayment::whereIn('subject_id', $subjectIds)
                        ->whereBetween('paid_at', [$startOfCurrentMonth, $endOfCurrentMonth])
                        ->sum('amount');

                $teacher->last_revenue = StudentPayment::whereIn('subject_id', $subjectIds)
                    ->whereBetween('paid_at', [$startOfLastMonth, $endOfLastMonth])
                    ->sum('amount')
                    + PlaylistPayment::whereIn('subject_id', $subjectIds)
                        ->whereBetween('paid_at', [$startOfLastMonth, $endOfLastMonth])
                        ->sum('amount');

                // Students growth
                $teacher->new_students_current = Student::where('user_id', $teacher->id)
                    ->whereBetween('created_at', [$startOfCurrentMonth, $endOfCurrentMonth])
                    ->count();

                $teacher->new_students_last = Student::where('user_id', $teacher->id)
                    ->whereBetween('created_at', [$startOfLastMonth, $endOfLastMonth])
                    ->count();

                // Calculations
                $teacher->revenue_change = $teacher->last_revenue > 0 
                    ? (($teacher->current_revenue - $teacher->last_revenue) / $teacher->last_revenue) * 100 
                    : ($teacher->current_revenue > 0 ? 100 : 0);

                $teacher->student_change = $teacher->new_students_last > 0 
                    ? (($teacher->new_students_current - $teacher->new_students_last) / $teacher->new_students_last) * 100 
                    : ($teacher->new_students_current > 0 ? 100 : 0);

                return $teacher;
            })
            ->sortByDesc('current_revenue');

        return view('admin.analytics.teachers', compact('teachers'));
    }
}
