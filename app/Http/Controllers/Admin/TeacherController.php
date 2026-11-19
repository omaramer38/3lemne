<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TeacherController extends Controller
{
    public function index(Request $request)
    {
        $query = User::where('role', 'teacher')
            ->with(['plan', 'subjects'])
            ->withCount('subjects')
            ->selectRaw('users.*,
                (SELECT COUNT(*) FROM subjects s
                    JOIN student_subjects ss ON ss.subject_id = s.id
                    WHERE s.user_id = users.id) as total_students_count,
                (SELECT COUNT(*) FROM subjects s5
                    JOIN playlists p ON p.subject_id = s5.id
                    WHERE s5.user_id = users.id) as total_playlists_count,
                (SELECT COUNT(DISTINCT student_id) FROM playlist_student ps
                    JOIN playlists p2 ON ps.playlist_id = p2.id
                    JOIN subjects s6 ON p2.subject_id = s6.id
                    WHERE s6.user_id = users.id) as playlist_students_count,
                (SELECT COUNT(*) FROM subjects s2
                    JOIN materiales m ON m.subject_id = s2.id
                    WHERE s2.user_id = users.id) as total_materials_count,
                (COALESCE((SELECT SUM(amount) FROM student_payments sp
                    JOIN subjects s3 ON sp.subject_id = s3.id
                    WHERE s3.user_id = users.id 
                    AND sp.paid_at >= DATE_FORMAT(NOW() , "%Y-%m-01")), 0)
                + COALESCE((SELECT SUM(amount) FROM playlist_payments pp
                    JOIN subjects s7 ON pp.subject_id = s7.id
                    WHERE s7.user_id = users.id
                    AND pp.paid_at >= DATE_FORMAT(NOW() , "%Y-%m-01")), 0)) as current_month_revenue,
                (COALESCE((SELECT SUM(amount) FROM student_payments sp2
                    JOIN subjects s4 ON sp2.subject_id = s4.id
                    WHERE s4.user_id = users.id 
                    AND sp2.paid_at >= DATE_FORMAT(DATE_SUB(NOW(), INTERVAL 1 MONTH) , "%Y-%m-01")
                    AND sp2.paid_at < DATE_FORMAT(NOW() , "%Y-%m-01")), 0)
                + COALESCE((SELECT SUM(amount) FROM playlist_payments pp2
                    JOIN subjects s8 ON pp2.subject_id = s8.id
                    WHERE s8.user_id = users.id
                    AND pp2.paid_at >= DATE_FORMAT(DATE_SUB(NOW(), INTERVAL 1 MONTH) , "%Y-%m-01")
                    AND pp2.paid_at < DATE_FORMAT(NOW() , "%Y-%m-01")), 0)) as last_month_revenue,
                (SELECT ended_at FROM subscriptions sub
                    WHERE sub.user_id = users.id AND sub.status = "paid"
                    ORDER BY sub.ended_at DESC LIMIT 1) as subscription_expires_at
            ');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%$search%")
                  ->orWhere('email', 'like', "%$search%")
                  ->orWhere('phone', 'like', "%$search%");
            });
        }

        if ($request->filled('plan_id')) {
            $query->where('plan_id', $request->plan_id);
        }

        if ($request->filled('status')) {
            if ($request->status === 'incomplete') {
                $query->where('status', 'inactive')
                    ->whereNotExists(function ($subQuery) {
                        $subQuery->select(DB::raw(1))
                            ->from('subscriptions')
                            ->whereColumn('subscriptions.user_id', 'users.id')
                            ->where('subscriptions.status', 'paid');
                    });
            } else {
                $query->where('status', $request->status);
            }
        } else {
            // Default behavior: Hide inactive teachers who have never had a paid subscription
            // unless specifically searched for or filtered.
            if (!$request->filled('search')) {
                $query->where(function($q) {
                    $q->where('status', '!=', 'inactive')
                      ->orWhereExists(function ($subQuery) {
                          $subQuery->select(DB::raw(1))
                              ->from('subscriptions')
                              ->whereColumn('subscriptions.user_id', 'users.id')
                              ->where('subscriptions.status', 'paid');
                      });
                });
            }
        }

        $teachers = $query->latest()->paginate(15)->withQueryString();
        $plans = Plan::orderBy('name')->get();

        return view('admin.teachers.index', compact('teachers', 'plans'));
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
            'subscription_duration_days' => ['nullable', 'integer', 'min:1'],
            'subscription_amount' => ['nullable', 'integer', 'min:0'],
            'max_students_override' => ['nullable', 'integer', 'min:0'],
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
            'subscription_duration_days' => ['nullable', 'integer', 'min:1'],
            'subscription_amount' => ['nullable', 'integer', 'min:0'],
            'max_students_override' => ['nullable', 'integer', 'min:0'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        if (blank($validated['password'] ?? null)) {
            unset($validated['password']);
        }

        $teacher->update($validated);

        if ($teacher->plan_id) {
            $duration = (int) ($validated['subscription_duration_days'] ?? 30);
            $expiry = now()->addDays($duration);

            // Ensure there is a "paid" subscription record for the middleware to pass
            $teacher->subscriptions()->updateOrCreate(
                ['status' => 'paid'],
                [
                    'plan_id' => $teacher->plan_id,
                    'started_at' => now(),
                    'ended_at' => $expiry,
                    'method' => 'manual',
                    'gateway' => 'admin',
                    'amount' => (int) ($validated['subscription_amount'] ?? 0),
                    'original_amount' => (int) ($validated['subscription_amount'] ?? 0),
                    'reference' => 'MANUAL-' . uniqid(),
                ]
            );
        }

        return redirect()->route('admin.teachers.index')
            ->with('success', 'Teacher updated successfully.');
    }

    public function destroy(User $teacher)
    {
        abort_unless($teacher->role === 'teacher', 404);

        \Illuminate\Support\Facades\DB::transaction(function () use ($teacher) {
            // Delete all related data to avoid foreign key constraint errors
            foreach ($teacher->subjects as $subject) {
                // Delete video views for materials in this subject
                $materialIds = $subject->materials()->pluck('id');
                \Illuminate\Support\Facades\DB::table('video_views')
                    ->whereIn('material_id', $materialIds)->delete();

                // Delete materials (files) for each subject
                $subject->materials()->delete();

                // Delete playlists and pivot data
                foreach ($subject->playlists as $playlist) {
                    $playlist->students()->detach();
                    $playlist->delete();
                }

                // Delete quizzes and their questions/attempts
                foreach ($subject->quizzes()->withTrashed()->get() as $quiz) {
                    // Delete quiz responses for each attempt
                    $attemptIds = $quiz->attempts()->pluck('id');
                    \Illuminate\Support\Facades\DB::table('quiz_responses')
                        ->whereIn('quiz_attempt_id', $attemptIds)->delete();
                    // Delete attempts
                    $quiz->attempts()->delete();
                    // Detach quiz-group pivot
                    $quiz->groups()->detach();
                    // Delete questions and their options
                    $questionIds = $quiz->questions()->pluck('id');
                    \Illuminate\Support\Facades\DB::table('quiz_options')
                        ->whereIn('quiz_question_id', $questionIds)->delete();
                    $quiz->questions()->delete();
                    // Force delete quiz (bypasses SoftDeletes)
                    $quiz->forceDelete();
                }

                // Delete sessions
                $subject->sessions()->delete();
                // Detach students from subject
                $subject->students()->detach();
                // Delete groups
                $subject->groups()->delete();
                // Delete student payments
                $subject->payments()->delete();
                // Delete the subject itself
                $subject->delete();
            }
            // Delete only standalone students who are not enrolled in any other subjects
            $teacher->students()->whereDoesntHave('subjects')->delete();
            // Delete subscriptions
            $teacher->subscriptions()->delete();
            // Finally delete the teacher user
            $teacher->delete();
        });

        return redirect()->route('admin.teachers.index')
            ->with('success', 'Teacher and all related data deleted successfully.');
    }

    public function updateLocale(Request $request, User $user)
    {
        $validated = $request->validate([
            'locale' => 'required|in:en,ar'
        ]);

        $user->update(['locale' => $validated['locale']]);

        return back()->with('success', "Language updated for {$user->name}");
    }
}
