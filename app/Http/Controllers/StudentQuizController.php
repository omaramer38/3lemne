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
        $studentAttempts = QuizAttempt::where('student_id', $student->id)
            ->whereHas('quiz', fn ($q) => $q->where('subject_id', $subject->id))
            ->get(['id', 'quiz_id', 'score', 'is_completed', 'status', 'submitted_at'])
            ->keyBy('quiz_id');

        $quizzes = $subject->quizzes()
            ->where('is_active', true)
            ->withCount('questions')
            ->with(['groups:id'])
            ->get()
            ->filter(fn ($quiz) => $quiz->appliesToStudent($student))
            ->map(function ($quiz) use ($student, $now, $studentAttempts) {
                $attempt = $studentAttempts->get($quiz->id);
                $timing  = $quiz->getStudentTiming($student);
                $isUpcoming = $timing->start_time && $timing->start_time->gt($now);
                $isEnded = $timing->end_time && $timing->end_time->lt($now);
                $isOngoing = $timing->start_time && $timing->end_time && $now->between($timing->start_time, $timing->end_time);

                return [
                    'quiz'        => $quiz,
                    'attempt'     => $attempt,
                    'timing'      => $timing,
                    'can_take'    => $isOngoing && ! $attempt,
                    'has_taken'   => (bool) $attempt,
                    'is_upcoming' => $isUpcoming,
                    'is_ended'    => $isEnded,
                ];
            });

        return view('student.quizzes.list', compact('subject', 'quizzes'));
    }

    public function start(Subject $subject, Quiz $quiz)
    {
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
                ->first();

            if ($existingAttempt) {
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

        $quiz->load(['questions.options']);
        $responses = $attempt->responses()->pluck('quiz_option_id', 'quiz_question_id')->toArray();
        $questions = $attempt->randomizedQuestions();
        $secondsRemaining = max(0, now()->diffInSeconds($attempt->allowedUntil(), false));

        return view('student.quizzes.take', compact('subject', 'quiz', 'attempt', 'responses', 'minutesElapsed', 'questions', 'secondsRemaining'));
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

        DB::transaction(function () use ($attempt, $rows, $now, $gradingStatus) {
            $attempt->responses()->delete();

            if (! empty($rows)) {
                QuizResponse::insert($rows);
            }

            $attempt->update([
                'score'                => $attempt->calculateScore(),
                'is_completed'         => true,
                'submitted_at'         => $now,
                'status'               => 'submitted',
                'essay_grading_status' => $gradingStatus,
            ]);
        });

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
