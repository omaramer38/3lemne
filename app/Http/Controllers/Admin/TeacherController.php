<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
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

            $expiringSoonCount = DB::query()
                ->fromSub(
                    DB::table('subscriptions')
                        ->join('users', 'users.id', '=', 'subscriptions.user_id')
                        ->where('users.role', 'teacher')
                        ->where('subscriptions.status', 'paid')
                        ->whereNull('subscriptions.deleted_at')
                        ->selectRaw('subscriptions.user_id, MAX(subscriptions.ended_at) as max_ended_at')
                        ->groupBy('subscriptions.user_id')
                        ->havingRaw('MAX(subscriptions.ended_at) BETWEEN ? AND ?', [$nowStr, $soonStr]),
                    'expiring_teachers'
                )
                ->count();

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
            $expiringIdsSub = DB::table('subscriptions')
                ->where('status', 'paid')
                ->whereNull('deleted_at')
                ->selectRaw('user_id, MAX(ended_at) as max_ended_at')
                ->groupBy('user_id')
                ->havingRaw('MAX(ended_at) BETWEEN ? AND ?', [$nowStr, $soonStr]);

            $query->whereIn('users.id', DB::query()->fromSub($expiringIdsSub, 'exp_ids')->select('user_id'));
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

            // 3. Current month revenue up to NOW (cross-DB safe, excludes future-dated payments)
            $sumMonth = function (string $table) use ($teacherIds, $monthStartStr, $nowStr, &$revenueByTeacher): void {
                $rows = DB::table($table)
                    ->join('subjects', 'subjects.id', '=', "{$table}.subject_id")
                    ->whereIn('subjects.user_id', $teacherIds)
                    ->whereBetween("{$table}.paid_at", [$monthStartStr, $nowStr])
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

        $plans = Cache::remember(
            'admin:plans_filter_list',
            300,
            fn () => Plan::orderBy('name')->get(['id', 'name'])
        );

        return view('admin.teachers.index', compact('teachers', 'plans', 'overview', 'search', 'planId', 'status'));
    }

    public function show(User $teacher)
    {
        abort_unless($teacher->role === 'teacher', 404);

        $teacher->load('plan:id,name,max_students,storage_limit_mb,has_protected_video,video_storage_gb,video_bandwidth_gb');

        $subjects = $teacher->subjects()
            ->select(['id', 'user_id', 'name', 'created_at'])
            ->withCount([
                'students',
                'quizzes',
                'quizzes as inactive_quizzes_count' => fn ($q) => $q->where('is_active', false),
                'materials',
                'materials as inactive_materials_count' => fn ($q) => $q->where('is_active', false),
                'playlists',
            ])
            ->withSum('payments as subject_revenue', 'amount')
            ->withSum('playlistPayments as playlist_revenue', 'amount')
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString();

        $subjects->getCollection()->transform(function ($subject) {
            $subject->total_revenue = (float) ($subject->subject_revenue ?? 0) + (float) ($subject->playlist_revenue ?? 0);

            return $subject;
        });

        // Unique students across created students + enrolled subject students via SQL.
        $studentsCount = (int) DB::table('students')
            ->whereNull('students.deleted_at')
            ->where(function ($q) use ($teacher) {
                $q->where('students.user_id', $teacher->id)
                    ->orWhereExists(function ($sub) use ($teacher) {
                        $sub->select(DB::raw(1))
                            ->from('student_subjects')
                            ->join('subjects', 'subjects.id', '=', 'student_subjects.subject_id')
                            ->whereColumn('student_subjects.student_id', 'students.id')
                            ->where('subjects.user_id', $teacher->id)
                            ->whereNull('subjects.deleted_at');
                    });
            })
            ->count('students.id');

        $storageAgg = DB::table('materiales')
            ->join('subjects', 'subjects.id', '=', 'materiales.subject_id')
            ->where('subjects.user_id', $teacher->id)
            ->whereNull('subjects.deleted_at')
            ->whereNotIn('materiales.file_type', ['youtube_video', 'bunny_video'])
            ->selectRaw('COALESCE(SUM(materiales.file_size_bytes), 0) as known_bytes, SUM(CASE WHEN materiales.file_size_bytes IS NULL THEN 1 ELSE 0 END) as unknown_count')
            ->first();

        $storageUsedBytes = (int) ($storageAgg->known_bytes ?? 0);
        $storageUnknownCount = (int) ($storageAgg->unknown_count ?? 0);

        $now = Carbon::now();
        $monthStart = $now->copy()->startOfMonth()->toDateTimeString();
        $monthEnd = $now->copy()->endOfMonth()->toDateTimeString();

        $subjectPaymentAgg = DB::table('student_payments')
            ->join('subjects', 'subjects.id', '=', 'student_payments.subject_id')
            ->where('subjects.user_id', $teacher->id)
            ->whereNull('subjects.deleted_at')
            ->selectRaw('COALESCE(SUM(student_payments.amount), 0) as total_amount, COALESCE(SUM(CASE WHEN student_payments.paid_at BETWEEN ? AND ? THEN student_payments.amount ELSE 0 END), 0) as month_amount', [$monthStart, $monthEnd])
            ->first();

        $playlistPaymentAgg = DB::table('playlist_payments')
            ->join('subjects', 'subjects.id', '=', 'playlist_payments.subject_id')
            ->where('subjects.user_id', $teacher->id)
            ->whereNull('subjects.deleted_at')
            ->selectRaw('COALESCE(SUM(playlist_payments.amount), 0) as total_amount, COALESCE(SUM(CASE WHEN playlist_payments.paid_at BETWEEN ? AND ? THEN playlist_payments.amount ELSE 0 END), 0) as month_amount', [$monthStart, $monthEnd])
            ->first();

        $subjectPaymentsTotal = (float) ($subjectPaymentAgg->total_amount ?? 0);
        $playlistPaymentsTotal = (float) ($playlistPaymentAgg->total_amount ?? 0);
        $teacherMonthRevenue = (float) ($subjectPaymentAgg->month_amount ?? 0) + (float) ($playlistPaymentAgg->month_amount ?? 0);

        $platformPaidTotal = (float) $teacher->subscriptions()
            ->where('status', 'paid')
            ->whereNull('deleted_at')
            ->sum('amount');

        $subscriptions = $teacher->subscriptions()
            ->select(['id', 'user_id', 'plan_id', 'amount', 'method', 'status', 'started_at', 'ended_at', 'created_at'])
            ->with('plan:id,name')
            ->latest('created_at')
            ->limit(10)
            ->get();

        $lastPaidExpiryRaw = $teacher->subscriptions()
            ->where('status', 'paid')
            ->whereNull('deleted_at')
            ->max('ended_at');

        $lastPaidExpiry = $lastPaidExpiryRaw ? Carbon::parse($lastPaidExpiryRaw) : null;
        $isSubscriptionExpired = $lastPaidExpiry !== null && $lastPaidExpiry->lt($now);
        $isExpiringSoon = $lastPaidExpiry !== null && ! $isSubscriptionExpired && $lastPaidExpiry->lte($now->copy()->addDays(7));

        $stats = [
            'subjects_count' => $subjects->total(),
            'students_count' => $studentsCount,
            'student_limit' => $teacher->getMaxStudentsLimit(),
            'storage_used_mb' => round($storageUsedBytes / 1024 / 1024, 2),
            'storage_limit_mb' => (int) ($teacher->plan?->storage_limit_mb ?? 0),
            'storage_unknown_count' => max(0, $storageUnknownCount),
            'total_revenue' => $subjectPaymentsTotal + $playlistPaymentsTotal,
            'month_revenue' => $teacherMonthRevenue,
            'platform_paid_total' => $platformPaidTotal,
            'active_expiry' => $lastPaidExpiry,
            'is_subscription_expired' => $isSubscriptionExpired,
            'is_expiring_soon' => $isExpiringSoon,
        ];

        return view('admin.teachers.show', compact('teacher', 'subjects', 'subscriptions', 'stats'));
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
            'plan_id' => ['nullable', 'integer', 'exists:plans,id'],
            'subscription_duration_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'subscription_amount' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'max_students_override' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
        ]);

        $teacher = DB::transaction(function () use ($validated) {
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

            return $teacher;
        });

        $this->forgetDirectoryCaches();

        return redirect()->route('admin.teachers.index')
            ->with('success', 'Teacher created successfully.');
    }

    public function edit(User $teacher)
    {
        abort_unless($teacher->role === 'teacher', 404);

        $subscription = $teacher->subscriptions()->where('status', 'paid')->latest('ended_at')->first();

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
            'plan_id' => ['nullable', 'integer', 'exists:plans,id'],
            'subscription_duration_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'subscription_amount' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'max_students_override' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'password' => ['nullable', 'string', 'min:8', 'max:255', 'confirmed'],
        ]);

        if (blank($validated['password'] ?? null)) {
            unset($validated['password']);
        }

        DB::transaction(function () use ($teacher, $validated) {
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
                        $teacher->subscriptions()
                            ->where('status', 'paid')
                            ->where('ended_at', '>', now())
                            ->update([
                                'status' => 'expired',
                                'ended_at' => now(),
                            ]);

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
            } elseif ($previousPlanId !== null) {
                $teacher->subscriptions()
                    ->where('status', 'paid')
                    ->where('ended_at', '>', now())
                    ->update([
                        'status' => 'expired',
                        'ended_at' => now(),
                    ]);
            }
        });

        Cache::forget("user_subscription:{$teacher->id}");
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

        $publicFilesToDelete = [];
        $localFilesToDelete = [];
        $bunnyVideoIdsToDelete = [];
        $teacherId = $teacher->id;

        $schema = DB::getSchemaBuilder();
        $hasAssignments = $schema->hasTable('assignments');
        $hasAssignmentSubmissions = $hasAssignments && $schema->hasTable('assignment_submissions');
        $hasQuestions = $schema->hasTable('questions');
        $hasCertificateTemplates = $schema->hasTable('certificate_templates');
        $hasStudentCertificates = $schema->hasTable('student_certificates');

        DB::transaction(function () use (
            $teacher,
            &$publicFilesToDelete,
            &$localFilesToDelete,
            &$bunnyVideoIdsToDelete,
            $hasAssignments,
            $hasAssignmentSubmissions,
            $hasQuestions,
            $hasCertificateTemplates,
            $hasStudentCertificates
        ) {
            foreach ($teacher->subjects as $subject) {
                $materials = $subject->materials()->get(['id', 'file_path', 'file_type', 'external_video_id']);
                $materialIds = $materials->pluck('id');
                if ($materialIds->isNotEmpty()) {
                    DB::table('video_views')->whereIn('material_id', $materialIds)->delete();
                }

                foreach ($materials as $material) {
                    if ($material->file_type === 'bunny_video' && ! empty($material->external_video_id)) {
                        $bunnyVideoIdsToDelete[] = (string) $material->external_video_id;
                    }
                    if (! empty($material->file_path) && ! str_starts_with($material->file_path, 'http')) {
                        $publicFilesToDelete[] = $material->file_path;
                        $localFilesToDelete[] = $material->file_path;
                    }
                }
                $subject->materials()->delete();

                // Collect assignment attachment & submission file paths before deleting subject
                if ($hasAssignments) {
                    $assignmentRows = DB::table('assignments')
                        ->where('subject_id', $subject->id)
                        ->get(['id', 'attachment_path']);
                    $assignmentIds = $assignmentRows->pluck('id')->all();

                    foreach ($assignmentRows as $row) {
                        if (! empty($row->attachment_path)) {
                            $publicFilesToDelete[] = $row->attachment_path;
                            $localFilesToDelete[] = $row->attachment_path;
                        }
                    }

                    if (! empty($assignmentIds) && $hasAssignmentSubmissions) {
                        $submissionPaths = DB::table('assignment_submissions')
                            ->whereIn('assignment_id', $assignmentIds)
                            ->whereNotNull('file_path')
                            ->pluck('file_path')
                            ->all();

                        foreach ($submissionPaths as $path) {
                            $publicFilesToDelete[] = $path;
                            $localFilesToDelete[] = $path;
                        }
                    }
                }

                if ($hasQuestions) {
                    $questionImages = DB::table('questions')
                        ->where('subject_id', $subject->id)
                        ->whereNotNull('image_path')
                        ->pluck('image_path')
                        ->all();
                    foreach ($questionImages as $imgPath) {
                        $publicFilesToDelete[] = $imgPath;
                    }
                }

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
                    $quizQuestions = $quiz->questions()->get(['id', 'image_path']);
                    foreach ($quizQuestions as $qq) {
                        if (! empty($qq->image_path)) {
                            $publicFilesToDelete[] = $qq->image_path;
                        }
                    }
                    $questionIds = $quizQuestions->pluck('id');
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

            if ($hasCertificateTemplates) {
                $bgPaths = DB::table('certificate_templates')
                    ->where('user_id', $teacher->id)
                    ->whereNotNull('background_path')
                    ->pluck('background_path')
                    ->all();
                foreach ($bgPaths as $bg) {
                    $localFilesToDelete[] = $bg;
                }
            }

            if ($hasStudentCertificates) {
                $pdfPaths = DB::table('student_certificates')
                    ->where('user_id', $teacher->id)
                    ->whereNotNull('pdf_path')
                    ->pluck('pdf_path')
                    ->all();
                foreach ($pdfPaths as $pdf) {
                    $localFilesToDelete[] = $pdf;
                }
            }

            $receiptPaths = DB::table('subscriptions')
                ->where('user_id', $teacher->id)
                ->whereNotNull('receipt_path')
                ->pluck('receipt_path')
                ->all();
            foreach ($receiptPaths as $receipt) {
                $localFilesToDelete[] = $receipt;
            }

            // Reassign shared students (including soft-deleted) who are still enrolled with another teacher
            // so ON DELETE CASCADE on students.user_id NEVER wipes them from other teachers!
            $sharedStudents = DB::table('students')
                ->where('students.user_id', $teacher->id)
                ->join('student_subjects', 'student_subjects.student_id', '=', 'students.id')
                ->join('subjects', 'subjects.id', '=', 'student_subjects.subject_id')
                ->where('subjects.user_id', '!=', $teacher->id)
                ->selectRaw('students.id as student_id, MIN(subjects.user_id) as new_owner_id')
                ->groupBy('students.id')
                ->get();

            $idsByNewOwner = [];
            foreach ($sharedStudents as $row) {
                $idsByNewOwner[(int) $row->new_owner_id][] = (int) $row->student_id;
            }
            foreach ($idsByNewOwner as $newOwnerId => $studentIds) {
                DB::table('students')
                    ->whereIn('id', $studentIds)
                    ->update(['user_id' => $newOwnerId]);
            }

            // Delete only standalone students who are not enrolled in any other subjects
            $teacher->students()->whereDoesntHave('subjects')->delete();
            $teacher->subscriptions()->delete();
            $teacher->delete();
        });

        // Batch-clean orphan files from storage after DB commit
        $publicFilesToDelete = array_values(array_unique($publicFilesToDelete));
        $localFilesToDelete = array_values(array_unique($localFilesToDelete));
        if (! empty($publicFilesToDelete)) {
            Storage::disk('public')->delete($publicFilesToDelete);
        }
        if (! empty($localFilesToDelete)) {
            Storage::disk('local')->delete($localFilesToDelete);
        }

        // Clean up Bunny Stream videos after DB commit (best effort)
        $bunnyVideoIdsToDelete = array_values(array_unique($bunnyVideoIdsToDelete));
        if (! empty($bunnyVideoIdsToDelete)) {
            $bunnyService = app(\App\Services\BunnyStreamService::class);
            foreach ($bunnyVideoIdsToDelete as $videoId) {
                try {
                    $bunnyService->deleteVideo($videoId);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Failed to delete Bunny video during teacher deletion.', [
                        'teacher_id' => $teacherId,
                        'video_id' => $videoId,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        Cache::forget("user_subscription:{$teacherId}");
        Cache::forget('admin_pending_subscriptions_count');
        Cache::forget('admin:subscriptions_overview_stats:v2');
        Cache::forget('admin:students_total_count');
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
