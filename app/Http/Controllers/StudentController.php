<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStudentRequest;
use App\Http\Requests\UpdateStudentRequest;
use App\Models\Material;
use App\Models\Playlist;
use App\Models\PlaylistPayment;
use App\Models\Student;
use App\Models\StudentPayment;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StudentController extends Controller
{
    private function validateStudent(Request $request, ?Student $student = null): array
    {
        $phoneRule = Rule::unique('students', 'phone');
        if ($student) {
            $phoneRule->ignore($student->id);
        }
        $phoneRule->whereNull('deleted_at');

        return $request->validate([
            'full_name' => 'required|string|max:255',
            'phone' => [
                'required',
                'string',
                'max:50',
                $phoneRule,
            ],
            'parents_phone' => 'nullable|string|max:50',
        ]);
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $teacherSubjectIds = $user->subjects()->pluck('id');

        $students = Student::where('user_id', $user->id)
            ->orWhereHas('subjects', function ($q) use ($teacherSubjectIds) {
                $q->whereIn('subjects.id', $teacherSubjectIds);
            })
            ->with('subjects')
            ->get();

        return view('students.index', compact('students'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('students.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $validated = $request->validate([
            'full_name' => 'required|string|max:255',
            'phone' => 'required|string|max:50',
            'parents_phone' => 'nullable|string|max:50',
        ]);

        $phone = trim($validated['phone']);
        $phone = strtr($phone, [
            '٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9',
            '۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','٨'=>'8','٩'=>'9'
        ]);

        $student = Student::withTrashed()->where('phone', $phone)->first();

        if ($student) {
            if ($student->trashed()) {
                $student->restore();
            }

            $alreadyTeacherStudent = $student->user_id === $user->id
                || $student->subjects()->where('subjects.user_id', $user->id)->exists();

            if ($alreadyTeacherStudent) {
                return redirect()->route('students.index')->with('info', __('Student is already in your student list.'));
            }

            $user->checkStudentLimit();

            $student->update(array_filter([
                'full_name' => $validated['full_name'],
                'parents_phone' => $validated['parents_phone'],
            ]));
        } else {
            $user->checkStudentLimit();

            $student = Student::create([
                'user_id' => $user->id,
                'full_name' => $validated['full_name'],
                'phone' => $phone,
                'parents_phone' => $validated['parents_phone'],
                'password' => \Illuminate\Support\Facades\Hash::make('123456'),
            ]);
        }

        return redirect()->route('students.index')->with('success', __('Student created successfully.'));
    }

    /**
     * Display the specified resource.
     */
    public function show(Student $student)
    {
        $this->authorize('view', $student);
        $subject = $student->subjects()->first();

        if ($subject) {
            return redirect()->route('subject.students.show', [$subject, $student]);
        }

        return view('students.show', compact('student'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Student $student)
    {
        $this->authorize('update', $student);
        $subject = $student->subjects()->first();

        if ($subject) {
            return redirect()->route('subject.students.show', [$subject, $student]);
        }

        return view('students.edit', compact('student'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Student $student)
    {
        $this->authorize('update', $student);

        $student->update($this->validateStudent($request, $student));

        return redirect()->route('students.index')->with('success', 'Student updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Student $student)
    {
        $this->authorize('delete', $student);
        /** @var \App\Models\User $user */
        $user = Auth::user();

        // 1. Detach from all subjects belonging to this teacher
        $teacherSubjectIds = $user->subjects()->pluck('id');
        $student->subjects()->detach($teacherSubjectIds);

        // 2. Detach from any playlists belonging to this teacher's subjects
        $teacherPlaylistIds = Playlist::whereIn('subject_id', $teacherSubjectIds)->pluck('id');
        $student->playlists()->detach($teacherPlaylistIds);

        // 3. If student is NOT enrolled in any subjects with other teachers, soft-delete
        $enrolledWithOthers = $student->subjects()->exists();
        if (!$enrolledWithOthers && ($student->user_id === null || $student->user_id === $user->id)) {
            $student->delete();
        }

        return redirect()->route('students.index')->with('success', __('Student removed successfully.'));
    }

    public function showForSubject(Subject $subject, Student $student)
    {
        $this->authorize('view', $subject);
        $studentWithPivot = $subject->students()->whereKey($student->id)->first();
        abort_unless($studentWithPivot, 404);
        $enrolledAt = $studentWithPivot->pivot->created_at;

        $studentGroup = null;
        if ($studentWithPivot->pivot->group_id) {
            $studentGroup = $subject->groups()->find($studentWithPivot->pivot->group_id);
        }

        $student->loadMissing('subjects');
        $isSharedStudent = $student->subjects->contains(fn ($s) => (int) $s->user_id !== (int) Auth::id());

        $subjectQuizzes = $subject->quizzes()
            ->with('groups')
            ->get()
            ->filter(function ($quiz) use ($studentGroup, $enrolledAt) {
                if ($enrolledAt && $quiz->end_time->lt($enrolledAt)) {
                    return false;
                }

                if ($studentGroup) {
                    return $quiz->groups->isEmpty() || $quiz->groups->contains('id', $studentGroup->id);
                }

                return $quiz->groups->isEmpty();
            })
            ->values();

        $subjectQuizIds = $subjectQuizzes->pluck('id');
        $attempts = $student->quizAttempts()
            ->whereIn('quiz_id', $subjectQuizIds)
            ->with('quiz')
            ->latest('started_at')
            ->get();

        $payments = $student->payments()
            ->where('subject_id', $subject->id)
            ->latest('paid_at')
            ->get();

        $studentGroupId = $studentWithPivot->pivot->group_id;
        $coursePlaylists = $subject->playlists()
            ->where('requires_payment', true)
            ->with(['groups:id', 'students:id'])
            ->orderBy('name')
            ->get()
            ->filter(fn (Playlist $playlist) => $this->playlistAppliesToStudent($playlist, $student, $studentGroupId))
            ->values();

        $playlistPayments = $student->playlistPayments()
            ->where('subject_id', $subject->id)
            ->with('playlist:id,name')
            ->latest('paid_at')
            ->get();

        $subjectMaterials = Material::where('subject_id', $subject->id)
            ->with(['playlist', 'playlist.groups', 'playlist.students'])
            ->orderBy('name')
            ->get()
            ->filter(fn ($material) => $student->canWatchMaterial($material));

        $materialViews = $student->videoViews()
            ->whereHas('material', fn ($query) => $query->where('subject_id', $subject->id))
            ->with('material')
            ->get()
            ->groupBy('material_id');

        $studentMaterials = $subjectMaterials->map(function ($material) use ($materialViews) {
            $views = $materialViews->get($material->id, collect());
            $lastView = $views->sortByDesc('created_at')->first();

            return (object) [
                'id' => $material->id,
                'name' => $material->name,
                'playlist_name' => $material->playlist?->name,
                'playlist_id' => $material->playlist_id,
                'watched' => $views->isNotEmpty(),
                'view_count' => $views->count(),
                'last_viewed_at' => $lastView?->created_at,
            ];
        });

        $watchedMaterialsCount = $studentMaterials->where('watched', true)->count();
        $totalMaterialsCount = $studentMaterials->count();
        $watchPercentage = $totalMaterialsCount ? round($watchedMaterialsCount / $totalMaterialsCount * 100) : 0;

        $currentMonthPayments = $payments->filter(function ($payment) {
            return $payment->type === 'monthly'
                && $payment->paid_at
                && $payment->paid_at->year === now()->year
                && $payment->paid_at->month === now()->month;
        });

        $currentMonthPlaylistPayments = $playlistPayments->filter(function ($payment) {
            return $payment->paid_at
                && $payment->paid_at->year === now()->year
                && $payment->paid_at->month === now()->month;
        });

        $recentAttempts = $attempts->take(5);
        $attemptPercentages = $attempts
            ->map(fn ($attempt) => $attempt->score_percentage)
            ->filter(fn ($percentage) => $percentage !== null)
            ->values();

        $lastThreeAverage = $attempts
            ->take(3)
            ->map(fn ($attempt) => $attempt->score_percentage)
            ->filter(fn ($percentage) => $percentage !== null)
            ->avg();

        $previousThreeAverage = $attempts
            ->slice(3, 3)
            ->map(fn ($attempt) => $attempt->score_percentage)
            ->filter(fn ($percentage) => $percentage !== null)
            ->avg();

        $trend = 'stable';
        if ($lastThreeAverage !== null && $previousThreeAverage !== null) {
            if ($lastThreeAverage > $previousThreeAverage + 5) {
                $trend = 'up';
            } elseif ($lastThreeAverage < $previousThreeAverage - 5) {
                $trend = 'down';
            }
        }

        $averageScore = $attemptPercentages->avg();
        $performanceLabel = 'No quizzes yet';
        if ($averageScore !== null) {
            $performanceLabel = match (true) {
                $averageScore >= 85 => 'Excellent',
                $averageScore >= 70 => 'Very Good',
                $averageScore >= 55 => 'Good',
                $averageScore >= 40 => 'Needs Support',
                default => 'At Risk',
            };
        }

        $enteredAttempts = $attempts->where('status', '!=', 'absent');
        $endedQuizzes = $subjectQuizzes->filter(fn ($quiz) => $quiz->isEnded($student));
        $enteredQuizIds = $enteredAttempts->pluck('quiz_id')->unique();
        $missedQuizIds = $endedQuizzes
            ->pluck('id')
            ->diff($enteredQuizIds);

        $quizSummaries = $subjectQuizzes->map(function ($quiz) use ($attempts, $student) {
            $attempt = $attempts->firstWhere('quiz_id', $quiz->id);
            $timing = $quiz->getStudentTiming($student);

            if ($attempt) {
                $statusLabel = match ($attempt->status) {
                    'submitted' => 'Submitted before time ended',
                    'timed_out' => 'Time ended during quiz',
                    'absent' => 'Did not enter',
                    default => str_replace('_', ' ', ucfirst($attempt->status)),
                };
            } elseif ($quiz->isEnded($student)) {
                $statusLabel = 'Did not enter';
            } elseif ($quiz->isStarted($student)) {
                $statusLabel = 'Available now';
            } else {
                $statusLabel = 'Not started yet';
            }

            return (object) [
                'quiz' => $quiz,
                'attempt' => $attempt,
                'timing' => $timing,
                'status_label' => $statusLabel,
            ];
        })->sortByDesc(fn ($item) => $item->timing->start_time)->values();

        $stats = [
            'paid_this_month' => $currentMonthPayments->isNotEmpty(),
            'paid_this_month_amount' => (int) $currentMonthPayments->sum('amount'),
            'total_paid' => (int) ($payments->sum('amount') + $playlistPayments->sum('amount')),
            'last_payment' => $payments->first(),
            'average_score' => $averageScore,
            'highest_score' => $attemptPercentages->max(),
            'lowest_score' => $attemptPercentages->min(),
            'quizzes_taken' => $enteredAttempts->count(),
            'quizzes_missed' => $missedQuizIds->count(),
            'total_quizzes' => $subjectQuizzes->count(),
            'performance_label' => $performanceLabel,
            'trend' => $trend,
        ];

        // Assignment performance report for student
        $subjectAssignments = $subject->assignments()
            ->with('groups')
            ->get()
            ->filter(function ($assignment) use ($studentGroup) {
                if ($studentGroup) {
                    return $assignment->groups->isEmpty() || $assignment->groups->contains('id', $studentGroup->id);
                }
                return $assignment->groups->isEmpty();
            })
            ->values();

        $assignmentSubmissions = $student->assignmentSubmissions()
            ->whereIn('assignment_id', $subjectAssignments->pluck('id'))
            ->with('assignment')
            ->get()
            ->keyBy('assignment_id');

        $assignmentSummaries = $subjectAssignments->map(function ($assignment) use ($assignmentSubmissions) {
            $submission = $assignmentSubmissions->get($assignment->id);
            $status = $submission?->status
                ?? ($assignment->due_time && $assignment->due_time->isPast() ? 'missed' : 'pending');

            return (object) [
                'assignment'   => $assignment,
                'submission'   => $submission,
                'status'       => $status,
                'score'        => $submission?->score,
                'total_points' => $assignment->total_points,
            ];
        });

        $assignmentStats = [
            'total'     => $subjectAssignments->count(),
            'submitted' => $assignmentSubmissions->whereIn('status', ['submitted', 'graded'])->count(),
            'graded'    => $assignmentSubmissions->where('status', 'graded')->count(),
            'missed'    => $assignmentSubmissions->where('status', 'missed')->count(),
            'avg_score' => $assignmentSubmissions->whereNotNull('score')->avg('score'),
        ];

        // Certificates issued by THIS teacher only (strict isolation, single query, zero N+1)
        $studentCertificates = \App\Models\StudentCertificate::where('student_id', $student->id)
            ->where('teacher_id', $subject->user_id)
            ->where(fn ($q) => $q->where('subject_id', $subject->id)->orWhereNull('subject_id'))
            ->with('template:id,title')
            ->latest('issued_at')
            ->get(['id', 'certificate_template_id', 'teacher_id', 'student_id', 'subject_id', 'title', 'score_text', 'issued_code', 'issued_at']);

        return view('students.show', compact(
            'subject',
            'student',
            'studentGroup',
            'attempts',
            'recentAttempts',
            'payments',
            'stats',
            'quizSummaries',
            'coursePlaylists',
            'playlistPayments',
            'studentMaterials',
            'watchedMaterialsCount',
            'totalMaterialsCount',
            'watchPercentage',
            'assignmentSummaries',
            'assignmentStats',
            'isSharedStudent',
            'studentCertificates'
        ));
    }

    public function updateForSubject(Request $request, Subject $subject, Student $student)
    {
        $this->authorize('update', $student);
        abort_unless($subject->students()->whereKey($student->id)->exists(), 404);

        $isSharedStudent = $student->subjects()
            ->where('subjects.user_id', '!=', Auth::id())
            ->exists();

        if ($isSharedStudent && !Auth::user()->isAdmin()) {
            $request->validate([
                'group_id' => ['nullable', 'integer'],
            ]);

            if ($request->has('group_id')) {
                $groupId = $request->group_id ?: null;
                $subject->students()->updateExistingPivot($student->id, ['group_id' => $groupId]);
            }

            return redirect()
                ->route('subject.students.show', [$subject, $student])
                ->with('success', __('تم تحديث مجموعة الطالب في هذه المادة فقط (حساب الطالب مشترك مع مدرسين آخرين).'));
        }

        $validated = $this->validateStudent($request, $student);
        $student->update($validated);

        if ($request->has('group_id')) {
            $groupId = $request->group_id ?: null;
            $subject->students()->updateExistingPivot($student->id, ['group_id' => $groupId]);
        }

        return redirect()
            ->route('subject.students.show', [$subject, $student])
            ->with('success', 'Student updated successfully.');
    }

    public function storePayment(Request $request, Subject $subject, Student $student)
    {
        $this->authorize('update', $subject);
        abort_unless($subject->students()->whereKey($student->id)->exists(), 404);

        $validated = $request->validate([
            'amount' => 'required|integer|min:1',
            'method' => ['required', Rule::in(['cash', 'card', 'others'])],
            'type' => ['required', Rule::in(['monthly', 'notes', 'previous_month', 'other'])],
            'paid_at' => 'required|date',
            'notes' => 'nullable|string|max:1000',
        ]);

        $student->payments()->create([
            'subject_id' => $subject->id,
            'amount' => $validated['amount'],
            'method' => $validated['method'],
            'type' => $validated['type'],
            'paid_at' => $validated['paid_at'],
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()
            ->route('subject.students.show', [$subject, $student])
            ->with('success', 'Payment added successfully.');
    }

    public function storePlaylistPayment(Request $request, Subject $subject, Student $student)
    {
        $this->authorize('update', $subject);

        $studentWithPivot = $subject->students()->whereKey($student->id)->first();
        abort_unless($studentWithPivot, 404);

        $validated = $request->validate([
            'playlist_id' => [
                'required',
                'integer',
                Rule::exists('playlists', 'id')->where(
                    fn ($query) => $query
                        ->where('subject_id', $subject->id)
                        ->where('requires_payment', true)
                ),
            ],
            'playlist_amount' => ['required', 'integer', 'min:0'],
            'playlist_method' => ['required', Rule::in(['cash', 'card', 'others'])],
            'playlist_paid_at' => ['required', 'date'],
            'playlist_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $playlist = $subject->playlists()
            ->with(['groups:id', 'students:id'])
            ->findOrFail($validated['playlist_id']);

        if (!$this->playlistAppliesToStudent($playlist, $student, $studentWithPivot->pivot->group_id)) {
            return back()
                ->withErrors(['playlist_id' => __('This student is not eligible for the selected course.')])
                ->withInput();
        }

        DB::transaction(function () use ($validated, $subject, $student, $playlist) {
            PlaylistPayment::create([
                'student_id' => $student->id,
                'subject_id' => $subject->id,
                'playlist_id' => $playlist->id,
                'amount' => $validated['playlist_amount'],
                'method' => $validated['playlist_method'],
                'paid_at' => $validated['playlist_paid_at'],
                'notes' => $validated['playlist_notes'] ?? null,
            ]);

            $pivotExists = DB::table('playlist_student')
                ->where('playlist_id', $playlist->id)
                ->where('student_id', $student->id)
                ->exists();

            DB::table('playlist_student')->updateOrInsert(
                [
                    'playlist_id' => $playlist->id,
                    'student_id' => $student->id,
                ],
                $pivotExists
                    ? [
                        'has_paid' => true,
                        'updated_at' => now(),
                    ]
                    : [
                        'has_paid' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
            );
        });

        return redirect()
            ->route('subject.students.show', [$subject, $student])
            ->with('success', __('Course payment added successfully.'));
    }

    public function updatePlaylistPayment(Request $request, Subject $subject, Student $student, PlaylistPayment $playlistPayment)
    {
        $this->authorize('update', $subject);
        $this->authorizePlaylistPayment($subject, $student, $playlistPayment);

        $validated = $request->validate([
            'playlist_amount' => ['required', 'integer', 'min:0'],
            'playlist_method' => ['required', Rule::in(['cash', 'card', 'others'])],
            'playlist_paid_at' => ['required', 'date'],
            'playlist_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $playlistPayment->update([
            'amount' => $validated['playlist_amount'],
            'method' => $validated['playlist_method'],
            'paid_at' => $validated['playlist_paid_at'],
            'notes' => $validated['playlist_notes'] ?? null,
        ]);

        return redirect()
            ->route('subject.students.show', [$subject, $student])
            ->with('success', __('Course payment updated successfully.'));
    }

    public function destroyPlaylistPayment(Subject $subject, Student $student, PlaylistPayment $playlistPayment)
    {
        $this->authorize('update', $subject);
        $this->authorizePlaylistPayment($subject, $student, $playlistPayment);

        DB::transaction(function () use ($playlistPayment, $student) {
            $playlistId = $playlistPayment->playlist_id;
            $playlistPayment->delete();

            $hasAnotherPayment = PlaylistPayment::where('playlist_id', $playlistId)
                ->where('student_id', $student->id)
                ->exists();

            if (!$hasAnotherPayment) {
                DB::table('playlist_student')
                    ->where('playlist_id', $playlistId)
                    ->where('student_id', $student->id)
                    ->update([
                        'has_paid' => false,
                        'updated_at' => now(),
                    ]);
            }
        });

        return redirect()
            ->route('subject.students.show', [$subject, $student])
            ->with('success', __('Course access removed successfully.'));
    }

    private function authorizePlaylistPayment(Subject $subject, Student $student, PlaylistPayment $playlistPayment): void
    {
        abort_unless($subject->students()->whereKey($student->id)->exists(), 404);
        abort_unless(
            $playlistPayment->subject_id === $subject->id
            && $playlistPayment->student_id === $student->id,
            404
        );
    }

    private function playlistAppliesToStudent(Playlist $playlist, Student $student, ?int $studentGroupId): bool
    {
        return match ($playlist->access_scope) {
            'all' => true,
            'groups' => $studentGroupId !== null
                && $playlist->groups->contains('id', $studentGroupId),
            'students' => $playlist->students->contains('id', $student->id),
            default => false,
        };
    }
}
