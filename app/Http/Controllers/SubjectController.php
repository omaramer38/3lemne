<?php

namespace App\Http\Controllers;

use App\Models\Subject;
use App\Models\Student;
use App\Models\StudentPayment;
use App\Models\PlaylistPayment;
use App\Models\QuizAttempt;
use App\Models\Quiz;
use App\Models\Material;
use App\Models\VideoView;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Models\SystemTutorial;
use Carbon\Carbon;

class SubjectController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $search = trim((string) $request->query('q', ''));

        $subjectsQuery = $user->subjects()->latest();
        if ($search !== '') {
            $subjectsQuery->where(function ($query) use ($search) {
                $like = '%' . addcslashes($search, '%_\\') . '%';
                $query->where('name', 'like', $like)
                    ->orWhere('description', 'like', $like);
            });
        }

        $subjects = $subjectsQuery->paginate(12)->withQueryString();

        $now = Carbon::now();
        $startOfCurrentMonth = $now->copy()->startOfMonth()->toDateTimeString();
        $endOfCurrentMonth = $now->copy()->endOfMonth()->toDateTimeString();
        $startOfLastMonth = $now->copy()->subMonthNoOverflow()->startOfMonth()->toDateTimeString();
        $endOfLastMonth = $now->copy()->subMonthNoOverflow()->endOfMonth()->toDateTimeString();

        // All subject IDs for this teacher (used for accurate global & per-subject profits)
        $subjectIds = $user->subjects()->pluck('id');

        $subjectCurrentProfits = [];
        $subjectLastProfits = [];
        foreach ($subjectIds as $sid) {
            $subjectCurrentProfits[$sid] = 0.0;
            $subjectLastProfits[$sid] = 0.0;
        }

        if ($subjectIds->isNotEmpty()) {
            // 2 aggregated queries instead of 8 separate SUM/GROUP BY queries
            $monthlyAggregates = StudentPayment::whereIn('subject_id', $subjectIds)
                ->whereBetween('paid_at', [$startOfLastMonth, $endOfCurrentMonth])
                ->selectRaw(
                    'subject_id,
                     SUM(CASE WHEN paid_at BETWEEN ? AND ? THEN amount ELSE 0 END) as current_total,
                     SUM(CASE WHEN paid_at BETWEEN ? AND ? THEN amount ELSE 0 END) as last_total',
                    [$startOfCurrentMonth, $endOfCurrentMonth, $startOfLastMonth, $endOfLastMonth]
                )
                ->groupBy('subject_id')
                ->get();

            foreach ($monthlyAggregates as $row) {
                $subjectCurrentProfits[$row->subject_id] = ($subjectCurrentProfits[$row->subject_id] ?? 0.0) + (float) $row->current_total;
                $subjectLastProfits[$row->subject_id] = ($subjectLastProfits[$row->subject_id] ?? 0.0) + (float) $row->last_total;
            }

            $playlistAggregates = PlaylistPayment::whereIn('subject_id', $subjectIds)
                ->whereBetween('paid_at', [$startOfLastMonth, $endOfCurrentMonth])
                ->selectRaw(
                    'subject_id,
                     SUM(CASE WHEN paid_at BETWEEN ? AND ? THEN amount ELSE 0 END) as current_total,
                     SUM(CASE WHEN paid_at BETWEEN ? AND ? THEN amount ELSE 0 END) as last_total',
                    [$startOfCurrentMonth, $endOfCurrentMonth, $startOfLastMonth, $endOfLastMonth]
                )
                ->groupBy('subject_id')
                ->get();

            foreach ($playlistAggregates as $row) {
                $subjectCurrentProfits[$row->subject_id] = ($subjectCurrentProfits[$row->subject_id] ?? 0.0) + (float) $row->current_total;
                $subjectLastProfits[$row->subject_id] = ($subjectLastProfits[$row->subject_id] ?? 0.0) + (float) $row->last_total;
            }
        }

        $currentMonthProfit = array_sum($subjectCurrentProfits);
        $lastMonthProfit = array_sum($subjectLastProfits);

        // Live quiz stats: 1 query cached for 15s (works on both database/file cache and Redis).
        // Uses PHP Carbon timestamp instead of MySQL NOW() so timezones never drift.
        $liveStats = Cache::remember("teacher_live_quizzes:{$user->id}", 15, function () use ($user, $now) {
            $liveCutoff = $now->copy()->subHours(8)->toDateTimeString();
            $nowString = $now->toDateTimeString();
            $expiryExpression = DB::getDriverName() === 'sqlite'
                ? "datetime(started_at, '+' || duration_minutes || ' minutes') > ?"
                : 'DATE_ADD(started_at, INTERVAL duration_minutes MINUTE) > ?';

            $liveAttemptScope = function ($q) use ($liveCutoff, $nowString, $expiryExpression) {
                $q->where('is_completed', false)
                    ->where('started_at', '>=', $liveCutoff)
                    ->whereRaw($expiryExpression, [$nowString]);
            };

            $activeQuizzes = Quiz::where('user_id', $user->id)
                ->where('is_active', true)
                ->whereHas('attempts', $liveAttemptScope)
                ->with('subject:id,name')
                ->withCount(['attempts as live_count' => $liveAttemptScope])
                ->get();

            return [
                'activeQuizzes' => $activeQuizzes,
                'liveStudentsCount' => (int) $activeQuizzes->sum('live_count'),
            ];
        });

        $activeQuizzes = $liveStats['activeQuizzes'];
        $liveStudentsCount = $liveStats['liveStudentsCount'];

        // Reuse the cached subscription (with eager-loaded plan) populated by CheckSubscription middleware
        $subscription = Cache::remember(
            "user_subscription:{$user->id}",
            now()->addMinutes(10),
            fn () => $user->subscriptions()
                ->with('plan')
                ->where('status', 'paid')
                ->latest()
                ->first()
        );

        if ($subscription && ! $subscription->relationLoaded('plan')) {
            $subscription->load('plan');
            Cache::put("user_subscription:{$user->id}", $subscription, now()->addMinutes(10));
        }

        // Shared cache key across all teachers (no per-user cache bloat on shared hosting)
        $latestTutorial = SystemTutorial::latestForUser($user->id);

        if ($latestTutorial && $user->last_tutorial_dismissed_id == $latestTutorial->id) {
            $latestTutorial = null;
        }

        return view('subjects.index', compact(
            'subjects',
            'search',
            'currentMonthProfit',
            'lastMonthProfit',
            'subjectCurrentProfits',
            'subjectLastProfits',
            'liveStudentsCount',
            'activeQuizzes',
            'subscription',
            'latestTutorial'
        ));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('subjects.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:2000',
        ]);

        /** @var \App\Models\User $user */
        $user = Auth::user();
        $subject = $user->subjects()->create($validated);

        if ($request->wantsJson()) {
            return response()->json([
                'subject' => $subject,
                'urls' => [
                    'show' => route('subjects.show', $subject),
                    'quizzes' => route('quizzes.index', $subject),
                ],
                'message' => __('Subject created successfully.'),
            ], 201);
        }

        return redirect()->route('subjects.index')->with('success', 'Subject created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Subject $subject)
    {
        $this->authorize('view', $subject);

        $now = Carbon::now();
        $startOfCurrentMonth = $now->copy()->startOfMonth();
        $endOfCurrentMonth = $now->copy()->endOfMonth();
        $startOfLastMonth = $now->copy()->subMonthNoOverflow()->startOfMonth();
        $endOfLastMonth = $now->copy()->subMonthNoOverflow()->endOfMonth();

        $subject->load([
            'sessions',
            'materials',
            'students' => fn ($query) => $query->orderBy('full_name')->with([
                // Filter payments strictly by THIS subject (prevents cross-subject/cross-teacher data leak)
                'payments' => fn ($q) => $q
                    ->where('subject_id', $subject->id)
                    ->whereBetween('paid_at', [$startOfCurrentMonth, $endOfCurrentMonth]),
            ]),
            'quizzes',
            'assignments' => function ($query) {
                $query->withCount(['submissions as total_submissions', 'submissions as graded_submissions' => function ($q) {
                    $q->whereIn('status', ['graded', 'missed']);
                }])->latest('due_time');
            },
            'groups' => fn ($query) => $query
                ->withCount(['students', 'sessions', 'quizzes', 'assignments', 'playlists'])
                ->orderBy('name'),
            'playlists' => function ($query) {
                $query->withCount([
                    'materials',
                    'students',
                    'views',
                    'students as paid_students_count' => function ($query) {
                        $query->where('playlist_student.has_paid', true);
                    },
                ])->with([
                    'groups:id,name',
                    'students:id',
                    // Only load materials metadata — NEVER eager-load materials.views.student (RAM bomb at scale!)
                    'materials' => fn ($materialQuery) => $materialQuery->orderBy('created_at'),
                ])->orderBy('created_at');
            },
        ]);

        // O(1) lookup map instead of calling $subject->groups->firstWhere() inside every student loop
        $groupsById = $subject->groups->keyBy('id');

        // Precompute group profit maps with 2 SQL aggregates instead of loading all payments into PHP memory
        $groupMonthlyProfits = DB::table('student_payments')
            ->join('student_subjects', function ($join) use ($subject) {
                $join->on('student_subjects.student_id', '=', 'student_payments.student_id')
                    ->where('student_subjects.subject_id', $subject->id);
            })
            ->where('student_payments.subject_id', $subject->id)
            ->whereNotNull('student_subjects.group_id')
            ->whereBetween('student_payments.paid_at', [$startOfLastMonth->toDateTimeString(), $endOfCurrentMonth->toDateTimeString()])
            ->groupBy('student_subjects.group_id')
            ->selectRaw(
                'student_subjects.group_id,
                 SUM(CASE WHEN student_payments.paid_at BETWEEN ? AND ? THEN student_payments.amount ELSE 0 END) as current_total,
                 SUM(CASE WHEN student_payments.paid_at BETWEEN ? AND ? THEN student_payments.amount ELSE 0 END) as last_total',
                [
                    $startOfCurrentMonth->toDateTimeString(),
                    $endOfCurrentMonth->toDateTimeString(),
                    $startOfLastMonth->toDateTimeString(),
                    $endOfLastMonth->toDateTimeString(),
                ]
            )
            ->get()
            ->keyBy('group_id');

        $groupPlaylistProfits = DB::table('playlist_payments')
            ->join('student_subjects', function ($join) use ($subject) {
                $join->on('student_subjects.student_id', '=', 'playlist_payments.student_id')
                    ->where('student_subjects.subject_id', $subject->id);
            })
            ->where('playlist_payments.subject_id', $subject->id)
            ->whereNotNull('student_subjects.group_id')
            ->whereBetween('playlist_payments.paid_at', [$startOfLastMonth->toDateTimeString(), $endOfCurrentMonth->toDateTimeString()])
            ->groupBy('student_subjects.group_id')
            ->selectRaw(
                'student_subjects.group_id,
                 SUM(CASE WHEN playlist_payments.paid_at BETWEEN ? AND ? THEN playlist_payments.amount ELSE 0 END) as current_total,
                 SUM(CASE WHEN playlist_payments.paid_at BETWEEN ? AND ? THEN playlist_payments.amount ELSE 0 END) as last_total',
                [
                    $startOfCurrentMonth->toDateTimeString(),
                    $endOfCurrentMonth->toDateTimeString(),
                    $startOfLastMonth->toDateTimeString(),
                    $endOfLastMonth->toDateTimeString(),
                ]
            )
            ->get()
            ->keyBy('group_id');

        foreach ($subject->groups as $group) {
            $monthly = $groupMonthlyProfits->get($group->id);
            $playlist = $groupPlaylistProfits->get($group->id);
            $group->current_month_profit = (float) ($monthly->current_total ?? 0) + (float) ($playlist->current_total ?? 0);
            $group->last_month_profit = (float) ($monthly->last_total ?? 0) + (float) ($playlist->last_total ?? 0);
        }

        $videoViewStats = DB::table('video_views')
            ->join('materiales', 'materiales.id', '=', 'video_views.material_id')
            ->join('students', 'students.id', '=', 'video_views.student_id')
            ->leftJoin('student_subjects', function ($join) use ($subject) {
                $join->on('student_subjects.student_id', '=', 'video_views.student_id')
                    ->where('student_subjects.subject_id', $subject->id);
            })
            ->leftJoin('groups', 'groups.id', '=', 'student_subjects.group_id')
            ->where('materiales.subject_id', $subject->id)
            ->groupBy('materiales.playlist_id', 'video_views.student_id', 'student_subjects.student_name', 'students.full_name', 'groups.name')
            ->selectRaw(
                'materiales.playlist_id,
                video_views.student_id,
                COALESCE(NULLIF(student_subjects.student_name, \'\'), students.full_name) as student_name,
                groups.name as group_name,
                COUNT(*) as total_views,
                COUNT(DISTINCT video_views.material_id) as touched_materials,
                MAX(video_views.created_at) as last_viewed_at'
            )
            ->get();

        // Group stats once by playlist_id for O(1) lookup
        $videoViewsByPlaylist = $videoViewStats->groupBy('playlist_id');

        // Reuse already-loaded collections to compute eligible students in 0 DB queries (fixes 3xN N+1)
        $allSubjectStudentIds = $subject->students->pluck('id')->all();
        $studentIdsByGroup = $subject->students
            ->filter(fn ($s) => $s->pivot?->group_id !== null)
            ->groupBy(fn ($s) => $s->pivot->group_id)
            ->map(fn ($groupStudents) => $groupStudents->pluck('id')->all());

        $playlistEligibleStudents = [];
        $playlistMaterialCounts = [];

        foreach ($subject->playlists as $playlist) {
            $playlistMaterialCounts[$playlist->id] = (int) ($playlist->materials_count ?? $playlist->materials->count());

            $playlistEligibleStudents[$playlist->id] = match ($playlist->access_scope) {
                'all' => $allSubjectStudentIds,
                'groups' => $playlist->groups
                    ->flatMap(fn ($group) => $studentIdsByGroup->get($group->id, []))
                    ->unique()
                    ->values()
                    ->all(),
                'students' => $playlist->students->pluck('id')->all(),
                default => [],
            };
        }

        $playlistsById = $subject->playlists->keyBy('id');

        $playlistAnalytics = $subject->playlists->mapWithKeys(function ($playlist) use ($playlistMaterialCounts, $playlistEligibleStudents, $videoViewsByPlaylist) {
            $playlistId = $playlist->id;
            $materialCount = $playlistMaterialCounts[$playlistId] ?? 0;
            $eligibleIds = $playlistEligibleStudents[$playlistId] ?? [];
            $targetAudience = count($eligibleIds);
            $eligibleLookup = array_flip($eligibleIds);

            $allPlaylistViews = $videoViewsByPlaylist->get($playlistId, collect());
            // Scope audience metrics strictly to currently eligible students so removed students cannot skew rates above 100%
            $eligibleViews = $targetAudience > 0
                ? $allPlaylistViews->filter(fn ($row) => isset($eligibleLookup[$row->student_id]))
                : collect();

            $uniqueViewers = $eligibleViews->count();
            $completedCount = $materialCount > 0
                ? $eligibleViews->filter(fn ($row) => (int) $row->touched_materials >= $materialCount)->count()
                : 0;
            $partialCount = $materialCount > 0
                ? $eligibleViews->filter(fn ($row) => (int) $row->touched_materials > 0 && (int) $row->touched_materials < $materialCount)->count()
                : 0;
            $notStarted = max($targetAudience - $uniqueViewers, 0);
            $completionRate = $targetAudience ? min(100, (int) round($completedCount / $targetAudience * 100)) : 0;
            $cappedTouchedSum = $materialCount > 0
                ? $eligibleViews->sum(fn ($row) => min((int) $row->touched_materials, $materialCount))
                : 0;
            $averageCoverage = $materialCount && $targetAudience
                ? min(100, (int) round($cappedTouchedSum / ($materialCount * $targetAudience) * 100))
                : 0;
            $audiencePenetration = $targetAudience ? min(100, (int) round($uniqueViewers / $targetAudience * 100)) : 0;

            return [$playlistId => (object) [
                'target_count' => $targetAudience,
                'subscribers_count' => $playlist->students_count,
                'unique_viewers_count' => $uniqueViewers,
                'total_views' => $allPlaylistViews->sum('total_views'),
                'completed_count' => $completedCount,
                'partial_count' => $partialCount,
                'not_started_count' => $notStarted,
                'completion_rate' => $completionRate,
                'average_coverage' => $averageCoverage,
                'audience_penetration' => $audiencePenetration,
                'material_count' => $materialCount,
            ]];
        });

        $uniqueTargetStudents = collect($playlistEligibleStudents)
            ->flatten()
            ->unique()
            ->count();

        $playlistTotals = (object) [
            'playlists' => $playlistAnalytics->count(),
            'target_students' => $uniqueTargetStudents,
            'total_views' => $playlistAnalytics->sum('total_views'),
            'total_completed' => $playlistAnalytics->sum('completed_count'),
            'average_completion_rate' => $playlistAnalytics->count()
                ? round($playlistAnalytics->avg('completion_rate'))
                : 0,
            'average_coverage' => $playlistAnalytics->count()
                ? round($playlistAnalytics->avg('average_coverage'))
                : 0,
        ];

        $analyticsStudents = $subject->students->map(function ($student) use ($groupsById) {
            return [
                'id' => $student->id,
                'full_name' => $student->pivot->student_name ?: $student->full_name,
                'group_id' => $student->pivot->group_id ?? null,
                'group_name' => $groupsById->get($student->pivot->group_id)?->name,
            ];
        })->values();

        $analyticsMaterials = $subject->playlists->flatMap(function ($playlist) {
            return $playlist->materials->map(function ($material) use ($playlist) {
                return [
                    'id' => $material->id,
                    'playlist_id' => $playlist->id,
                    'playlist_name' => $playlist->name,
                    'name' => $material->name,
                ];
            });
        })->values();

        $childMaterialViewStats = DB::table('video_views')
            ->join('materiales', 'materiales.id', '=', 'video_views.material_id')
            ->where('materiales.subject_id', $subject->id)
            ->groupBy('materiales.id', 'materiales.playlist_id', 'video_views.student_id')
            ->selectRaw(
                'materiales.id as material_id,
                materiales.playlist_id,
                video_views.student_id,
                COUNT(*) as views_count,
                MAX(video_views.created_at) as last_viewed_at'
            )
            ->get();

        // Reuse already eager-loaded students instead of executing a duplicate query
        $students = $subject->students;

        return view('subjects.show', compact(
            'subject',
            'students',
            'groupsById',
            'playlistsById',
            'videoViewStats',
            'playlistAnalytics',
            'playlistTotals',
            'analyticsStudents',
            'analyticsMaterials',
            'playlistEligibleStudents',
            'playlistMaterialCounts',
            'childMaterialViewStats'
        ));
    }

    /**
     * Create or attach a student to the subject.
     */
    public function addStudent(Request $request, Subject $subject)
    {
        $this->authorize('update', $subject);

        $request->validate([
            'full_name' => 'required|string|max:255',
            'phone' => 'required|string|max:50',
            'parents_phone' => 'nullable|string|max:50',
            'group_id' => [
                'nullable',
                'integer',
                Rule::exists('groups', 'id')->where(fn ($q) => $q->where('subject_id', $subject->id)),
            ],
        ]);

        $phone = strtr(trim((string) $request->phone), [
            '٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9',
            '۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9'
        ]);
        $phone = preg_replace('/[\s\-\(\)]+/', '', $phone) ?? $phone;
        if (preg_match('/^(?:\+20|0020)(1[0125]\d{8})$/', $phone, $matches)) {
            $phone = '0' . $matches[1];
        }

        $parentsPhone = $request->parents_phone;
        if ($parentsPhone !== null && trim((string) $parentsPhone) !== '') {
            $parentsPhone = strtr(trim((string) $parentsPhone), [
                '٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9',
                '۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9'
            ]);
            $parentsPhone = preg_replace('/[\s\-\(\)]+/', '', $parentsPhone) ?? $parentsPhone;
            if (preg_match('/^(?:\+20|0020)(1[0125]\d{8})$/', $parentsPhone, $matches)) {
                $parentsPhone = '0' . $matches[1];
            }
        }

        $teacher = $subject->user;

        $targetGroupId = $request->filled('group_id') ? (int) $request->input('group_id') : null;
        $maxGroupStudents = \App\Models\Group::maxStudents();
        $groupFullError = app()->getLocale() === 'ar'
            ? "هذه المجموعة ممتلئة (الحد الأقصى {$maxGroupStudents} طالب للمجموعة الواحدة لحماية سرعة الاختبارات والسيرفر). اختر مجموعة أخرى أو أنشئ مجموعة جديدة."
            : __('This group is full (maximum :max students per group). Please choose another group or create a new one.', ['max' => $maxGroupStudents]);

        // Find existing student by phone (including soft-deleted)
        $student = Student::withTrashed()->where('phone', $phone)->first();

        if ($student) {
            // Security: only auto-restore a soft-deleted student if owned by THIS teacher
            if ($student->trashed()) {
                if ((int) $student->user_id === (int) $teacher->id) {
                    $student->restore();
                } else {
                    return redirect()->route('subjects.show', $subject)
                        ->with('error', __('This phone number is currently unavailable. Please contact support.'));
                }
            }

            // Check if already enrolled in this exact subject
            if ($subject->students()->whereKey($student->id)->exists()) {
                if ($targetGroupId !== null) {
                    $targetGroup = \App\Models\Group::where('subject_id', $subject->id)->find($targetGroupId);
                    if (! $targetGroup || ! $targetGroup->hasCapacityFor($student->id)) {
                        return redirect()
                            ->to(route('subjects.show', $subject) . '#students')
                            ->withErrors(['group_id' => $groupFullError])
                            ->with('error', $groupFullError);
                    }
                    $subject->students()->updateExistingPivot($student->id, ['group_id' => $targetGroupId]);
                }
                return redirect()->route('subjects.show', $subject)->with('info', __('Student is already enrolled in this subject.'));
            }

            // Check target group capacity before enrolling a new student into it
            if ($targetGroupId !== null) {
                $targetGroup = \App\Models\Group::where('subject_id', $subject->id)->find($targetGroupId);
                if (! $targetGroup || ! $targetGroup->hasCapacityFor($student->id)) {
                    return redirect()
                        ->to(route('subjects.show', $subject) . '#students')
                        ->withErrors(['group_id' => $groupFullError])
                        ->with('error', $groupFullError);
                }
            }

            // If brand-new to this teacher, verify teacher's plan limit
            $isAlreadyStudentOfTeacher = $student->user_id === $teacher->id
                || $student->subjects()->where('subjects.user_id', $teacher->id)->exists();

            if (!$isAlreadyStudentOfTeacher) {
                $teacher->checkStudentLimit();
            }

            // Security: only update global student profile when owned solely by THIS teacher
            $isSharedWithOtherTeacher = $student->subjects()
                ->where('subjects.user_id', '!=', $teacher->id)
                ->exists();

            if (!$isSharedWithOtherTeacher && (int) $student->user_id === (int) $teacher->id) {
                $updates = array_filter([
                    'full_name' => $request->full_name,
                    'parents_phone' => $parentsPhone,
                ]);
                if (!empty($updates)) {
                    $student->update($updates);
                }
            }
        } else {
            // Check target group capacity before creating & attaching a brand-new student
            if ($targetGroupId !== null) {
                $targetGroup = \App\Models\Group::where('subject_id', $subject->id)->find($targetGroupId);
                if (! $targetGroup || ! $targetGroup->hasCapacityFor()) {
                    return redirect()
                        ->to(route('subjects.show', $subject) . '#students')
                        ->withErrors(['group_id' => $groupFullError])
                        ->with('error', $groupFullError);
                }
            }

            // Brand new student: check teacher limit first
            $teacher->checkStudentLimit();

            $student = Student::create([
                'user_id' => $teacher->id,
                'full_name' => $request->full_name,
                'phone' => $phone,
                'parents_phone' => $parentsPhone,
            ]);
        }

        $pivotData = [
            'student_name' => $request->full_name,
            'parents_phone' => $parentsPhone,
        ];
        if ($request->filled('group_id')) {
            $pivotData['group_id'] = $request->group_id;
        }

        $subject->students()->syncWithoutDetaching([$student->id => $pivotData]);

        return redirect()->route('subjects.show', $subject)->with('success', __('Student added to subject successfully.'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Subject $subject)
    {
        $this->authorize('update', $subject);

        return view('subjects.edit', compact('subject'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Subject $subject)
    {
        $this->authorize('update', $subject);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:2000',
        ]);

        $subject->update($validated);

        return redirect()->route('subjects.index')->with('success', 'Subject updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Subject $subject)
    {
        $this->authorize('delete', $subject);

        $subject->delete();

        return redirect()->route('subjects.index')->with('success', 'Subject deleted successfully.');
    }

    /**
     * Remove a student from the subject.
     */
    public function removeStudent(Subject $subject, $studentId)
    {
        $this->authorize('update', $subject);

        $isEnrolled = $subject->students()->whereKey($studentId)->exists();
        if (! $isEnrolled) {
            return redirect()->route('subjects.show', $subject)->with('error', __('Student is not enrolled in this subject.'));
        }

        $subject->students()->detach($studentId);

        return redirect()->route('subjects.show', $subject)->with('success', 'Student removed from subject successfully.');
    }
}
