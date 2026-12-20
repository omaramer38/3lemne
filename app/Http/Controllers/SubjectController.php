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
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Models\SystemTutorial;
use Carbon\Carbon;

class SubjectController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $subjects = $user->subjects()->paginate(12);

        $now = Carbon::now();
        $startOfCurrentMonth = $now->copy()->startOfMonth();
        $endOfCurrentMonth = $now->copy()->endOfMonth();
        $startOfLastMonth = $now->copy()->subMonth()->startOfMonth();
        $endOfLastMonth = $now->copy()->subMonth()->endOfMonth();

        // Global stats for this teacher
        $subjectIds = $user->subjects()->pluck('id');

        $currentMonthProfit = StudentPayment::whereIn('subject_id', $subjectIds)
            ->whereBetween('paid_at', [$startOfCurrentMonth, $endOfCurrentMonth])
            ->sum('amount')
            + PlaylistPayment::whereIn('subject_id', $subjectIds)
                ->whereBetween('paid_at', [$startOfCurrentMonth, $endOfCurrentMonth])
                ->sum('amount');

        $lastMonthProfit = StudentPayment::whereIn('subject_id', $subjectIds)
            ->whereBetween('paid_at', [$startOfLastMonth, $endOfLastMonth])
            ->sum('amount')
            + PlaylistPayment::whereIn('subject_id', $subjectIds)
                ->whereBetween('paid_at', [$startOfLastMonth, $endOfLastMonth])
                ->sum('amount');

        // Per-subject profit maps (eliminates 4×N N+1 queries inside subjects/index.blade.php)
        $currentMonthlyBySubject = StudentPayment::whereIn('subject_id', $subjectIds)
            ->whereBetween('paid_at', [$startOfCurrentMonth, $endOfCurrentMonth])
            ->selectRaw('subject_id, SUM(amount) as total')
            ->groupBy('subject_id')
            ->pluck('total', 'subject_id');

        $currentPlaylistBySubject = PlaylistPayment::whereIn('subject_id', $subjectIds)
            ->whereBetween('paid_at', [$startOfCurrentMonth, $endOfCurrentMonth])
            ->selectRaw('subject_id, SUM(amount) as total')
            ->groupBy('subject_id')
            ->pluck('total', 'subject_id');

        $lastMonthlyBySubject = StudentPayment::whereIn('subject_id', $subjectIds)
            ->whereBetween('paid_at', [$startOfLastMonth, $endOfLastMonth])
            ->selectRaw('subject_id, SUM(amount) as total')
            ->groupBy('subject_id')
            ->pluck('total', 'subject_id');

        $lastPlaylistBySubject = PlaylistPayment::whereIn('subject_id', $subjectIds)
            ->whereBetween('paid_at', [$startOfLastMonth, $endOfLastMonth])
            ->selectRaw('subject_id, SUM(amount) as total')
            ->groupBy('subject_id')
            ->pluck('total', 'subject_id');

        $subjectCurrentProfits = [];
        $subjectLastProfits = [];
        foreach ($subjectIds as $sid) {
            $subjectCurrentProfits[$sid] = (float) ($currentMonthlyBySubject[$sid] ?? 0) + (float) ($currentPlaylistBySubject[$sid] ?? 0);
            $subjectLastProfits[$sid] = (float) ($lastMonthlyBySubject[$sid] ?? 0) + (float) ($lastPlaylistBySubject[$sid] ?? 0);
        }

        // Live stats (bounded by 8h max quiz duration so MySQL can use started_at index)
        $liveCutoff = $now->copy()->subHours(8);
        $liveStudentsCount = QuizAttempt::live()
            ->where('started_at', '>=', $liveCutoff)
            ->whereHas('quiz', function($q) use ($user) {
                $q->where('user_id', $user->id);
            })->count();

        $activeQuizzes = Quiz::where('user_id', $user->id)
            ->where('is_active', true)
            ->with('subject:id,name')
            ->withCount(['attempts as live_count' => function($q) use ($liveCutoff) {
                $q->where('is_completed', false)
                  ->where('started_at', '>=', $liveCutoff)
                  ->whereRaw('started_at + INTERVAL duration_minutes MINUTE > NOW()');
            }])
            ->having('live_count', '>', 0)
            ->get();

        $subscription = $user->subscriptions()->where('status', 'paid')->latest()->first();

        // Fetch latest tutorial for the dashboard alert, respecting targeting
        $latestTutorial = SystemTutorial::where('is_active', 1)
            ->where(function($q) use ($user) {
                $q->whereNull('target_user_id')
                  ->orWhere('target_user_id', $user->id);
            })
            ->latest()
            ->first();

        // Check if dismissed
        if ($latestTutorial && $user->last_tutorial_dismissed_id == $latestTutorial->id) {
            $latestTutorial = null;
        }

        return view('subjects.index', compact(
            'subjects',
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
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        /** @var \App\Models\User $user */
        $user = Auth::user();
        $subject = $user->subjects()->create($request->only(['name', 'description']));

        if ($request->wantsJson()) {
            return response()->json([
                'subject' => $subject,
                'message' => 'Subject created successfully.',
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
        $startOfLastMonth = $now->copy()->subMonth()->startOfMonth();
        $endOfLastMonth = $now->copy()->subMonth()->endOfMonth();

        $subject->load([
            'sessions',
            'materials',
            'students.payments' => fn ($q) => $q->whereBetween('paid_at', [$startOfLastMonth, $endOfCurrentMonth]),
            'quizzes',
            'assignments' => function ($query) {
                $query->withCount(['submissions as total_submissions', 'submissions as graded_submissions' => function ($q) {
                    $q->whereIn('status', ['graded', 'missed']);
                }])->latest('due_time');
            },
            'groups' => fn ($query) => $query->withCount('students'),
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
                    'students:id,full_name,phone',
                    'materials' => function ($materialQuery) {
                        $materialQuery->orderBy('created_at')->with([
                            'views.student:id,full_name',
                        ]);
                    },
                ])->orderBy('created_at');
            },
        ]);

        // Pre-fetch all payments for this subject in the relevant date ranges
        $allPayments = StudentPayment::where('subject_id', $subject->id)
            ->whereBetween('paid_at', [$startOfLastMonth, $endOfCurrentMonth])
            ->get();

        $allPlaylistPayments = PlaylistPayment::where('subject_id', $subject->id)
            ->whereBetween('paid_at', [$startOfLastMonth, $endOfCurrentMonth])
            ->get();

        foreach ($subject->groups as $group) {
            $studentIdsInGroup = $subject->students
                ->where('pivot.group_id', $group->id)
                ->pluck('id')
                ->toArray();

            $group->current_month_profit = $allPayments
                ->whereIn('student_id', $studentIdsInGroup)
                ->whereBetween('paid_at', [$startOfCurrentMonth, $endOfCurrentMonth])
                ->sum('amount')
                + $allPlaylistPayments
                    ->whereIn('student_id', $studentIdsInGroup)
                    ->whereBetween('paid_at', [$startOfCurrentMonth, $endOfCurrentMonth])
                    ->sum('amount');

            $group->last_month_profit = $allPayments
                ->whereIn('student_id', $studentIdsInGroup)
                ->whereBetween('paid_at', [$startOfLastMonth, $endOfLastMonth])
                ->sum('amount')
                + $allPlaylistPayments
                    ->whereIn('student_id', $studentIdsInGroup)
                    ->whereBetween('paid_at', [$startOfLastMonth, $endOfLastMonth])
                    ->sum('amount');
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
            ->groupBy('materiales.playlist_id', 'video_views.student_id', 'students.full_name', 'groups.name')
            ->selectRaw(
                'materiales.playlist_id,
                video_views.student_id,
                students.full_name as student_name,
                groups.name as group_name,
                COUNT(*) as total_views,
                COUNT(DISTINCT video_views.material_id) as touched_materials,
                MAX(video_views.created_at) as last_viewed_at'
            )
            ->get();

        $playlistMaterialCounts = Material::query()
            ->whereIn('playlist_id', $subject->playlists->pluck('id'))
            ->selectRaw('playlist_id, COUNT(*) as material_count')
            ->groupBy('playlist_id')
            ->pluck('material_count', 'playlist_id');

        $playlistAnalytics = $subject->playlists->mapWithKeys(function ($playlist) use ($playlistMaterialCounts, $videoViewStats) {
            $playlistId = $playlist->id;
            $materialCount = $playlistMaterialCounts[$playlistId] ?? 0;
            $targetAudience = $playlist->eligibleStudentsCount();
            $playlistViews = $videoViewStats->where('playlist_id', $playlistId);

            $uniqueViewers = $playlistViews->count();
            $completedCount = $playlistViews->where('touched_materials', $materialCount)->count();
            $partialCount = $playlistViews->filter(function ($row) use ($materialCount) {
                return $row->touched_materials > 0 && $row->touched_materials < $materialCount;
            })->count();
            $notStarted = max($targetAudience - $uniqueViewers, 0);
            $completionRate = $targetAudience ? round($completedCount / $targetAudience * 100) : 0;
            $averageCoverage = $materialCount && $targetAudience
                ? round($playlistViews->sum('touched_materials') / ($materialCount * $targetAudience) * 100)
                : 0;
            $audiencePenetration = $targetAudience ? round($uniqueViewers / $targetAudience * 100) : 0;

            return [$playlistId => (object) [
                'target_count' => $targetAudience,
                'subscribers_count' => $playlist->students_count,
                'unique_viewers_count' => $uniqueViewers,
                'total_views' => $playlistViews->sum('total_views'),
                'completed_count' => $completedCount,
                'partial_count' => $partialCount,
                'not_started_count' => $notStarted,
                'completion_rate' => $completionRate,
                'average_coverage' => $averageCoverage,
                'audience_penetration' => $audiencePenetration,
                'material_count' => $materialCount,
            ]];
        });

        $playlistTotals = (object) [
            'playlists' => $playlistAnalytics->count(),
            'target_students' => $playlistAnalytics->sum('target_count'),
            'total_views' => $playlistAnalytics->sum('total_views'),
            'total_completed' => $playlistAnalytics->sum('completed_count'),
            'average_completion_rate' => $playlistAnalytics->count()
                ? round($playlistAnalytics->avg('completion_rate'))
                : 0,
            'average_coverage' => $playlistAnalytics->count()
                ? round($playlistAnalytics->avg('average_coverage'))
                : 0,
        ];

        $analyticsStudents = $subject->students->map(function ($student) use ($subject) {
            return [
                'id' => $student->id,
                'full_name' => $student->full_name,
                'group_id' => $student->pivot->group_id ?? null,
                'group_name' => $subject->groups->firstWhere('id', $student->pivot->group_id)?->name,
            ];
        });

        $analyticsMaterials = $subject->playlists->flatMap(function ($playlist) {
            return $playlist->materials->map(function ($material) use ($playlist) {
                return [
                    'id' => $material->id,
                    'playlist_id' => $playlist->id,
                    'playlist_name' => $playlist->name,
                    'name' => $material->name,
                ];
            });
        });

        $playlistEligibleStudents = $subject->playlists->mapWithKeys(function ($playlist) {
            return [$playlist->id => $playlist->eligibleStudentsQuery()->pluck('students.id')->toArray()];
        });

        $playlistMaterialCounts = $subject->playlists->mapWithKeys(function ($playlist) {
            return [$playlist->id => $playlist->materials->count()];
        })->toArray();

        $childMaterialViewStats = DB::table('video_views')
            ->join('materiales', 'materiales.id', '=', 'video_views.material_id')
            ->join('students', 'students.id', '=', 'video_views.student_id')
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

        $students = Student::whereHas('subjects', fn ($q) => $q->whereKey($subject->id))
            ->orderBy('full_name')
            ->get();


        return view('subjects.show', compact(
            'subject',
            'students',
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

        $phone = trim($request->phone);
        $phone = strtr($phone, [
            '٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9',
            '۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9'
        ]);

        $teacher = $subject->user;

        // Find existing student by phone (including soft-deleted)
        $student = Student::withTrashed()->where('phone', $phone)->first();

        if ($student) {
            if ($student->trashed()) {
                $student->restore();
            }

            // Check if already enrolled in this exact subject
            if ($subject->students()->whereKey($student->id)->exists()) {
                if ($request->filled('group_id')) {
                    $subject->students()->updateExistingPivot($student->id, ['group_id' => $request->group_id]);
                }
                return redirect()->route('subjects.show', $subject)->with('info', __('Student is already enrolled in this subject.'));
            }

            // If brand-new to this teacher, verify teacher's plan limit
            $isAlreadyStudentOfTeacher = $student->user_id === $teacher->id
                || $student->subjects()->where('subjects.user_id', $teacher->id)->exists();

            if (!$isAlreadyStudentOfTeacher) {
                $teacher->checkStudentLimit();
            }

            // Security: do NOT overwrite a shared student's global name/parents_phone for other teachers
            $isSharedWithOtherTeacher = $student->subjects()
                ->where('subjects.user_id', '!=', $teacher->id)
                ->exists();

            if (!$isSharedWithOtherTeacher && $student->user_id === $teacher->id) {
                $updates = array_filter([
                    'full_name' => $request->full_name,
                    'parents_phone' => $request->parents_phone,
                ]);
                if (!empty($updates)) {
                    $student->update($updates);
                }
            } elseif (empty($student->parents_phone) && $request->filled('parents_phone')) {
                $student->update(['parents_phone' => $request->parents_phone]);
            }
        } else {
            // Brand new student: check teacher limit first
            $teacher->checkStudentLimit();

            $student = Student::create([
                'user_id' => $teacher->id,
                'full_name' => $request->full_name,
                'phone' => $phone,
                'parents_phone' => $request->parents_phone,
            ]);
        }

        $pivotData = [];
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

        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        $subject->update($request->only(['name', 'description']));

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

        $subject->students()->detach($studentId);

        return redirect()->route('subjects.show', $subject)->with('success', 'Student removed from subject successfully.');
    }
}
