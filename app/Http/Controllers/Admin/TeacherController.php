<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TeacherController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search'  => ['nullable', 'string', 'max:100'],
            'plan_id' => ['nullable', 'integer'],
            'status'  => ['nullable', Rule::in(['active', 'inactive', 'incomplete', 'suspended', 'expiring_soon', 'expired'])],
        ]);

        $search = trim((string) ($validated['search'] ?? ''));
        $planId = $validated['plan_id'] ?? null;
        $status = $validated['status'] ?? null;

        $now = Carbon::now();
        $nowStr = $now->toDateTimeString();
        $soonStr = $now->copy()->addDays(7)->toDateTimeString();
        $monthStartStr = $now->copy()->startOfMonth()->toDateTimeString();

        // Cached 4-card directory overview (ONE shared cache key, invalidated on teacher writes)
        $overview = Cache::remember('admin_teachers_directory_overview', now()->addMinutes(5), function () use ($nowStr, $soonStr) {
            $statusAgg = User::query()
                ->where('role', 'teacher')
                ->selectRaw(
                    "COUNT(*) as total_count,
                    COALESCE(SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END), 0) as active_count,
                    COALESCE(SUM(CASE WHEN status = 'suspended' THEN 1 ELSE 0 END), 0) as suspended_count"
                )
                ->first();

            $expiringSoonCount = DB::table('subscriptions')
                ->join('users', 'users.id', '=', 'subscriptions.user_id')
                ->where('users.role', 'teacher')
                ->where('subscriptions.status', 'paid')
                ->whereNull('subscriptions.deleted_at')
                ->whereBetween('subscriptions.ended_at', [$nowStr, $soonStr])
                ->distinct('subscriptions.user_id')
                ->count('subscriptions.user_id');

            return [
                'total'         => (int) ($statusAgg->total_count ?? 0),
                'active'        => (int) ($statusAgg->active_count ?? 0),
                'suspended'     => (int) ($statusAgg->suspended_count ?? 0),
                'expiring_soon' => (int) $expiringSoonCount,
            ];
        });

        $query = User::query()
            ->where('role', 'teacher')
            ->select(['id', 'name', 'email', 'phone', 'status', 'plan_id', 'max_students_override', 'created_at'])
            ->with('plan:id,name,max_students');

        if ($search !== '') {
            $safe = addcslashes($search, '%_\\');
            $query->where(function ($q) use ($safe) {
                $q->where('name', 'like', "%{$safe}%")
                    ->orWhere('email', 'like', "%{$safe}%")
                    ->orWhere('phone', 'like', "%{$safe}%");
            });
        }

        if ($planId) {
            $query->where('plan_id', $planId);
        }

        if ($status === 'incomplete') {
            $query->where('status', 'inactive')
                ->whereNotExists(function ($subQuery) {
                    $subQuery->select(DB::raw(1))
                        ->from('subscriptions')
                        ->whereColumn('subscriptions.user_id', 'users.id')
                        ->where('subscriptions.status', 'paid')
                        ->whereNull('subscriptions.deleted_at');
                });
        } elseif ($status === 'expiring_soon') {
            $query->whereExists(function ($subQuery) use ($nowStr, $soonStr) {
                $subQuery->select(DB::raw(1))
                    ->from('subscriptions')
                    ->whereColumn('subscriptions.user_id', 'users.id')
                    ->where('subscriptions.status', 'paid')
                    ->whereNull('subscriptions.deleted_at')
                    ->whereBetween('subscriptions.ended_at', [$nowStr, $soonStr]);
            });
        } elseif ($status === 'expired') {
            $query->whereExists(function ($subQuery) use ($nowStr) {
                $subQuery->select(DB::raw(1))
                    ->from('subscriptions')
                    ->whereColumn('subscriptions.user_id', 'users.id')
                    ->where('subscriptions.status', 'paid')
                    ->whereNull('subscriptions.deleted_at')
                    ->where('subscriptions.ended_at', '<', $nowStr);
            })->whereNotExists(function ($subQuery) use ($nowStr) {
                $subQuery->select(DB::raw(1))
                    ->from('subscriptions')
                    ->whereColumn('subscriptions.user_id', 'users.id')
                    ->where('subscriptions.status', 'paid')
                    ->whereNull('subscriptions.deleted_at')
                    ->where('subscriptions.ended_at', '>=', $nowStr);
            });
        } elseif ($status !== null) {
            $query->where('status', $status);
        } elseif ($search === '') {
            // Default: hide inactive teachers who never completed a paid subscription
            $query->where(function ($q) {
                $q->where('status', '!=', 'inactive')
                    ->orWhereExists(function ($subQuery) {
                        $subQuery->select(DB::raw(1))
                            ->from('subscriptions')
                            ->whereColumn('subscriptions.user_id', 'users.id')
                            ->where('subscriptions.status', 'paid')
                            ->whereNull('subscriptions.deleted_at');
                    });
            });
        }

        $teachers = $query->latest()->paginate(15)->withQueryString();
        $teacherIds = $teachers->pluck('id')->all();

        $taughtCounts = [];
        $playlistCounts = [];
        $revenueByTeacher = [];
        $expiryByTeacher = [];

        if (! empty($teacherIds)) {
            // 1. Distinct taught students (owned OR enrolled via student_subjects, excluding soft-deleted)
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
                ->selectRaw('teacher_id, COUNT(DISTINCT student_id) as total')
                ->groupBy('teacher_id')
                ->get();

            foreach ($taughtRows as $row) {
                $taughtCounts[(int) $row->teacher_id] = (int) $row->total;
            }

            // 2. Playlists count per teacher
            $playlistRows = DB::table('playlists')
                ->join('subjects', 'subjects.id', '=', 'playlists.subject_id')
                ->whereIn('subjects.user_id', $teacherIds)
                ->selectRaw('subjects.user_id as teacher_id, COUNT(*) as total')
                ->groupBy('subjects.user_id')
                ->get();

            foreach ($playlistRows as $row) {
                $playlistCounts[(int) $row->teacher_id] = (int) $row->total;
            }

            // 3. Current month revenue (cross-DB safe, using PHP Carbon startOfMonth)
            $sumMonth = function (string $table) use ($teacherIds, $monthStartStr, &$revenueByTeacher): void {
                $rows = DB::table($table)
                    ->join('subjects', 'subjects.id', '=', "{$table}.subject_id")
                    ->whereIn('subjects.user_id', $teacherIds)
                    ->where("{$table}.paid_at", '>=', $monthStartStr)
                    ->selectRaw("subjects.user_id as teacher_id, COALESCE(SUM({$table}.amount), 0) as total")
                    ->groupBy('subjects.user_id')
                    ->get();

                foreach ($rows as $row) {
                    $tid = (int) $row->teacher_id;
                    $revenueByTeacher[$tid] = ($revenueByTeacher[$tid] ?? 0.0) + (float) $row->total;
                }
            };

            $sumMonth('student_payments');
            $sumMonth('playlist_payments');

            // 4. Latest paid subscription expiry per teacher
            $expiryRows = DB::table('subscriptions')
                ->whereIn('user_id', $teacherIds)
                ->where('status', 'paid')
                ->whereNull('deleted_at')
                ->selectRaw('user_id as teacher_id, MAX(ended_at) as expires_at')
                ->groupBy('user_id')
                ->get();

            foreach ($expiryRows as $row) {
                $expiryByTeacher[(int) $row->teacher_id] = $row->expires_at;
            }
        }

        $teachers->getCollection()->transform(function (User $teacher) use (
            $taughtCounts,
            $playlistCounts,
            $revenueByTeacher,
            $expiryByTeacher
        ) {
            $tid = (int) $teacher->id;
            $teacher->total_students_count = (int) ($taughtCounts[$tid] ?? 0);
            $teacher->total_playlists_count = (int) ($playlistCounts[$tid] ?? 0);
            $teacher->current_month_revenue = (float) ($revenueByTeacher[$tid] ?? 0.0);
            $teacher->subscription_expires_at = $expiryByTeacher[$tid] ?? null;
            $teacher->student_limit = $teacher->max_students_override !== null
                ? (int) $teacher->max_students_override
                : (int) ($teacher->plan?->max_students ?? 0);

            return $teacher;
        });

        $plans = Plan::orderBy('name')->get(['id', 'name']);

        return view('admin.teachers.index', compact('teachers', 'plans', 'overview', 'search', 'planId', 'status'));
    }

    public function create()
    {
        return view('admin.teachers.create', [
            'teacher' => new User(['role' => 'teacher', 'status' => 'active']),
            'plans' => Plan::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30', 'unique:users,phone'],
            'address' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(['active', 'inactive', 'suspended'])],
            'plan_id' => ['nullable', 'exists:plans,id'],
            'subscription_duration_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'subscription_amount' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'max_students_override' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $teacher = User::create([
            ...$validated,
            'role' => 'teacher',
        ]);

        if ($teacher->plan_id) {
            $duration = (int) ($validated['subscription_duration_days'] ?? 30);
            $expiry = now()->addDays($duration);

            $teacher->subscriptions()->create([
                'plan_id' => $teacher->plan_id,
                'status' => 'paid',
                'started_at' => now(),
                'ended_at' => $expiry,
                'method' => 'manual',
                'gateway' => 'admin',
                'amount' => (int) ($validated['subscription_amount'] ?? 0),
                'original_amount' => (int) ($validated['subscription_amount'] ?? 0),
                'reference' => 'MANUAL-' . uniqid(),
            ]);
        }

        $this->forgetDirectoryCaches();

        return redirect()->route('admin.teachers.index')
            ->with('success', 'Teacher created successfully.');
    }

    public function edit(User $teacher)
    {
        abort_unless($teacher->role === 'teacher', 404);

        $subscription = $teacher->subscriptions()->where('status', 'paid')->latest()->first();

        return view('admin.teachers.create', [
            'teacher' => $teacher,
            'subscription' => $subscription,
            'plans' => Plan::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, User $teacher)
    {
        abort_unless($teacher->role === 'teacher', 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($teacher->id)],
            'phone' => ['nullable', 'string', 'max:30', Rule::unique('users', 'phone')->ignore($teacher->id)],
            'address' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(['active', 'inactive', 'suspended'])],
            'plan_id' => ['nullable', 'exists:plans,id'],
            'subscription_duration_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'subscription_amount' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'max_students_override' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        if (blank($validated['password'] ?? null)) {
            unset($validated['password']);
        }

        $previousPlanId = $teacher->plan_id;
        $teacher->update($validated);

        // Only create/update subscription when plan changed, duration/amount explicitly provided,
        // or the teacher has no paid subscription yet. Never wipe existing paid dates/amounts!
        if ($teacher->plan_id) {
            $existingSubscription = $teacher->subscriptions()
                ->where('status', 'paid')
                ->latest('ended_at')
                ->first();

            $planChanged = (int) $previousPlanId !== (int) $teacher->plan_id;
            $durationProvided = filled($validated['subscription_duration_days'] ?? null);
            $amountProvided = isset($validated['subscription_amount']) && $validated['subscription_amount'] !== null && $validated['subscription_amount'] !== '';

            if (! $existingSubscription || $planChanged || $durationProvided || $amountProvided) {
                $duration = $durationProvided
                    ? (int) $validated['subscription_duration_days']
                    : 30;
                $amount = $amountProvided
                    ? (int) $validated['subscription_amount']
                    : (int) ($existingSubscription?->amount ?? 0);

                if ($existingSubscription && ! $planChanged && ! $durationProvided) {
                    $existingSubscription->update([
                        'amount' => $amount,
                        'original_amount' => $amount,
                    ]);
                } else {
                    $teacher->subscriptions()->create([
                        'plan_id' => $teacher->plan_id,
                        'status' => 'paid',
                        'started_at' => now(),
                        'ended_at' => now()->addDays($duration),
                        'method' => 'manual',
                        'gateway' => 'admin',
                        'amount' => $amount,
                        'original_amount' => $amount,
                        'reference' => 'MANUAL-' . uniqid(),
                    ]);
                }
            }
        }

        $this->forgetDirectoryCaches();

        return redirect()->route('admin.teachers.index')
            ->with('success', 'Teacher updated successfully.');
    }

    public function toggleStatus(User $teacher)
    {
        abort_unless($teacher->role === 'teacher', 404);

        $newStatus = $teacher->status === 'active' ? 'suspended' : 'active';
        $teacher->update(['status' => $newStatus]);

        $this->forgetDirectoryCaches();

        return back()->with('success', $newStatus === 'active'
            ? __('Teacher activated successfully.')
            : __('Teacher suspended successfully.'));
    }

    public function destroy(User $teacher)
    {
        abort_unless($teacher->role === 'teacher', 404);

        DB::transaction(function () use ($teacher) {
            foreach ($teacher->subjects as $subject) {
                $materialIds = $subject->materials()->pluck('id');
                if ($materialIds->isNotEmpty()) {
                    DB::table('video_views')->whereIn('material_id', $materialIds)->delete();
                }

                $subject->materials()->delete();

                foreach ($subject->playlists as $playlist) {
                    $playlist->students()->detach();
                    $playlist->delete();
                }

                foreach ($subject->quizzes()->withTrashed()->get() as $quiz) {
                    $attemptIds = $quiz->attempts()->pluck('id');
                    if ($attemptIds->isNotEmpty()) {
                        DB::table('quiz_responses')->whereIn('quiz_attempt_id', $attemptIds)->delete();
                    }
                    $quiz->attempts()->delete();
                    $quiz->groups()->detach();
                    $questionIds = $quiz->questions()->pluck('id');
                    if ($questionIds->isNotEmpty()) {
                        DB::table('quiz_options')->whereIn('quiz_question_id', $questionIds)->delete();
                    }
                    $quiz->questions()->delete();
                    $quiz->forceDelete();
                }

                $subject->sessions()->delete();
                $subject->students()->detach();
                $subject->groups()->delete();
                $subject->payments()->delete();
                $subject->delete();
            }

            $teacher->students()->whereDoesntHave('subjects')->delete();
            $teacher->subscriptions()->delete();
            $teacher->delete();
        });

        $this->forgetDirectoryCaches();

        return redirect()->route('admin.teachers.index')
            ->with('success', 'Teacher and all related data deleted successfully.');
    }

    public function updateLocale(Request $request, User $user)
    {
        abort_unless($user->role === 'teacher', 404);

        $validated = $request->validate([
            'locale' => 'required|in:en,ar',
        ]);

        $user->update(['locale' => $validated['locale']]);

        return back()->with('success', "Language updated for {$user->name}");
    }

    private function forgetDirectoryCaches(): void
    {
        Cache::forget('admin_teachers_directory_overview');
        Cache::forget('admin_dashboard_stats');
    }
}
