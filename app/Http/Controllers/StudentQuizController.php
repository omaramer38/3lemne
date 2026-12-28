<?php

namespace App\Http\Controllers;

use App\Jobs\GradeEssayQuestionsJob;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizResponse;
use App\Models\Student;
use App\Models\Subject;
use App\Services\StudentPortalCache;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StudentQuizController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:student');
    }

    public function list(Subject $subject)
    {
        $student = $this->authorizedStudentForQuizSubject($subject);
        $student->loadMissing('subjects');

        $now = now();
        $rawQuizzes = $subject->quizzes()
            ->where('is_active', true)
            ->withCount('questions')
            ->with(['groups:id'])
            ->orderByDesc('start_time')
            ->get(['id', 'subject_id', 'title', 'description', 'start_time', 'end_time', 'duration_minutes', 'total_score', 'is_active'])
            ->filter(fn ($quiz) => $quiz->appliesToStudent($student))
            ->values();

        $quizIds = $rawQuizzes->pluck('id')->all();
        $studentAttempts = empty($quizIds)
            ? collect()
            : QuizAttempt::query()
                ->where('student_id', $student->id)
                ->whereIn('quiz_id', $quizIds)
                ->get(['id', 'quiz_id', 'score', 'is_completed', 'status', 'submitted_at'])
                ->keyBy('quiz_id');

        // Batch-compute correct answers count across ALL completed attempts (ZERO N+1!)
        $completedAttempts = $studentAttempts->filter(
            fn (QuizAttempt $a) => $a->is_completed && $a->status !== 'absent'
        );
        $correctCountsByAttemptId = $this->batchCorrectCounts($completedAttempts);

        $quizzes = $rawQuizzes
            ->map(function ($quiz) use ($student, $now, $studentAttempts, $correctCountsByAttemptId) {
                $attempt = $studentAttempts->get($quiz->id);
                $timing  = $quiz->getStudentTiming($student);
                $isUpcoming = $timing->start_time && $timing->start_time->gt($now);
                $isEnded = $timing->end_time && $timing->end_time->lt($now);
                $isOngoing = $timing->start_time && $timing->end_time && $now->between($timing->start_time, $timing->end_time);

                $isCompleted = $attempt && $attempt->is_completed && $attempt->status !== 'absent';
                $isInProgress = $attempt && ! $attempt->is_completed && $attempt->status !== 'absent';
                $isAbsent = $attempt && $attempt->status === 'absent';
                $canTake = $isOngoing && (! $attempt || $isAbsent || $isInProgress);
                $isMissed = ! $isCompleted && ! $isInProgress && ! $isUpcoming && ! $isOngoing && ! $isAbsent;

                // Cross-group anti-cheat reveal gate (same rule as result())
                $revealAfter = $timing->end_time;
                foreach ($quiz->groups as $group) {
                    if ($group->pivot?->end_time) {
                        $groupEnd = \Carbon\Carbon::parse($group->pivot->end_time);
                        if (! $revealAfter || $groupEnd->gt($revealAfter)) {
                            $revealAfter = $groupEnd;
                        }
                    }
                }
                $canRevealAnswers = $revealAfter ? $now->gt($revealAfter) : true;

                return [
                    'quiz'               => $quiz,
                    'attempt'            => $attempt,
                    'timing'             => $timing,
                    'can_take'           => (bool) $canTake,
                    'has_taken'          => (bool) $isCompleted,
                    'is_completed'       => (bool) $isCompleted,
                    'is_in_progress'     => (bool) $isInProgress,
                    'is_absent'          => (bool) $isAbsent,
                    'is_missed'          => (bool) $isMissed,
                    'is_upcoming'        => (bool) $isUpcoming,
                    'is_ended'           => (bool) $isEnded,
                    'can_reveal_answers' => (bool) $canRevealAnswers,
                    'correct_count'      => $isCompleted ? (int) ($correctCountsByAttemptId[$attempt->id] ?? 0) : 0,
                ];
            })
            ->values();

        return view('student.quizzes.list', compact('subject', 'quizzes'));
    }

    /**
     * Compute exact correct-answer counts for a collection of attempts in 3 flat queries (ZERO N+1).
     *
     * @param  \Illuminate\Support\Collection<int, QuizAttempt>  $attempts
     * @return array<int, int>
     */
    private function batchCorrectCounts($attempts): array
    {
        if ($attempts->isEmpty()) {
            return [];
        }

        $attemptIds = $attempts->pluck('id')->all();
        $quizIds = $attempts->pluck('quiz_id')->unique()->values()->all();

        $questionsByQuiz = DB::table('quiz_questions')
            ->whereIn('quiz_id', $quizIds)
            ->select(['id', 'quiz_id', 'points', 'type'])
            ->get()
            ->groupBy('quiz_id');

        $allQuestionIds = $questionsByQuiz->flatten(1)->pluck('id')->all();
        if (empty($allQuestionIds)) {
            return [];
        }

        $correctOptionsByQuestion = DB::table('quiz_options')
            ->whereIn('quiz_question_id', $allQuestionIds)
            ->where('is_correct', true)
            ->select(['quiz_question_id', 'id'])
            ->orderBy('id')
            ->get()
            ->groupBy('quiz_question_id')
            ->map(fn ($opts) => $opts->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->all());

        $responsesByAttempt = DB::table('quiz_responses')
            ->whereIn('quiz_attempt_id', $attemptIds)
            ->select(['quiz_attempt_id', 'quiz_question_id', 'quiz_option_id', 'score'])
            ->get()
            ->groupBy('quiz_attempt_id');

        $counts = [];
        foreach ($attempts as $attempt) {
            $questions = $questionsByQuiz->get($attempt->quiz_id) ?? collect();
            $responsesByQ = ($responsesByAttempt->get($attempt->id) ?? collect())->groupBy('quiz_question_id');
            $correct = 0;

            foreach ($questions as $q) {
                $qResponses = $responsesByQ->get($q->id);
                if (! $qResponses || $qResponses->isEmpty()) {
                    continue;
                }

                if ($q->type === 'essay') {
                    $maxPts = (float) ($q->points ?? 0);
                    $earned = (float) ($qResponses->first()->score ?? 0);
                    if ($maxPts > 0 && $earned >= $maxPts) {
                        $correct++;
                    }
                    continue;
                }

                $expected = $correctOptionsByQuestion->get($q->id) ?? [];
                $selected = $qResponses->pluck('quiz_option_id')
                    ->filter()
                    ->map(fn ($id) => (int) $id)
                    ->sort()
                    ->values()
                    ->all();

                if (! empty($expected) && $selected === $expected) {
                    $correct++;
                }
            }

            $counts[$attempt->id] = $correct;
        }

        return $counts;
    }

    public function start(Subject $subject, Quiz $quiz)
    {
        if (app(\App\Services\SystemLoadMonitor::class)->isQuizPaused()) {
            return back()->with('error', __('System is currently under high load. Please try again later.'));
        }

        $student = $this->authorizedStudentForQuizSubject($subject, $quiz);
        $student->loadMissing('subjects');

        if (! $quiz->is_active || ! $quiz->appliesToStudent($student) || ! $quiz->isOngoing($student)) {
            return back()->with('error', app()->getLocale() === 'ar'
                ? 'هذا الاختبار غير متاح حالياً.'
                : __('This quiz is not available at the moment.'));
        }

        $result = DB::transaction(function () use ($quiz, $subject, $student) {
            $existingAttempt = $quiz->attempts()
                ->where('student_id', $student->id)
                ->lockForUpdate()
                ->first();

            if ($existingAttempt) {
                // Allow resuming an incomplete attempt or taking after teacher extended an absent quiz
                if (! $existingAttempt->is_completed && $existingAttempt->status !== 'absent') {
                    return $existingAttempt;
                }

                if ($existingAttempt->status === 'absent') {
                    $existingAttempt->update([
                        'status' => null,
                        'is_completed' => false,
                        'started_at' => now(),
                        'submitted_at' => null,
                        'score' => 0,
                    ]);

                    return $existingAttempt;
                }

                return null;
            }

            return $quiz->attempts()->create([
                'student_id' => $student->id,
                'user_id' => $subject->user_id ?? $quiz->user_id,
                'started_at' => now(),
            ]);
        });

        if (! $result) {
            return back()->with('error', app()->getLocale() === 'ar'
                ? 'لقد قمت بأداء هذا الاختبار بالفعل.'
                : __('You have already taken this quiz.'));
        }

        return redirect()->route('quizzes.take', [$subject, $quiz, $result]);
    }

    public function take(Subject $subject, Quiz $quiz, QuizAttempt $attempt)
    {
        $student = $this->authorizedStudentForQuizSubject($subject, $quiz);

        if ((int) $attempt->student_id !== (int) $student->id || (int) $attempt->quiz_id !== (int) $quiz->id) {
            abort(403, 'Unauthorized');
        }

        if ($attempt->is_completed) {
            return redirect()->route('quizzes.result', [$subject, $quiz, $attempt]);
        }

        $startedAt = $attempt->started_at ?? now();
        $minutesElapsed = $startedAt->diffInMinutes(now());

        if (now()->greaterThan($attempt->allowedUntil())) {
            $attempt->update([
                'is_completed' => true,
                'submitted_at' => now(),
                'score' => $attempt->calculateScore(),
                'status' => 'timed_out',
            ]);

            StudentPortalCache::forgetStudent($student->id);

            return redirect()->route('quizzes.result', [$subject, $quiz, $attempt])
                ->with('info', app()->getLocale() === 'ar'
                    ? 'انتهى الوقت! تم تسليم إجاباتك تلقائياً.'
                    : __('Time is up! Your responses have been submitted.'));
        }

        $quiz->load([
            'questions' => fn ($q) => $q->select(['id', 'quiz_id', 'question_text', 'type', 'points', 'image_path', 'question_order']),
            'questions.options:id,quiz_question_id,option_text,is_correct',
        ]);
        $existingResponses = $attempt->responses()->get(['quiz_question_id', 'quiz_option_id', 'text_response']);
        $responses = $existingResponses
            ->whereNotNull('quiz_option_id')
            ->groupBy('quiz_question_id')
            ->map(fn ($items) => $items->pluck('quiz_option_id')->map(fn ($id) => (int) $id)->all())
            ->all();
        $textResponses = $existingResponses
            ->whereNotNull('text_response')
            ->pluck('text_response', 'quiz_question_id')
            ->all();
        $questions = $attempt->randomizedQuestions();
        $secondsRemaining = (int) max(0, now()->diffInSeconds($attempt->allowedUntil(), false));

        return view('student.quizzes.take', compact('subject', 'quiz', 'attempt', 'responses', 'textResponses', 'minutesElapsed', 'questions', 'secondsRemaining'));
    }

    public function submit(Request $request, Subject $subject, Quiz $quiz, QuizAttempt $attempt)
    {
        $student = $this->authorizedStudentForQuizSubject($subject, $quiz);

        if ((int) $attempt->student_id !== (int) $student->id || (int) $attempt->quiz_id !== (int) $quiz->id) {
            abort(403, 'Unauthorized');
        }

        if ($attempt->is_completed) {
            return redirect()->route('quizzes.result', [$subject, $quiz, $attempt])
                ->with('info', app()->getLocale() === 'ar'
                    ? 'تم تسليم هذه المحاولة بالفعل.'
                    : __('This attempt has already been submitted.'));
        }

        if (now()->greaterThan($attempt->allowedUntil())) {
            $attempt->update([
                'score' => $attempt->calculateScore(),
                'is_completed' => true,
                'submitted_at' => now(),
                'status' => 'timed_out',
            ]);

            StudentPortalCache::forgetStudent($student->id);

            return redirect()->route('quizzes.result', [$subject, $quiz, $attempt])
                ->with('info', app()->getLocale() === 'ar'
                    ? 'انتهى الوقت! تم تسليم إجاباتك تلقائياً.'
                    : __('Time is up! Your responses have been submitted.'));
        }

        $validated = $request->validate([
            'responses'        => ['sometimes', 'array', 'max:300'],
            'responses.*'      => ['nullable'],
            'text_responses'   => ['sometimes', 'array', 'max:100'],
            'text_responses.*' => ['nullable', 'string', 'max:5000'],
        ]);

        // Security: strictly whitelist question IDs and option IDs belonging to THIS quiz only (prevents option-injection cheating)
        $quizQuestions = $quiz->questions()->with('options:id,quiz_question_id')->get(['id', 'type']);
        $validOptionsByQuestion = [];
        $essayQuestionIds = [];
        $choiceQuestionIds = [];

        foreach ($quizQuestions as $question) {
            if ($question->type === 'essay') {
                $essayQuestionIds[$question->id] = true;
            } else {
                $choiceQuestionIds[$question->id] = true;
                $validOptionsByQuestion[$question->id] = $question->options
                    ->pluck('id')
                    ->mapWithKeys(fn ($id) => [(int) $id => true])
                    ->all();
            }
        }

        $now = now();
        $rows = [];

        foreach ($validated['responses'] ?? [] as $questionId => $optionData) {
            $qId = (int) $questionId;
            if (! isset($choiceQuestionIds[$qId]) || ! $optionData) {
                continue;
            }

            $optionIds = is_array($optionData) ? $optionData : [$optionData];
            $seenOptions = [];

            foreach ($optionIds as $optionId) {
                if (! is_numeric($optionId)) {
                    continue;
                }
                $optId = (int) $optionId;
                if (! isset($validOptionsByQuestion[$qId][$optId]) || isset($seenOptions[$optId])) {
                    continue;
                }
                $seenOptions[$optId] = true;

                $rows[] = [
                    'quiz_attempt_id'  => $attempt->id,
                    'quiz_question_id' => $qId,
                    'quiz_option_id'   => $optId,
                    'text_response'    => null,
                    'score'            => 0,
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ];
            }
        }

        foreach ($validated['text_responses'] ?? [] as $questionId => $text) {
            $qId = (int) $questionId;
            if (! isset($essayQuestionIds[$qId]) || ! is_string($text)) {
                continue;
            }
            $trimmed = trim($text);
            if ($trimmed === '') {
                continue;
            }

            $rows[] = [
                'quiz_attempt_id'  => $attempt->id,
                'quiz_question_id' => $qId,
                'quiz_option_id'   => null,
                'text_response'    => $trimmed,
                'score'            => 0,
                'created_at'       => $now,
                'updated_at'       => $now,
            ];
        }

        $hasEssay = ! empty($essayQuestionIds);
        $gradingStatus = $hasEssay ? 'pending' : 'not_needed';

        $alreadySubmitted = false;

        DB::transaction(function () use ($attempt, $rows, $now, $gradingStatus, &$alreadySubmitted) {
            $lockedAttempt = QuizAttempt::query()->whereKey($attempt->id)->lockForUpdate()->first();
            if (! $lockedAttempt || $lockedAttempt->is_completed) {
                $alreadySubmitted = true;
                return;
            }

            $lockedAttempt->responses()->delete();

            if (! empty($rows)) {
                QuizResponse::insert($rows);
            }

            $lockedAttempt->update([
                'score'                => $lockedAttempt->calculateScore(),
                'is_completed'         => true,
                'submitted_at'         => $now,
                'status'               => 'submitted',
                'essay_grading_status' => $gradingStatus,
            ]);
        });

        if ($alreadySubmitted) {
            return redirect()->route('quizzes.result', [$subject, $quiz, $attempt])
                ->with('info', app()->getLocale() === 'ar'
                    ? 'تم تسليم هذه المحاولة بالفعل.'
                    : __('This attempt has already been submitted.'));
        }

        if ($hasEssay) {
            GradeEssayQuestionsJob::dispatch($attempt);
        }

        StudentPortalCache::forgetStudent($student->id);

        return redirect()->route('quizzes.result', [$subject, $quiz, $attempt])
            ->with('success', app()->getLocale() === 'ar'
                ? 'تم تسليم الاختبار بنجاح!'
                : __('Quiz submitted successfully!'));
    }

    public function result(Subject $subject, Quiz $quiz, QuizAttempt $attempt)
    {
        $student = $this->authorizedStudentForQuizSubject($subject, $quiz);

        if ((int) $attempt->student_id !== (int) $student->id || (int) $attempt->quiz_id !== (int) $quiz->id) {
            abort(403, 'Unauthorized');
        }

        if (! $attempt->is_completed) {
            return redirect()->route('quizzes.take', [$subject, $quiz, $attempt]);
        }

        $student->loadMissing('subjects');
        $attempt->load(['responses']);
        $quiz->load([
            'questions' => fn ($q) => $q->select(['id', 'quiz_id', 'question_text', 'type', 'points', 'model_answer', 'image_path', 'question_order']),
            'questions.options:id,quiz_question_id,option_text,is_correct',
            'groups:id',
        ]);

        $timing = $quiz->getStudentTiming($student);
        // Anti-cheat across ALL groups: wait until the LATEST group window closes so early groups cannot leak answers
        $latestEndTime = $timing->end_time;
        foreach ($quiz->groups as $group) {
            if ($group->pivot?->end_time) {
                $groupEnd = \Carbon\Carbon::parse($group->pivot->end_time);
                if (! $latestEndTime || $groupEnd->gt($latestEndTime)) {
                    $latestEndTime = $groupEnd;
                }
            }
        }
        $revealAfter = $latestEndTime;
        $canRevealAnswers = $revealAfter ? now()->gt($revealAfter) : true;

        $scoringResults = $attempt->questionScoringResults()->keyBy('question_id');
        $correctCount = $scoringResults->where('is_correct', true)->count();
        $totalQuestions = $quiz->questions->count();

        return view('student.quizzes.result', compact(
            'subject',
            'quiz',
            'attempt',
            'canRevealAnswers',
            'revealAfter',
            'scoringResults',
            'correctCount',
            'totalQuestions',
            'timing'
        ));
    }

    private function authorizedStudentForQuizSubject(Subject $subject, ?Quiz $quiz = null): Student
    {
        $student = Auth::guard('student')->user();

        if (
            ! $student
            || ! $student->isEnrolledInSubject($subject)
            || ($quiz && (int) $quiz->subject_id !== (int) $subject->id)
        ) {
            abort(403, 'Unauthorized');
        }

        return $student;
    }
}
