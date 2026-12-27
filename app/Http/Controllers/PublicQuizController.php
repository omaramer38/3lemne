<?php

namespace App\Http\Controllers;

use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizResponse;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PublicQuizController extends Controller
{
    public function entry(string $token): View
    {
        $quiz = $this->getPublicQuiz($token);

        $view = view('public.quizzes.entry', compact('quiz'));

        if (app(\App\Services\SystemLoadMonitor::class)->isQuizPaused()) {
            $view->withErrors(['system' => __('System is currently under high load. Please try again later.')]);
        }

        return $view;
    }

    public function verify(Request $request, string $token): RedirectResponse
    {
        if (app(\App\Services\SystemLoadMonitor::class)->isQuizPaused()) {
            \Illuminate\Support\Facades\Log::warning("Quiz verification failed: System paused", ['token' => $token]);
            return back()->withErrors([
                'phone' => __('System is currently under high load. Please try again later.'),
            ])->withInput();
        }

        $quiz = $this->getPublicQuiz($token);

        $validated = $request->validate([
            'phone' => 'required|string|max:50',
        ]);

        // Normalize phone number: trim and convert Arabic/Persian digits
        $phone = trim($validated['phone']);
        $phone = strtr($phone, [
            '٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9',
            '۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9'
        ]);

        $student = Student::where('phone', $phone)->first();

        if (!$student) {
            return back()->withErrors([
                'phone' => __('لا يمكن دخول هذا الاختبار بهذا الرقم. تأكد من تسجيلك في المادة والمجموعة المطلوبة.'),
            ])->withInput();
        }

        if (!$student->subjects()->whereKey($quiz->subject_id)->exists()) {
            \Illuminate\Support\Facades\Log::info("Quiz verification failed: Student not in subject", ['student_id' => $student->id, 'subject_id' => $quiz->subject_id]);
            return back()->withErrors([
                'phone' => __('لا يمكن دخول هذا الاختبار بهذا الرقم. تأكد من تسجيلك في المادة والمجموعة المطلوبة.'),
            ])->withInput();
        }

        if (!$quiz->appliesToStudent($student)) {
            \Illuminate\Support\Facades\Log::info("Quiz verification failed: Quiz does not apply to student group", ['student_id' => $student->id, 'quiz_id' => $quiz->id]);
            return back()->withErrors([
                'phone' => __('لا يمكن دخول هذا الاختبار بهذا الرقم. تأكد من تسجيلك في المادة والمجموعة المطلوبة.'),
            ])->withInput();
        }

        if (!$quiz->isOngoing($student)) {
            $timing = $quiz->getStudentTiming($student);
            \Illuminate\Support\Facades\Log::info("Quiz verification failed: Not ongoing", [
                'student_id' => $student->id,
                'now' => now()->toDateTimeString(),
                'start' => $timing->start_time?->toDateTimeString(),
                'end' => $timing->end_time?->toDateTimeString(),
            ]);
            return back()->withErrors([
                'phone' => $quiz->isEnded($student)
                    ? __('This quiz already ended at:') . ' ' . ($timing->end_time?->format('h:i A') ?? '—')
                    : __('This quiz has not started yet. Starts at:') . ' ' . ($timing->start_time?->format('h:i A') ?? '—'),
            ])->withInput();
        }

        // Prevent race condition: two concurrent requests for the same phone could
        // both pass the exists() check and each create a new attempt.
        // lockForUpdate() serialises concurrent requests for this quiz+student pair.
        $attempt = DB::transaction(function () use ($quiz, $student) {
            $existing = QuizAttempt::where('quiz_id', $quiz->id)
                ->where('student_id', $student->id)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                return $existing;
            }

            return $quiz->attempts()->create([
                'student_id' => $student->id,
                'user_id'    => null,
                'started_at' => now(),
                'status'     => 'started',
            ]);
        });

        $routeName = $attempt->is_completed
            ? 'public.quizzes.result'
            : 'public.quizzes.take';

        $message = $attempt->is_completed
            ? __('Your previous attempt was found.')
            : __('Your current attempt has been continued.');

        return redirect()->route($routeName, [
            'token'        => $quiz->public_token,
            'attemptToken' => $attempt->access_token,
        ])->with('info', $attempt->wasRecentlyCreated ? null : $message);
    }

    public function take(string $token, string $attemptToken): View|RedirectResponse
    {
        $quiz = $this->getPublicQuiz($token);
        $attempt = $this->getAttempt($quiz, $attemptToken);

        if ($attempt->is_completed || Cache::has("public_quiz_processing:{$attempt->id}")) {
            return redirect()->route('public.quizzes.result', [
                'token' => $quiz->public_token,
                'attemptToken' => $attempt->access_token,
            ]);
        }

        if (!$quiz->isStarted($attempt->student)) {
            return redirect()->route('public.quizzes.entry', $quiz->public_token)
                ->withErrors(['phone' => __('This quiz has not started yet.')]);
        }

        if ($this->attemptExpired($quiz, $attempt)) {
            $this->finalizeAttempt($attempt, 'timed_out');

            return redirect()->route('public.quizzes.result', [
                'token' => $quiz->public_token,
                'attemptToken' => $attempt->access_token,
            ])->with('info', __('Quiz time ended and your current score has been saved.'));
        }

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
        $secondsRemaining = (int) max(0, now()->diffInSeconds($attempt->allowedUntil(), false));
        $questions = $attempt->randomizedQuestions();

        return view('public.quizzes.take', compact('quiz', 'attempt', 'responses', 'textResponses', 'secondsRemaining', 'questions'));
    }

    public function submit(Request $request, string $token, string $attemptToken): RedirectResponse
    {
        $quiz = $this->getPublicQuiz($token);
        $attempt = $this->getAttempt($quiz, $attemptToken);

        if ($attempt->is_completed || Cache::has("public_quiz_processing:{$attempt->id}")) {
            return redirect()->route('public.quizzes.result', [
                'token' => $quiz->public_token,
                'attemptToken' => $attempt->access_token,
            ]);
        }

        if ($this->attemptExpired($quiz, $attempt)) {
            $this->finalizeAttempt($attempt, 'timed_out');

            return redirect()->route('public.quizzes.result', [
                'token' => $quiz->public_token,
                'attemptToken' => $attempt->access_token,
            ])->with('info', __('Time ended before submission and the current score was calculated.'));
        }

        $validated = $request->validate([
            'responses'        => ['sometimes', 'array', 'max:300'],
            'responses.*'      => ['nullable'],
            'text_responses'   => ['sometimes', 'array', 'max:100'],
            'text_responses.*' => ['nullable', 'string', 'max:5000'],
        ]);

        // Security: strictly whitelist question IDs and option IDs belonging to THIS cached quiz ONLY
        // (zero extra DB query, closes option-injection & cross-quiz cheating!)
        $validOptionsByQuestion = [];
        $essayQuestionIds = [];
        $choiceQuestionIds = [];

        foreach ($quiz->questions as $question) {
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
        $sanitizedResponses = [];
        $sanitizedTextResponses = [];
        $rows = [];

        foreach ($validated['responses'] ?? [] as $questionId => $optionData) {
            $qId = (int) $questionId;
            if (!isset($choiceQuestionIds[$qId]) || !$optionData) {
                continue;
            }

            $optionIds = is_array($optionData) ? $optionData : [$optionData];
            $seenOptions = [];

            foreach ($optionIds as $optionId) {
                if (!is_numeric($optionId)) {
                    continue;
                }
                $optId = (int) $optionId;
                if (!isset($validOptionsByQuestion[$qId][$optId]) || isset($seenOptions[$optId])) {
                    continue;
                }
                $seenOptions[$optId] = true;
                $sanitizedResponses[$qId][] = $optId;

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
            if (!isset($essayQuestionIds[$qId]) || !is_string($text)) {
                continue;
            }
            $trimmed = trim($text);
            if ($trimmed === '') {
                continue;
            }

            $sanitizedTextResponses[$qId] = $trimmed;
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

        $status = app(\App\Services\SystemLoadMonitor::class)->getSystemLoadStatus();

        if ($status === \App\Services\SystemLoadMonitor::STATUS_CRITICAL) {
            // Queue under extreme load using an atomic Cache flag (no invalid DB enum write & prevents double dispatch)
            $processingKey = "public_quiz_processing:{$attempt->id}";
            if (Cache::add($processingKey, true, now()->addMinutes(10))) {
                \App\Jobs\ProcessQuizSubmission::dispatch($attempt, $sanitizedResponses, $sanitizedTextResponses);
            }

            return redirect()->route('public.quizzes.result', [
                'token'        => $quiz->public_token,
                'attemptToken' => $attempt->access_token,
            ])->with('info', __('System is currently busy. Your quiz is queued for processing. Please refresh in a few moments.'));
        }

        $hasEssay = !empty($essayQuestionIds);
        $gradingStatus = $hasEssay ? 'pending' : 'not_needed';
        $alreadySubmitted = false;

        // Process synchronously with lockForUpdate to prevent double-submit race condition
        DB::transaction(function () use ($attempt, $rows, $now, $gradingStatus, &$alreadySubmitted) {
            $lockedAttempt = QuizAttempt::query()->whereKey($attempt->id)->lockForUpdate()->first();
            if (!$lockedAttempt || $lockedAttempt->is_completed) {
                $alreadySubmitted = true;
                return;
            }

            $lockedAttempt->responses()->delete();

            if (!empty($rows)) {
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
            return redirect()->route('public.quizzes.result', [
                'token'        => $quiz->public_token,
                'attemptToken' => $attempt->access_token,
            ]);
        }

        // Dispatch AFTER DB transaction commits so queue worker ALWAYS sees committed responses!
        if ($hasEssay) {
            \App\Jobs\GradeEssayQuestionsJob::dispatch($attempt);
        }

        return redirect()->route('public.quizzes.result', [
            'token'        => $quiz->public_token,
            'attemptToken' => $attempt->access_token,
        ])->with('success', __('Your answers were submitted successfully!'));
    }

    public function result(string $token, string $attemptToken): View
    {
        $quiz = $this->getPublicQuiz($token);
        $attempt = $this->getAttempt($quiz, $attemptToken);

        $isProcessing = ! $attempt->is_completed && Cache::has("public_quiz_processing:{$attempt->id}");

        // Allow processing state to show a friendly waiting page instead of 404 during peak traffic!
        if (!$attempt->is_completed && !$isProcessing) {
            abort(404);
        }

        if ($attempt->is_completed) {
            $attempt->load(['responses.option.question', 'student']);
        }

        return view('public.quizzes.result', compact('quiz', 'attempt', 'isProcessing'));
    }

    private function getPublicQuiz(string $token): Quiz
    {
        $quizId = Cache::remember("public_quiz_token:{$token}", now()->addMinutes(5), function () use ($token) {
            return Quiz::query()
                ->where('public_token', $token)
                ->value('id');
        });

        abort_if(!$quizId, 404);

        $quiz = Cache::remember("public_quiz:{$quizId}", now()->addMinutes(5), function () use ($quizId) {
            return Quiz::with(['subject:id,name,user_id', 'questions.options', 'groups:id'])->findOrFail($quizId);
        });

        if (!$quiz->is_active) {
            abort(403, __('This quiz has been disabled by the administration.'));
        }

        return $quiz;
    }

    private function getAttempt(Quiz $quiz, string $attemptToken): QuizAttempt
    {
        // Don't reload quiz/questions if we already have them
        $attempt = QuizAttempt::with('student')
            ->where('quiz_id', $quiz->id)
            ->where('access_token', $attemptToken)
            ->firstOrFail();
            
        $attempt->setRelation('quiz', $quiz);
        
        return $attempt;
    }

    private function attemptExpired(Quiz $quiz, QuizAttempt $attempt): bool
    {
        return now()->greaterThan($attempt->allowedUntil()) || $quiz->isEnded($attempt->student);
    }

    private function finalizeAttempt(QuizAttempt $attempt, string $status): void
    {
        $attempt->update([
            'score' => $attempt->calculateScore(),
            'is_completed' => true,
            'submitted_at' => now(),
            'status' => $status,
        ]);
    }
}
