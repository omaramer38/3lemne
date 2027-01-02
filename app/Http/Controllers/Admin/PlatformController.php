<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Quiz;
use App\Models\Assignment;
use App\Models\Material;
use App\Models\StudentPayment;
use App\Models\User;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Subscription;
use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PlatformController extends Controller
{
    public function quizzes(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'teacher_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('role', 'teacher'),
            ],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'date_filter' => ['nullable', Rule::in(['active_now', 'upcoming', 'started', 'ended'])],
            'sort' => ['nullable', Rule::in(['latest', 'most_engaged', 'most_questions'])],
        ]);

        $search = isset($validated['search']) ? trim($validated['search']) : '';
        $teacherId = $validated['teacher_id'] ?? null;
        $status = $validated['status'] ?? null;
        $dateFilter = $validated['date_filter'] ?? null;
        $sort = $validated['sort'] ?? 'latest';
        $now = \Carbon\Carbon::now();
        $nowStr = $now->toDateTimeString();

        $liveNowSql = 'quizzes.is_active = 1 AND (('
            . 'NOT EXISTS (SELECT 1 FROM group_quiz WHERE group_quiz.quiz_id = quizzes.id) '
            . 'AND quizzes.start_time <= ? AND quizzes.end_time >= ?'
            . ') OR EXISTS ('
            . 'SELECT 1 FROM group_quiz WHERE group_quiz.quiz_id = quizzes.id '
            . 'AND group_quiz.start_time <= ? AND group_quiz.end_time >= ?'
            . '))';

        $endedSql = '(('
            . 'NOT EXISTS (SELECT 1 FROM group_quiz WHERE group_quiz.quiz_id = quizzes.id) '
            . 'AND quizzes.end_time < ?'
            . ') OR ('
            . 'EXISTS (SELECT 1 FROM group_quiz WHERE group_quiz.quiz_id = quizzes.id) '
            . 'AND NOT EXISTS (SELECT 1 FROM group_quiz WHERE group_quiz.quiz_id = quizzes.id AND group_quiz.end_time >= ?)'
            . '))';

        $upcomingSql = '(('
            . 'NOT EXISTS (SELECT 1 FROM group_quiz WHERE group_quiz.quiz_id = quizzes.id) '
            . 'AND quizzes.start_time > ?'
            . ') OR ('
            . 'EXISTS (SELECT 1 FROM group_quiz WHERE group_quiz.quiz_id = quizzes.id) '
            . 'AND NOT EXISTS (SELECT 1 FROM group_quiz WHERE group_quiz.quiz_id = quizzes.id AND group_quiz.start_time <= ?)'
            . '))';

        $startedSql = '(('
            . 'NOT EXISTS (SELECT 1 FROM group_quiz WHERE group_quiz.quiz_id = quizzes.id) '
            . 'AND quizzes.start_time <= ?'
            . ') OR EXISTS ('
            . 'SELECT 1 FROM group_quiz WHERE group_quiz.quiz_id = quizzes.id AND group_quiz.start_time <= ?'
            . '))';

        $query = Quiz::query()
            ->select([
                'quizzes.id',
                'quizzes.subject_id',
                'quizzes.user_id',
                'quizzes.title',
                'quizzes.start_time',
                'quizzes.end_time',
                'quizzes.duration_minutes',
                'quizzes.is_active',
                'quizzes.total_score',
                'quizzes.attempts_count',
                'quizzes.created_at',
            ])
            ->selectRaw("CASE WHEN {$liveNowSql} THEN 1 ELSE 0 END as is_live_now", [$nowStr, $nowStr, $nowStr, $nowStr])
            ->selectRaw("CASE WHEN {$endedSql} THEN 1 ELSE 0 END as is_schedule_ended", [$nowStr, $nowStr])
            ->with([
                'user:id,name',
                'subject:id,name',
            ])
            ->withCount([
                'questions',
                'groups',
                'attempts as live_attempts_count' => fn ($q) => $q->live()->where('quiz_attempts.status', 'started'),
            ]);

        if ($search !== '') {
            $safe = addcslashes($search, '%_\\');

            $query->where(function ($q) use ($safe) {
                $q->where('quizzes.title', 'like', "%{$safe}%")
                    ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$safe}%"));
            });
        }

        if ($teacherId !== null) {
            $query->where('quizzes.user_id', $teacherId);
        }

        if ($status === 'active') {
            $query->where('quizzes.is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('quizzes.is_active', false);
        }

        if ($dateFilter === 'active_now') {
            $query->whereRaw($liveNowSql, [$nowStr, $nowStr, $nowStr, $nowStr]);
        } elseif ($dateFilter === 'upcoming') {
            $query->whereRaw($upcomingSql, [$nowStr, $nowStr]);
        } elseif ($dateFilter === 'started') {
            $query->whereRaw($startedSql, [$nowStr, $nowStr]);
        } elseif ($dateFilter === 'ended') {
            $query->whereRaw($endedSql, [$nowStr, $nowStr]);
        }

        match ($sort) {
            'most_engaged' => $query->orderByDesc('quizzes.attempts_count')->orderByDesc('quizzes.id'),
            'most_questions' => $query->orderByDesc('questions_count')->orderByDesc('quizzes.id'),
            default => $query->orderByDesc('quizzes.created_at')->orderByDesc('quizzes.id'),
        };

        $quizzes = $query->paginate(20)->withQueryString();
        $hasFilters = $search !== '' || $teacherId !== null || $status !== null || $dateFilter !== null || $sort !== 'latest';

        $overview = Cache::remember('admin:quizzes_overview_stats:v3', 30, function () use ($nowStr, $liveNowSql) {
            $agg = DB::table('quizzes')
                ->whereNull('deleted_at')
                ->selectRaw(
                    'COUNT(*) as total_count, '
                    . 'SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_count, '
                    . 'SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as inactive_count, '
                    . "SUM(CASE WHEN {$liveNowSql} THEN 1 ELSE 0 END) as live_now_count",
                    [$nowStr, $nowStr, $nowStr, $nowStr]
                )
                ->first();

            return [
                'total_count' => (int) ($agg->total_count ?? 0),
                'active_count' => (int) ($agg->active_count ?? 0),
                'inactive_count' => (int) ($agg->inactive_count ?? 0),
                'live_now_count' => (int) ($agg->live_now_count ?? 0),
            ];
        });

        // Scalable: never load all teachers into memory or HTML; only hydrate the selected one.
        $selectedTeacher = $teacherId !== null
            ? User::where('role', 'teacher')->select(['id', 'name'])->find($teacherId)
            : null;

        return view('admin.platform.quizzes', compact('quizzes', 'selectedTeacher', 'overview', 'hasFilters', 'sort'));
    }

    public function searchQuizTeachers(Request $request)
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $term = isset($validated['q']) ? trim($validated['q']) : '';

        $query = User::query()
            ->where('role', 'teacher')
            ->select(['id', 'name']);

        if ($term !== '') {
            $safe = addcslashes($term, '%_\\');
            $query->where('name', 'like', "%{$safe}%");
        }

        $teachers = $query
            ->orderBy('name')
            ->limit(15)
            ->get()
            ->map(fn (User $teacher) => [
                'id' => $teacher->id,
                'name' => $teacher->name,
            ]);

        return response()->json(['data' => $teachers]);
    }

    public function quizDetails(Request $request, Quiz $quiz)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['submitted', 'timed_out', 'started', 'absent'])],
        ]);

        $search = isset($validated['search']) ? trim($validated['search']) : '';
        $statusFilter = $validated['status'] ?? null;

        $quiz->load([
            'subject:id,name,user_id',
            'subject.user:id,name',
            'user:id,name',
        ])->loadCount(['questions', 'groups']);

        $maxScore = (float) ($quiz->total_score > 0
            ? $quiz->total_score
            : $quiz->questions()->sum('points'));

        $attemptsQuery = $quiz->attempts()
            ->select(['id', 'quiz_id', 'student_id', 'score', 'status', 'is_completed', 'started_at', 'submitted_at'])
            ->with('student:id,full_name,phone');

        if ($search !== '') {
            $safe = addcslashes($search, '%_\\');
            $isPhoneQuery = (bool) preg_match('/^[0-9+\s-]+$/', $search);

            $attemptsQuery->whereHas('student', function ($sq) use ($safe, $isPhoneQuery) {
                if ($isPhoneQuery) {
                    $sq->where('phone', 'like', "{$safe}%");
                } else {
                    $sq->where('full_name', 'like', "%{$safe}%")
                        ->orWhere('phone', 'like', "{$safe}%");
                }
            });
        }

        if ($statusFilter !== null) {
            $attemptsQuery->where('status', $statusFilter);
        }

        $attempts = $attemptsQuery
            ->orderByDesc('started_at')
            ->orderByDesc('id')
            ->paginate(50)
            ->withQueryString();

        $nowStr = \Carbon\Carbon::now()->toDateTimeString();
        $isSqlite = DB::getDriverName() === 'sqlite';
        $liveTimeExpr = $isSqlite
            ? "datetime(quiz_attempts.started_at, '+' || ? || ' minutes') > ?"
            : 'DATE_ADD(quiz_attempts.started_at, INTERVAL ? MINUTE) > ?';

        $aggregates = DB::table('quiz_attempts')
            ->where('quiz_id', $quiz->id)
            ->selectRaw(
                "SUM(CASE WHEN status != 'absent' THEN 1 ELSE 0 END) as total, "
                . "COUNT(DISTINCT CASE WHEN status != 'absent' THEN student_id ELSE NULL END) as unique_students, "
                . "SUM(CASE WHEN is_completed = 1 AND status IN ('submitted', 'timed_out') THEN 1 ELSE 0 END) as completed, "
                . "SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_count, "
                . "SUM(CASE WHEN is_completed = 0 AND status = 'started' AND started_at <= ? AND {$liveTimeExpr} THEN 1 ELSE 0 END) as live_now, "
                . "AVG(CASE WHEN is_completed = 1 AND status IN ('submitted', 'timed_out') AND score IS NOT NULL THEN score ELSE NULL END) as avg_score",
                [$nowStr, (int) $quiz->duration_minutes, $nowStr]
            )
            ->first();

        $stats = [
            'total' => (int) ($aggregates->total ?? 0),
            'unique_students' => (int) ($aggregates->unique_students ?? 0),
            'completed' => (int) ($aggregates->completed ?? 0),
            'absent_count' => (int) ($aggregates->absent_count ?? 0),
            'live_now' => (int) ($aggregates->live_now ?? 0),
            'avg_score' => $aggregates->avg_score !== null ? (float) $aggregates->avg_score : null,
        ];

        $hasFilters = $search !== '' || $statusFilter !== null;

        return view('admin.platform.quiz_details', compact('quiz', 'attempts', 'stats', 'maxScore', 'hasFilters'));
    }

    public function assignments(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'teacher_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('role', 'teacher'),
            ],
            'status' => ['nullable', Rule::in(['open', 'upcoming', 'closed'])],
            'grading_mode' => ['nullable', Rule::in(['structured', 'manual', 'ai'])],
        ]);

        $search = isset($validated['search']) ? trim($validated['search']) : '';
        $teacherId = $validated['teacher_id'] ?? null;
        $status = $validated['status'] ?? null;
        $gradingMode = $validated['grading_mode'] ?? null;
        $now = \Carbon\Carbon::now();

        $query = Assignment::query()
            ->select([
                'assignments.id',
                'assignments.user_id',
                'assignments.subject_id',
                'assignments.title',
                'assignments.grading_mode',
                'assignments.start_time',
                'assignments.due_time',
                'assignments.total_points',
                'assignments.is_active',
                'assignments.created_at',
            ])
            ->with([
                'subject:id,name',
                'teacher:id,name',
            ])
            ->withCount([
                'submissions as total_submissions',
                'submissions as graded_submissions' => function ($q) {
                    $q->whereIn('status', ['graded', 'missed']);
                },
            ]);

        if ($search !== '') {
            $safe = addcslashes($search, '%_\\');
            $query->where(function ($q) use ($safe) {
                $q->where('assignments.title', 'like', "%{$safe}%")
                    ->orWhereHas('teacher', fn ($tq) => $tq->where('name', 'like', "%{$safe}%"));
            });
        }

        if ($teacherId !== null) {
            $query->where('assignments.user_id', $teacherId);
        }

        if ($gradingMode !== null) {
            $query->where('assignments.grading_mode', $gradingMode);
        }

        if ($status === 'open') {
            $query->where('assignments.is_active', true)
                ->where('assignments.start_time', '<=', $now)
                ->where('assignments.due_time', '>=', $now);
        } elseif ($status === 'upcoming') {
            $query->where('assignments.is_active', true)
                ->where('assignments.start_time', '>', $now);
        } elseif ($status === 'closed') {
            $query->where(function ($q) use ($now) {
                $q->where('assignments.is_active', false)
                    ->orWhere('assignments.due_time', '<', $now);
            });
        }

        $assignments = $query
            ->orderByDesc('assignments.due_time')
            ->orderByDesc('assignments.id')
            ->paginate(20)
            ->withQueryString();

        $hasFilters = $search !== '' || $teacherId !== null || $status !== null || $gradingMode !== null;

        $overview = Cache::remember('admin:assignments_overview_stats:v1', 30, function () use ($now) {
            $nowStr = $now->toDateTimeString();
            $agg = DB::table('assignments')
                ->whereNull('deleted_at')
                ->selectRaw(
                    'COUNT(*) as total_count, '
                    . 'SUM(CASE WHEN is_active = 1 AND start_time <= ? AND due_time >= ? THEN 1 ELSE 0 END) as open_count, '
                    . "SUM(CASE WHEN grading_mode = 'structured' THEN 1 ELSE 0 END) as structured_count, "
                    . "SUM(CASE WHEN grading_mode = 'ai' THEN 1 ELSE 0 END) as ai_count",
                    [$nowStr, $nowStr]
                )
                ->first();

            return [
                'total_count' => (int) ($agg->total_count ?? 0),
                'open_count' => (int) ($agg->open_count ?? 0),
                'structured_count' => (int) ($agg->structured_count ?? 0),
                'ai_count' => (int) ($agg->ai_count ?? 0),
            ];
        });

        $accessMode = \App\Services\AssignmentsAccessService::mode();
        $pilotTeacherIds = \App\Services\AssignmentsAccessService::pilotTeacherIds();
        $pilotTeachers = ! empty($pilotTeacherIds)
            ? User::where('role', 'teacher')->whereIn('id', $pilotTeacherIds)->select(['id', 'name'])->orderBy('name')->get()
            : collect();

        $selectedTeacher = $teacherId !== null
            ? User::where('role', 'teacher')->select(['id', 'name'])->find($teacherId)
            : null;

        return view('admin.platform.assignments', compact(
            'assignments',
            'selectedTeacher',
            'overview',
            'hasFilters',
            'accessMode',
            'pilotTeachers'
        ));
    }

    public function updateAssignmentsAccess(Request $request)
    {
        $validated = $request->validate([
            'mode' => ['required', Rule::in(\App\Services\AssignmentsAccessService::MODES)],
            'pilot_teacher_ids' => ['nullable', 'array', 'max:200'],
            'pilot_teacher_ids.*' => ['integer', 'distinct'],
        ]);

        $pilotIds = array_values(array_unique(array_map('intval', $validated['pilot_teacher_ids'] ?? [])));
        if (! empty($pilotIds)) {
            $validCount = User::query()
                ->where('role', 'teacher')
                ->whereIn('id', $pilotIds)
                ->count();

            if ($validCount !== count($pilotIds)) {
                return back()->withErrors([
                    'pilot_teacher_ids' => __('One or more selected teachers are invalid.'),
                ]);
            }
        }

        \App\Services\AssignmentsAccessService::saveSettings(
            $validated['mode'],
            $pilotIds
        );

        Cache::forget('admin:assignments_overview_stats:v1');

        return back()->with('success', __('Assignments access settings updated successfully.'));
    }

    /**
     * Stream an anonymized CSV dataset of assignments & submissions for future ML/AI model training.
     * Uses chunkById(200) so memory stays constant even with hundreds of thousands of rows.
     * Excludes student PII (names, phones, emails).
     */
    public function exportAssignmentsDataset()
    {
        $filename = 'assignments-training-dataset-' . \Carbon\Carbon::now()->format('Y-m-d') . '.csv';

        $sanitizeCsvCell = static function (mixed $value): string {
            $str = (string) ($value ?? '');
            if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                return "'" . $str;
            }

            return $str;
        };

        return response()->streamDownload(function () use ($sanitizeCsvCell) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM so Excel displays Arabic cleanly
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'assignment_id',
                'assignment_title',
                'subject_name',
                'description',
                'instructions',
                'grading_mode',
                'total_points',
                'question_attachment_path',
                'model_answer',
                'structured_answer_key',
                'submission_id',
                'submission_status',
                'student_answers',
                'submission_file_path',
                'submission_file_url',
                'score',
                'is_manually_graded',
                'teacher_feedback',
                'submitted_at',
                'graded_at',
            ]);

            \App\Models\AssignmentSubmission::query()
                ->select([
                    'id',
                    'assignment_id',
                    'status',
                    'student_answers',
                    'file_path',
                    'is_file_deleted',
                    'score',
                    'is_manually_graded',
                    'teacher_feedback',
                    'submitted_at',
                    'graded_at',
                ])
                ->with([
                    'assignment:id,subject_id,title,description,instructions,grading_mode,total_points,attachment_path,model_answer,structured_answer_key',
                    'assignment.subject:id,name',
                ])
                ->chunkById(200, function ($submissions) use ($out, $sanitizeCsvCell) {
                    foreach ($submissions as $sub) {
                        $assignment = $sub->assignment;
                        $filePath = $sub->is_file_deleted ? '' : (string) ($sub->file_path ?? '');
                        $fileUrl = ($filePath !== '' && $assignment)
                            ? route('admin.platform.assignments.submissions.file', [$assignment->id, $sub->id])
                            : '';
                        fputcsv($out, [
                            $assignment?->id ?? '',
                            $sanitizeCsvCell($assignment?->title),
                            $sanitizeCsvCell($assignment?->subject?->name),
                            $sanitizeCsvCell($assignment?->description),
                            $sanitizeCsvCell($assignment?->instructions),
                            $sanitizeCsvCell($assignment?->grading_mode),
                            $assignment?->total_points ?? '',
                            $sanitizeCsvCell($assignment?->attachment_path),
                            $sanitizeCsvCell($assignment?->model_answer),
                            $sanitizeCsvCell($assignment?->structured_answer_key),
                            $sub->id,
                            $sanitizeCsvCell($sub->status),
                            $sanitizeCsvCell($sub->student_answers),
                            $sanitizeCsvCell($filePath),
                            $sanitizeCsvCell($fileUrl),
                            $sub->score ?? '',
                            $sub->is_manually_graded ? '1' : '0',
                            $sanitizeCsvCell($sub->teacher_feedback),
                            $sub->submitted_at?->toDateTimeString() ?? '',
                            $sub->graded_at?->toDateTimeString() ?? '',
                        ]);
                    }
                });

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function assignmentDetails(Assignment $assignment)
    {
        $assignment->load([
            'teacher:id,name',
            'subject:id,name,user_id',
        ]);

        $submissions = $assignment->submissions()
            ->select([
                'id',
                'assignment_id',
                'student_id',
                'student_answers',
                'file_path',
                'is_file_deleted',
                'status',
                'score',
                'is_manually_graded',
                'teacher_feedback',
                'submitted_at',
                'graded_at',
            ])
            ->with('student:id,full_name,phone')
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.platform.assignment_details', compact('assignment', 'submissions'));
    }

    public function previewAssignmentSubmission(Assignment $assignment, \App\Models\AssignmentSubmission $submission)
    {
        abort_unless((int) $submission->assignment_id === (int) $assignment->id, 404);
        abort_if($submission->is_file_deleted || empty($submission->file_path), 404);

        $relativePath = ltrim(str_replace('\\', '/', (string) $submission->file_path), '/');
        abort_if(str_contains($relativePath, '..') || ! str_starts_with($relativePath, 'assignments/'), 403);

        $disk = null;
        if (\Storage::disk('local')->exists($relativePath)) {
            $disk = \Storage::disk('local');
        } elseif (\Storage::disk('public')->exists($relativePath)) {
            $disk = \Storage::disk('public');
        }

        abort_if($disk === null, 404);

        return response()->file($disk->path($relativePath), [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function quizAnalysis(Quiz $quiz)
    {
        $quiz->load([
            'subject:id,name,user_id',
            'subject.user:id,name',
            'user:id,name',
            'questions:id,quiz_id,question_text,image_path,question_order,type,points',
            'questions.options:id,quiz_question_id,option_text,is_correct',
        ]);

        // Aggregate all counts in SQL — never load raw QuizResponse models into PHP memory.
        $totalParticipants = (int) DB::table('quiz_attempts')
            ->where('quiz_id', $quiz->id)
            ->where('status', '!=', 'absent')
            ->count();

        $optionCounts = DB::table('quiz_responses')
            ->join('quiz_attempts', 'quiz_attempts.id', '=', 'quiz_responses.quiz_attempt_id')
            ->where('quiz_attempts.quiz_id', $quiz->id)
            ->where('quiz_attempts.status', '!=', 'absent')
            ->whereNotNull('quiz_responses.quiz_option_id')
            ->groupBy('quiz_responses.quiz_question_id', 'quiz_responses.quiz_option_id')
            ->selectRaw('quiz_responses.quiz_question_id, quiz_responses.quiz_option_id, COUNT(*) as total')
            ->get()
            ->groupBy('quiz_question_id');

        // Essay question aggregates (counts non-empty text_response rows per question)
        $essayQuestionIds = $quiz->questions
            ->filter(fn ($q) => ($q->type ?? 'multiple_choice') === 'essay')
            ->pluck('id')
            ->all();

        $essayStatsByQuestion = collect();
        if (! empty($essayQuestionIds)) {
            $essayStatsByQuestion = DB::table('quiz_responses')
                ->join('quiz_attempts', 'quiz_attempts.id', '=', 'quiz_responses.quiz_attempt_id')
                ->join('quiz_questions', 'quiz_questions.id', '=', 'quiz_responses.quiz_question_id')
                ->where('quiz_attempts.quiz_id', $quiz->id)
                ->where('quiz_attempts.status', '!=', 'absent')
                ->whereIn('quiz_responses.quiz_question_id', $essayQuestionIds)
                ->whereNotNull('quiz_responses.text_response')
                ->whereRaw("TRIM(quiz_responses.text_response) != ''")
                ->groupBy('quiz_responses.quiz_question_id')
                ->selectRaw(
                    'quiz_responses.quiz_question_id, '
                    . 'COUNT(*) as total_responses, '
                    . 'SUM(CASE WHEN quiz_responses.score IS NOT NULL AND quiz_questions.points > 0 AND quiz_responses.score >= quiz_questions.points THEN 1 ELSE 0 END) as correct_count, '
                    . 'SUM(CASE WHEN quiz_responses.score IS NOT NULL AND quiz_questions.points > 0 AND quiz_responses.score > 0 AND quiz_responses.score < quiz_questions.points THEN 1 ELSE 0 END) as partial_count, '
                    . 'SUM(CASE WHEN quiz_responses.score IS NOT NULL AND quiz_responses.score <= 0 THEN 1 ELSE 0 END) as incorrect_count, '
                    . 'SUM(CASE WHEN quiz_responses.score IS NULL THEN 1 ELSE 0 END) as pending_count'
                )
                ->get()
                ->keyBy('quiz_question_id');
        }

        // Multi-select exact-set matching computed PURELY inside SQL:
        // returns at most 1 row per multi-select question regardless of student count.
        $multiSelectCorrectSets = $quiz->questions
            ->filter(fn ($q) => ($q->type ?? 'multiple_choice') !== 'essay' && $q->options->where('is_correct', true)->count() > 1)
            ->mapWithKeys(fn ($q) => [
                $q->id => $q->options->where('is_correct', true)->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->implode(','),
            ]);

        $multiSelectStats = [];
        if ($multiSelectCorrectSets->isNotEmpty()) {
            $isSqlite = DB::getDriverName() === 'sqlite';
            $questionIds = $multiSelectCorrectSets->keys()->map(fn ($id) => (int) $id)->values()->all();

            $caseWhenParts = [];
            $caseBindings = [];
            foreach ($multiSelectCorrectSets as $qId => $correctCsv) {
                $caseWhenParts[] = 'WHEN quiz_question_id = ? AND selected_ids = ? THEN 1';
                $caseBindings[] = (int) $qId;
                $caseBindings[] = $correctCsv;
            }
            $correctCaseSql = 'CASE ' . implode(' ', $caseWhenParts) . ' ELSE 0 END';

            if ($isSqlite) {
                // SQLite does not support ORDER BY inside GROUP_CONCAT; pre-sort distinct pairs in subquery.
                $sortedPairs = DB::table('quiz_responses')
                    ->join('quiz_attempts', 'quiz_attempts.id', '=', 'quiz_responses.quiz_attempt_id')
                    ->where('quiz_attempts.quiz_id', $quiz->id)
                    ->where('quiz_attempts.status', '!=', 'absent')
                    ->whereIn('quiz_responses.quiz_question_id', $questionIds)
                    ->whereNotNull('quiz_responses.quiz_option_id')
                    ->select(['quiz_responses.quiz_question_id', 'quiz_responses.quiz_attempt_id', 'quiz_responses.quiz_option_id'])
                    ->distinct()
                    ->orderBy('quiz_responses.quiz_option_id');

                $attemptSetsSub = DB::query()
                    ->fromSub($sortedPairs, 'sorted_pairs')
                    ->groupBy('quiz_question_id', 'quiz_attempt_id')
                    ->selectRaw('quiz_question_id, quiz_attempt_id, GROUP_CONCAT(quiz_option_id) as selected_ids');
            } else {
                $attemptSetsSub = DB::table('quiz_responses')
                    ->join('quiz_attempts', 'quiz_attempts.id', '=', 'quiz_responses.quiz_attempt_id')
                    ->where('quiz_attempts.quiz_id', $quiz->id)
                    ->where('quiz_attempts.status', '!=', 'absent')
                    ->whereIn('quiz_responses.quiz_question_id', $questionIds)
                    ->whereNotNull('quiz_responses.quiz_option_id')
                    ->groupBy('quiz_responses.quiz_question_id', 'quiz_responses.quiz_attempt_id')
                    ->selectRaw("quiz_responses.quiz_question_id, quiz_responses.quiz_attempt_id, GROUP_CONCAT(DISTINCT quiz_responses.quiz_option_id ORDER BY quiz_responses.quiz_option_id ASC SEPARATOR ',') as selected_ids");
            }

            $rows = DB::query()
                ->fromSub($attemptSetsSub, 'attempt_sets')
                ->groupBy('quiz_question_id')
                ->selectRaw("quiz_question_id, COUNT(*) as total_responses, SUM({$correctCaseSql}) as correct_count", $caseBindings)
                ->get();

            foreach ($rows as $row) {
                $multiSelectStats[(int) $row->quiz_question_id] = [
                    'total' => (int) $row->total_responses,
                    'correct' => (int) $row->correct_count,
                ];
            }
        }

        $questionsData = $quiz->questions->map(function ($question) use ($optionCounts, $essayStatsByQuestion, $multiSelectStats, $multiSelectCorrectSets) {
            if (($question->type ?? 'multiple_choice') === 'essay') {
                $essayAgg = $essayStatsByQuestion->get($question->id);
                $totalResponses = (int) ($essayAgg->total_responses ?? 0);
                $correctCount = (int) ($essayAgg->correct_count ?? 0);
                $partialCount = (int) ($essayAgg->partial_count ?? 0);
                $incorrectCount = (int) ($essayAgg->incorrect_count ?? 0);
                $pendingCount = (int) ($essayAgg->pending_count ?? 0);

                return (object) [
                    'id' => $question->id,
                    'text' => $question->question_text,
                    'image_path' => $question->image_path,
                    'correct_count' => $correctCount,
                    'partial_count' => $partialCount,
                    'incorrect_count' => $incorrectCount,
                    'pending_count' => $pendingCount,
                    'options_stats' => collect(),
                    'total_responses' => $totalResponses,
                ];
            }

            $countsForQuestion = ($optionCounts->get($question->id) ?? collect())
                ->pluck('total', 'quiz_option_id');

            $optionsStats = $question->options->map(function ($option) use ($countsForQuestion) {
                return (object) [
                    'text' => $option->option_text,
                    'is_correct' => (bool) $option->is_correct,
                    'count' => (int) ($countsForQuestion->get($option->id) ?? 0),
                ];
            });

            if ($multiSelectCorrectSets->has($question->id)) {
                $ms = $multiSelectStats[$question->id] ?? ['total' => 0, 'correct' => 0];
                $totalResponses = $ms['total'];
                $correctCount = $ms['correct'];
            } else {
                $totalResponses = (int) $countsForQuestion->sum();
                $correctOptionId = $question->options->firstWhere('is_correct', true)?->id;
                $correctCount = $correctOptionId !== null ? (int) ($countsForQuestion->get($correctOptionId) ?? 0) : 0;
            }

            return (object) [
                'id' => $question->id,
                'text' => $question->question_text,
                'image_path' => $question->image_path,
                'correct_count' => $correctCount,
                'incorrect_count' => max($totalResponses - $correctCount, 0),
                'options_stats' => $optionsStats,
                'total_responses' => $totalResponses,
            ];
        });

        return view('admin.platform.quiz_analysis', compact('quiz', 'questionsData', 'totalParticipants'));
    }

    public function quizAttemptDetails(Quiz $quiz, \App\Models\QuizAttempt $attempt)
    {
        abort_if((int) $attempt->quiz_id !== (int) $quiz->id, 404);

        $attempt->setRelation('quiz', $quiz);
        $attempt->load([
            'student:id,full_name,phone',
            'responses:id,quiz_attempt_id,quiz_question_id,quiz_option_id,text_response,score,ai_feedback,is_manually_graded',
        ]);

        $questions = $attempt->randomizedQuestions();
        $responsesByQuestion = $attempt->responses->groupBy('quiz_question_id');
        $scoringByQuestion = $attempt->questionScoringResults()->keyBy('question_id');

        $maxScore = (float) ($quiz->total_score > 0
            ? $quiz->total_score
            : $questions->sum('points'));

        $correctAnswersCount = (int) $scoringByQuestion->where('is_correct', true)->count();

        return view('admin.platform.quiz_attempt_details', compact(
            'quiz',
            'attempt',
            'questions',
            'responsesByQuestion',
            'scoringByQuestion',
            'maxScore',
            'correctAnswersCount'
        ));
    }

    public function toggleQuizStatus(Quiz $quiz)
    {
        $isActive = ! $quiz->is_active;

        DB::transaction(function () use ($quiz, $isActive): void {
            $quiz->update(['is_active' => $isActive]);

            if (! $isActive) {
                // Force submit all incomplete attempts in bounded chunks to avoid memory spikes
                $now = \Carbon\Carbon::now();
                $quiz->attempts()
                    ->where('is_completed', false)
                    ->with('quiz:id,total_score')
                    ->chunkById(100, function ($attempts) use ($now) {
                        foreach ($attempts as $attempt) {
                            $attempt->update([
                                'score'        => $attempt->calculateScore(),
                                'is_completed' => true,
                                'submitted_at' => $now,
                                'status'       => 'timed_out',
                            ]);
                        }
                    });
            }
        });

        Cache::forget('admin:quizzes_overview_stats');
        Cache::forget('admin:quizzes_overview_stats:v2');
        Cache::forget('admin:quizzes_overview_stats:v3');

        return back()->with('success', 'تم ' . ($isActive ? 'تفعيل' : 'إلغاء تفعيل') . ' الكويز بنجاح. ' . (!$isActive ? 'وتم إغلاق الكويز وإنهاء كافة محاولات الطلاب النشطة حالياً فوراً.' : ''));
    }

    public function resetQuizAttempts(Quiz $quiz)
    {
        DB::transaction(function () use ($quiz): void {
            $quiz->attempts()->delete();
            DB::table('quizzes')->where('id', $quiz->id)->update(['attempts_count' => 0]);
        });
        Cache::forget($quiz->public_cache_key);
        Cache::forget('admin:quizzes_overview_stats');
        Cache::forget('admin:quizzes_overview_stats:v2');
        Cache::forget('admin:quizzes_overview_stats:v3');

        return back()->with('success', 'تم تصفير جميع محاولات الكويز بنجاح.');
    }

    public function materials(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'teacher_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('role', 'teacher'),
            ],
            'type' => ['nullable', Rule::in(['pdf', 'image', 'youtube_video', 'bunny_video'])],
            'status' => ['nullable', Rule::in(['active', 'disabled'])],
            'sort' => ['nullable', Rule::in(['latest', 'largest', 'most_viewed'])],
        ]);

        $search = isset($validated['search']) ? trim($validated['search']) : '';
        $teacherId = $validated['teacher_id'] ?? null;
        $type = $validated['type'] ?? null;
        $status = $validated['status'] ?? null;
        $sort = $validated['sort'] ?? 'latest';

        $query = Material::query()
            ->select(['id', 'subject_id', 'playlist_id', 'name', 'file_path', 'file_type', 'provider', 'external_video_id', 'video_status', 'file_size_bytes', 'public_token', 'is_active', 'created_at'])
            ->with([
                'subject:id,name,user_id',
                'subject.user:id,name,email',
                'playlist:id,name',
            ])
            ->withCount('views');

        if ($search !== '') {
            $safe = addcslashes($search, '%_\\');
            $isEmailQuery = str_contains($search, '@');

            $query->where(function ($q) use ($safe, $isEmailQuery) {
                if ($isEmailQuery) {
                    $q->whereHas('subject.user', fn ($uq) => $uq->where('email', 'like', "{$safe}%"));
                } else {
                    $q->where('name', 'like', "%{$safe}%")
                        ->orWhereHas('subject.user', function ($uq) use ($safe) {
                            $uq->where('name', 'like', "%{$safe}%")
                                ->orWhere('email', 'like', "{$safe}%");
                        });
                }
            });
        }

        if ($teacherId !== null) {
            $query->whereHas('subject', fn ($q) => $q->where('user_id', $teacherId));
        }

        if ($type !== null) {
            $query->where('file_type', $type);
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'disabled') {
            $query->where('is_active', false);
        }

        match ($sort) {
            'largest' => $query->orderByDesc('file_size_bytes')->orderByDesc('created_at'),
            'most_viewed' => $query->orderByDesc('views_count')->orderByDesc('created_at'),
            default => $query->latest('created_at'),
        };

        $materials = $query->paginate(20)->withQueryString();

        // Backfill missing legacy file sizes only for this bounded page of results.
        // This keeps the admin stats useful without scanning storage for every asset.
        $legacyMaterials = $materials->getCollection()->filter(fn (Material $material) =>
            ! $material->isVideo()
            && $material->file_size_bytes === null
            && filled($material->file_path)
            && ! preg_match('~^https?://~i', $material->file_path)
        );

        if ($legacyMaterials->isNotEmpty()) {
            $publicDisk = Storage::disk('public');

            foreach ($legacyMaterials as $material) {
                if (! $publicDisk->exists($material->file_path)) {
                    continue;
                }

                $material->file_size_bytes = (int) $publicDisk->size($material->file_path);
                $material->saveQuietly();
            }
        }

        $hasFilters = $search !== '' || $teacherId !== null || $type !== null || $status !== null || $sort !== 'latest';

        $overviewAgg = DB::table('materiales')
            ->selectRaw("
                COUNT(*) as total_count,
                COALESCE(SUM(CASE WHEN file_type NOT IN ('youtube_video', 'bunny_video') THEN COALESCE(file_size_bytes, 0) ELSE 0 END), 0) as total_storage_bytes,
                SUM(CASE WHEN file_type = 'bunny_video' THEN 1 ELSE 0 END) as bunny_videos_count,
                SUM(CASE WHEN file_type = 'youtube_video' THEN 1 ELSE 0 END) as youtube_videos_count,
                SUM(CASE WHEN file_type IN ('pdf', 'image') THEN 1 ELSE 0 END) as docs_count,
                SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as disabled_count
            ")
            ->first();

        $overview = [
            'total_count' => (int) ($overviewAgg->total_count ?? 0),
            'total_storage_bytes' => (int) ($overviewAgg->total_storage_bytes ?? 0),
            'bunny_videos_count' => (int) ($overviewAgg->bunny_videos_count ?? 0),
            'youtube_videos_count' => (int) ($overviewAgg->youtube_videos_count ?? 0),
            'docs_count' => (int) ($overviewAgg->docs_count ?? 0),
            'disabled_count' => (int) ($overviewAgg->disabled_count ?? 0),
        ];

        $topStorageTeachers = DB::table('materiales')
            ->join('subjects', 'subjects.id', '=', 'materiales.subject_id')
            ->join('users', 'users.id', '=', 'subjects.user_id')
            ->whereNull('subjects.deleted_at')
            ->whereNotIn('materiales.file_type', ['youtube_video', 'bunny_video'])
            ->whereNotNull('materiales.file_size_bytes')
            ->where('materiales.file_size_bytes', '>', 0)
            ->groupBy('users.id', 'users.name')
            ->selectRaw('users.id, users.name, SUM(materiales.file_size_bytes) as total_bytes')
            ->orderByDesc('total_bytes')
            ->limit(3)
            ->get();

        $teachers = Cache::remember(
            'admin:teachers_filter_list',
            300,
            fn () => User::where('role', 'teacher')
                ->select(['id', 'name'])
                ->orderBy('name')
                ->get()
        );

        $videoSystemActive = (string) \App\Models\Setting::get('video_system_active', '1') === '1';

        return view('admin.platform.materials', compact(
            'materials',
            'teachers',
            'videoSystemActive',
            'hasFilters',
            'sort',
            'overview',
            'topStorageTeachers'
        ));
    }

    public function previewMaterial(Material $material)
    {
        abort_if($material->isVideo(), 404);
        abort_unless($material->file_path, 404);

        $path = ltrim($material->file_path, '/');
        if (str_contains($path, '..') || str_contains($path, "\0")) {
            abort(400);
        }

        abort_unless(Storage::disk('public')->exists($path), 404);

        return Storage::disk('public')->response($path, basename($path), [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function toggleMaterialStatus(Material $material)
    {
        $material->update(['is_active' => !$material->is_active]);
        return back()->with('success', 'Material status updated successfully.');
    }

    public function toggleGlobalVideoSystem()
    {
        $current = \App\Models\Setting::get('video_system_active', '1');
        \App\Models\Setting::set('video_system_active', $current == '1' ? '0' : '1', 'video');
        
        return back()->with('success', 'Global video system status updated.');
    }

    public function destroyQuiz(Quiz $quiz)
    {
        $imagePaths = $quiz->questions()
            ->whereNotNull('image_path')
            ->where('image_path', '!=', '')
            ->pluck('image_path')
            ->filter(fn ($path) => is_string($path) && ! preg_match('~^https?://~i', $path))
            ->map(fn ($path) => ltrim($path, '/'))
            ->values()
            ->all();

        $publicCacheKey = $quiz->public_cache_key;
        $subjectId = (int) $quiz->subject_id;
        $quizId = (int) $quiz->id;

        DB::transaction(function () use ($quiz, $quizId) {
            DB::table('quiz_responses')
                ->whereIn('quiz_attempt_id', function ($sub) use ($quizId) {
                    $sub->select('id')
                        ->from('quiz_attempts')
                        ->where('quiz_id', $quizId);
                })
                ->delete();

            DB::table('quiz_attempts')->where('quiz_id', $quizId)->delete();
            $quiz->groups()->detach();

            DB::table('quiz_options')
                ->whereIn('quiz_question_id', function ($sub) use ($quizId) {
                    $sub->select('id')
                        ->from('quiz_questions')
                        ->where('quiz_id', $quizId);
                })
                ->delete();

            DB::table('quiz_questions')->where('quiz_id', $quizId)->delete();
            $quiz->forceDelete();
        });

        if (! empty($imagePaths)) {
            Storage::disk('public')->delete($imagePaths);
        }

        Cache::forget($publicCacheKey);
        Cache::forget('admin:quizzes_overview_stats');
        Cache::forget('admin:quizzes_overview_stats:v2');
        Cache::forget('admin:quizzes_overview_stats:v3');
        if ($subjectId > 0) {
            \App\Services\StudentPortalCache::forgetSubjectQuizzes($subjectId);
        }

        return back()->with('success', 'تم حذف الكويز نهائياً من المنصة.');
    }

    public function destroyMaterial(Material $material, \App\Services\BunnyStreamService $bunnyStream)
    {
        $bunnyDeleteFailed = false;
        if ($material->isBunnyVideo() && $bunnyStream->isConfigured()) {
            $deletedFromBunny = $bunnyStream->deleteVideo((string) $material->external_video_id);
            if (! $deletedFromBunny) {
                $bunnyDeleteFailed = true;
                \Illuminate\Support\Facades\Log::warning('Failed to delete Bunny Stream video while destroying material.', [
                    'material_id' => $material->id,
                    'external_video_id' => $material->external_video_id,
                ]);
            }
        }

        $filePathToDelete = (! $material->isVideo() && $material->file_path) ? $material->file_path : null;

        DB::transaction(function () use ($material): void {
            $material->views()->delete();
            $material->delete();
        });

        // Delete physical file only after DB commit succeeds (skip virtual bunny:// or external URLs)
        if ($filePathToDelete && \Storage::disk('public')->exists($filePathToDelete)) {
            \Storage::disk('public')->delete($filePathToDelete);
        }

        if ($bunnyDeleteFailed) {
            return back()->with('error', 'تم حذف السجل من المنصة لكن تعذّر حذف الفيديو من سيرفر Bunny. يرجى حذفه يدوياً من لوحة Bunny لتفادي استمرار تكلفة التخزين.');
        }

        return back()->with('success', 'Material/File deleted successfully from platform.');
    }

    public function students(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'teacher_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('role', 'teacher'),
            ],
        ]);

        $search = isset($validated['search']) ? trim($validated['search']) : '';
        $teacherId = $validated['teacher_id'] ?? null;

        $query = Student::query()
            ->select(['id', 'user_id', 'full_name', 'phone', 'created_at'])
            ->with('user:id,name,email')
            ->withCount('subjects');

        if ($search !== '') {
            $safe = addcslashes($search, '%_\\');
            $isPhoneQuery = (bool) preg_match('/^[0-9+\s-]+$/', $search);
            $isEmailQuery = str_contains($search, '@');

            $query->where(function ($q) use ($safe, $isPhoneQuery, $isEmailQuery) {
                if ($isPhoneQuery) {
                    // Prefix match so MySQL can use students_phone_index.
                    $q->where('phone', 'like', "{$safe}%");
                } elseif ($isEmailQuery) {
                    // Prefix match so MySQL can use users_email_unique index.
                    $q->whereHas('user', function ($uq) use ($safe) {
                        $uq->where('email', 'like', "{$safe}%");
                    });
                } else {
                    $q->where('full_name', 'like', "%{$safe}%")
                        ->orWhere('phone', 'like', "{$safe}%")
                        ->orWhereHas('user', function ($uq) use ($safe) {
                            $uq->where('email', 'like', "{$safe}%");
                        });
                }
            });
        }

        if ($teacherId !== null) {
            $query->where('user_id', $teacherId);
        }

        $students = $query->latest('created_at')->paginate(50)->withQueryString();
        $hasFilters = $search !== '' || $teacherId !== null;

        $totalStudents = Cache::remember(
            'admin:students_total_count',
            60,
            fn () => Student::count()
        );

        $teachers = Cache::remember(
            'admin:teachers_filter_list',
            300,
            fn () => User::where('role', 'teacher')
                ->select(['id', 'name'])
                ->orderBy('name')
                ->get()
        );

        return view('admin.platform.students', compact('students', 'teachers', 'totalStudents', 'hasFilters'));
    }

    public function studentDetails(Student $student)
    {
        $student->load([
            'user:id,name,email',
            'subjects' => fn ($q) => $q->select('subjects.id', 'subjects.name', 'subjects.user_id')->with('user:id,name'),
        ]);

        // Aggregate payments in SQL instead of loading all payment rows into PHP memory.
        $paymentSummary = $student->payments()
            ->selectRaw('type, SUM(amount) as total_amount')
            ->groupBy('type')
            ->pluck('total_amount', 'type')
            ->map(fn ($value) => (float) $value);

        $playlistTotal = (float) $student->playlistPayments()->sum('amount');

        $attemptAggregates = DB::table('quiz_attempts')
            ->leftJoin('quizzes', 'quizzes.id', '=', 'quiz_attempts.quiz_id')
            ->where('quiz_attempts.student_id', $student->id)
            ->selectRaw("
                SUM(CASE WHEN quiz_attempts.is_completed = 1 AND quiz_attempts.status IN ('submitted', 'timed_out') THEN 1 ELSE 0 END) as completed_attempts,
                AVG(CASE WHEN quiz_attempts.is_completed = 1 AND quiz_attempts.status IN ('submitted', 'timed_out') AND quiz_attempts.score IS NOT NULL AND quizzes.total_score > 0
                    THEN (quiz_attempts.score * 100.0) / quizzes.total_score
                    ELSE NULL END) as avg_score_percentage
            ")
            ->first();

        $recentAttempts = $student->quizAttempts()
            ->select(['id', 'quiz_id', 'student_id', 'score', 'status', 'is_completed', 'created_at'])
            ->with('quiz:id,title,total_score')
            ->latest('created_at')
            ->limit(10)
            ->get();

        $stats = [
            'total_paid' => (float) $paymentSummary->sum() + $playlistTotal,
            'subjects_count' => $student->subjects->count(),
            'quizzes_taken' => (int) ($attemptAggregates->completed_attempts ?? 0),
            'avg_score' => $attemptAggregates->avg_score_percentage !== null
                ? (float) $attemptAggregates->avg_score_percentage
                : null,
        ];

        return view('admin.platform.student_details', compact('student', 'stats', 'paymentSummary', 'playlistTotal', 'recentAttempts'));
    }

    public function subjects(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'teacher_id' => ['nullable', 'integer'],
        ]);

        $query = Subject::with('user:id,name,email')
            ->withCount(['students', 'quizzes', 'materials'])
            ->withSum('payments as total_revenue', 'amount')
            ->withSum('playlistPayments as playlist_revenue', 'amount');

        if (! empty($validated['search'])) {
            $safe = addcslashes(trim($validated['search']), '%_\\');
            $query->where('name', 'like', "%{$safe}%");
        }

        if (! empty($validated['teacher_id'])) {
            $query->where('user_id', (int) $validated['teacher_id']);
        }

        $subjects = $query->latest()->paginate(20)->withQueryString();
        $subjects->getCollection()->transform(function ($subject) {
            $subject->total_revenue = (int) ($subject->total_revenue ?? 0) + (int) ($subject->playlist_revenue ?? 0);

            return $subject;
        });

        return view('admin.platform.subjects', compact('subjects'));
    }
    public function subscriptions(Request $request)
    {
        $methods = ['instapay', 'vodafone_cash', 'cash', 'card', 'transfer', 'manual', 'others'];
        $statuses = ['paid', 'pending', 'failed'];

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'method' => ['nullable', Rule::in($methods)],
            'plan_id' => ['nullable', 'integer', Rule::exists('plans', 'id')],
            'status' => ['nullable', Rule::in($statuses)],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $search = isset($validated['search']) ? trim($validated['search']) : '';
        $method = $validated['method'] ?? null;
        $planId = $validated['plan_id'] ?? null;
        $status = $validated['status'] ?? null;
        $dateFrom = $validated['date_from'] ?? null;
        $dateTo = $validated['date_to'] ?? null;

        $query = Subscription::query()
            ->select([
                'id',
                'user_id',
                'plan_id',
                'amount',
                'method',
                'sender_reference',
                'receipt_path',
                'status',
                'admin_note',
                'started_at',
                'ended_at',
                'reviewed_at',
                'created_at',
            ])
            ->with([
                'user:id,name,email',
                'plan:id,name,duration_days',
            ]);

        if ($search !== '') {
            $safe = addcslashes($search, '%_\\');
            $query->where(function ($outer) use ($safe) {
                $outer->where('sender_reference', 'like', "{$safe}%")
                    ->orWhereHas('user', function ($q) use ($safe) {
                        $q->where('name', 'like', "%{$safe}%")
                            ->orWhere('email', 'like', "{$safe}%");
                    });
            });
        }

        if ($method !== null) {
            $query->where('method', $method);
        }

        if ($planId !== null) {
            $query->where('plan_id', $planId);
        }

        if ($status !== null) {
            $query->where('status', $status);
        }

        // Range comparisons keep MySQL/SQLite created_at indexes usable (no DATE() wrapping).
        if ($dateFrom !== null) {
            $query->where('created_at', '>=', \Carbon\Carbon::parse($dateFrom)->startOfDay());
        }

        if ($dateTo !== null) {
            $query->where('created_at', '<=', \Carbon\Carbon::parse($dateTo)->endOfDay());
        }

        $hasFilters = $search !== '' || $method !== null || $planId !== null || $status !== null || $dateFrom !== null || $dateTo !== null;

        // Filtered revenue reflects the exact current view when filters are applied.
        $filteredRevenue = (float) (clone $query)->where('status', 'paid')->sum('amount');

        $subscriptions = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $plans = Cache::remember(
            'admin:plans_filter_list',
            300,
            fn () => Plan::select(['id', 'name'])->orderBy('name')->get()
        );

        $overview = Cache::remember('admin:subscriptions_overview_stats:v2', 30, function () {
            $agg = DB::table('subscriptions')
                ->whereNull('deleted_at')
                ->selectRaw("
                    COALESCE(SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END), 0) as total_revenue,
                    SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid_count,
                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count,
                    SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_count
                ")
                ->first();

            return [
                'total_revenue' => (float) ($agg->total_revenue ?? 0),
                'paid_count' => (int) ($agg->paid_count ?? 0),
                'pending_count' => (int) ($agg->pending_count ?? 0),
                'failed_count' => (int) ($agg->failed_count ?? 0),
            ];
        });

        $totalRevenue = $overview['total_revenue'];

        return view('admin.platform.subscriptions', compact(
            'subscriptions',
            'plans',
            'totalRevenue',
            'filteredRevenue',
            'overview',
            'hasFilters',
            'methods',
            'statuses'
        ));
    }

    public function subscriptionReceipt(Subscription $subscription)
    {
        abort_unless($subscription->receipt_path, 404);

        $path = ltrim($subscription->receipt_path, '/');
        if (str_contains($path, '..') || str_contains($path, "\0")) {
            abort(400);
        }

        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, basename($path), [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function approveSubscription(Subscription $subscription)
    {
        $result = DB::transaction(function () use ($subscription) {
            // Lock parent user row FIRST so concurrent approvals of two different
            // pending subscriptions for the same teacher are strictly serialized.
            $lockedUser = User::query()
                ->select(['id', 'plan_id', 'status'])
                ->whereKey($subscription->user_id)
                ->lockForUpdate()
                ->first();

            if (! $lockedUser) {
                return ['ok' => false, 'error' => __('Subscription plan or user record is missing.')];
            }

            $locked = Subscription::query()
                ->with(['plan:id,duration_days'])
                ->whereKey($subscription->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === 'paid') {
                return ['ok' => false, 'message' => __('This subscription is already active.')];
            }

            if ($locked->status !== 'pending') {
                return ['ok' => false, 'error' => __('Only pending subscriptions can be approved.')];
            }

            if (! $locked->plan) {
                return ['ok' => false, 'error' => __('Subscription plan or user record is missing.')];
            }

            if ($locked->coupon_id) {
                $lockedCoupon = \App\Models\Coupon::withTrashed()
                    ->whereKey($locked->coupon_id)
                    ->lockForUpdate()
                    ->first();

                if ($lockedCoupon) {
                    $paidCountExcludingCurrent = $lockedCoupon->subscriptions()
                        ->where('status', 'paid')
                        ->where('id', '!=', $locked->id)
                        ->count();

                    if ($paidCountExcludingCurrent >= (int) $lockedCoupon->max_redemptions) {
                        return ['ok' => false, 'error' => __('This coupon has already reached its maximum redemption limit.')];
                    }

                    if ($lockedCoupon->hasBeenUsedByUser($lockedUser, $locked->id)) {
                        return ['ok' => false, 'error' => __('This teacher has already redeemed this coupon.')];
                    }
                }
            }

            $now = \Carbon\Carbon::now();

            // Extend from current active end date so renewing teachers never lose remaining paid days.
            $activeEnd = Subscription::query()
                ->where('user_id', $locked->user_id)
                ->where('status', 'paid')
                ->where('id', '!=', $locked->id)
                ->where('ended_at', '>', $now)
                ->max('ended_at');

            $durationDays = max(1, (int) ($locked->duration_days_snapshot ?? $locked->plan->duration_days));
            $startedAt = $activeEnd ? \Carbon\Carbon::parse($activeEnd) : $now->copy();
            $endedAt = $startedAt->copy()->addDays($durationDays);

            $locked->update([
                'status' => 'paid',
                'started_at' => $startedAt,
                'ended_at' => $endedAt,
                'reviewed_at' => $now,
                'reviewed_by' => auth()->id(),
                'admin_note' => null,
            ]);

            // Only switch plan_id immediately when there is no currently running active subscription.
            // Future-queued renewals keep the active plan until their started_at arrives.
            $userUpdates = ['status' => 'active'];
            if (! $activeEnd) {
                $userUpdates['plan_id'] = $locked->plan_id;
            }
            $lockedUser->update($userUpdates);

            Cache::forget("user_subscription:{$locked->user_id}");
            Cache::forget('admin:subscriptions_overview_stats:v1');
            Cache::forget('admin:subscriptions_overview_stats:v2');
            Cache::forget(\App\Models\Coupon::STATS_CACHE_KEY);

            return ['ok' => true, 'message' => __('Subscription approved and teacher account activated.')];
        });

        if (! $result['ok']) {
            return isset($result['error'])
                ? back()->with('error', $result['error'])
                : back()->with('success', $result['message']);
        }

        return back()->with('success', $result['message']);
    }

    public function rejectSubscription(Request $request, Subscription $subscription)
    {
        $validated = $request->validate([
            'admin_note' => ['nullable', 'string', 'max:500'],
        ]);

        $result = DB::transaction(function () use ($subscription, $validated) {
            $locked = Subscription::query()
                ->whereKey($subscription->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'pending') {
                return ['ok' => false, 'error' => __('Only pending subscriptions can be rejected.')];
            }

            $locked->update([
                'status' => 'failed',
                'reviewed_at' => \Carbon\Carbon::now(),
                'reviewed_by' => auth()->id(),
                'admin_note' => $validated['admin_note'] ?? null,
            ]);

            Cache::forget('admin:subscriptions_overview_stats:v1');
            Cache::forget('admin:subscriptions_overview_stats:v2');

            return ['ok' => true];
        });

        if (! $result['ok']) {
            return back()->with('error', $result['error']);
        }

        return back()->with('success', __('Subscription marked as rejected.'));
    }
}
