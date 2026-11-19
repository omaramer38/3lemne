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
            '۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','٨'=>'8','۹'=>'9'
        ]);

        \Illuminate\Support\Facades\Log::info("Quiz verification attempt", ['quiz_id' => $quiz->id, 'input_phone' => $validated['phone'], 'normalized_phone' => $phone]);

        $student = Student::where('phone', $phone)->first();

        if (!$student) {
            \Illuminate\Support\Facades\Log::info("Quiz verification failed: Student not found", ['phone' => $phone]);
            return back()->withErrors([
                'phone' => __('This phone number is not registered in the platform.'),
            ])->withInput();
        }

        if (!$student->subjects()->whereKey($quiz->subject_id)->exists()) {
            \Illuminate\Support\Facades\Log::info("Quiz verification failed: Student not in subject", ['student_id' => $student->id, 'subject_id' => $quiz->subject_id]);
            return back()->withErrors([
                'phone' => __('You are not registered in subject:') . ' ' . $quiz->subject->name,
            ])->withInput();
        }

        if (!$quiz->appliesToStudent($student)) {
            \Illuminate\Support\Facades\Log::info("Quiz verification failed: Quiz does not apply to student group", ['student_id' => $student->id, 'quiz_id' => $quiz->id]);
            return back()->withErrors([
                'phone' => __('This quiz is for specific groups and you are not registered in any of them for this subject.'),
            ])->withInput();
        }

        if (!$quiz->isOngoing($student)) {
            $timing = $quiz->getStudentTiming($student);
            \Illuminate\Support\Facades\Log::info("Quiz verification failed: Not ongoing", [
                'student_id' => $student->id,
                'now' => now()->toDateTimeString(),
                'start' => $timing->start_time->toDateTimeString(),
                'end' => $timing->end_time->toDateTimeString()
            ]);
            return back()->withErrors([
                'phone' => $quiz->isEnded($student)
                    ? __('This quiz already ended at:') . ' ' . $timing->end_time->format('H:i')
                    : __('This quiz has not started yet. Starts at:') . ' ' . $timing->start_time->format('H:i'),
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

        if ($attempt->is_completed) {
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

        $responses = $attempt->responses()->pluck('quiz_option_id', 'quiz_question_id')->toArray();
        $secondsRemaining = max(0, now()->diffInSeconds($attempt->allowedUntil(), false));
        $questions = $attempt->randomizedQuestions();

        return view('public.quizzes.take', compact('quiz', 'attempt', 'responses', 'secondsRemaining', 'questions'));
    }

    public function submit(Request $request, string $token, string $attemptToken): RedirectResponse
    {
        $quiz = $this->getPublicQuiz($token);
        $attempt = $this->getAttempt($quiz, $attemptToken);

        if ($attempt->is_completed || $attempt->status === 'processing') {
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
            'responses'        => 'array',
            'responses.*'      => 'nullable', // Can be integer or array of integers
            'text_responses'   => 'array',
            'text_responses.*' => 'nullable|string|max:5000',
        ]);

        $now = now();

        $status = app(\App\Services\SystemLoadMonitor::class)->getSystemLoadStatus();

        if ($status === \App\Services\SystemLoadMonitor::STATUS_CRITICAL) {
            // Queue under extreme load
            $attempt->update(['status' => 'processing']);
            \App\Jobs\ProcessQuizSubmission::dispatch($attempt, $validated['responses'] ?? [], $validated['text_responses'] ?? []);

            return redirect()->route('public.quizzes.result', [
                'token'        => $quiz->public_token,
                'attemptToken' => $attempt->access_token,
            ])->with('info', __('System is currently busy. Your quiz is queued for processing. Please refresh in a few moments.'));
        }

        // Process synchronously for fast UX normally
        DB::transaction(function () use ($attempt, $quiz, $validated, $now) {
            $attempt->responses()->delete();

            $rows = [];
            foreach ($validated['responses'] ?? [] as $questionId => $optionData) {
                if ($optionData) {
                    $optionIds = is_array($optionData) ? $optionData : [$optionData];
                    foreach ($optionIds as $optionId) {
                        if (is_numeric($optionId)) {
                            $rows[] = [
                                'quiz_attempt_id'  => $attempt->id,
                                'quiz_question_id' => $questionId,
                                'quiz_option_id'   => (int) $optionId,
                                'text_response'    => null,
                                'score'            => 0,
                                'created_at'       => $now,
                                'updated_at'       => $now,
                            ];
                        }
                    }
                }
            }

            foreach ($validated['text_responses'] ?? [] as $questionId => $text) {
                if ($text !== null && trim($text) !== '') {
                    $rows[] = [
                        'quiz_attempt_id'  => $attempt->id,
                        'quiz_question_id' => $questionId,
                        'quiz_option_id'   => null,
                        'text_response'    => trim($text),
                        'score'            => 0,
                        'created_at'       => $now,
                        'updated_at'       => $now,
                    ];
                }
            }

            if (!empty($rows)) {
                QuizResponse::insert($rows);
            }

            $hasEssay = $quiz->questions()->where('type', 'essay')->exists();
            $gradingStatus = $hasEssay ? 'pending' : 'not_needed';

            $attempt->update([
                'score'                => $attempt->calculateScore(),
                'is_completed'         => true,
                'submitted_at'         => $now,
                'status'               => 'submitted',
                'essay_grading_status' => $gradingStatus,
            ]);

            if ($hasEssay) {
                \App\Jobs\GradeEssayQuestionsJob::dispatch($attempt);
            }
        });

        return redirect()->route('public.quizzes.result', [
            'token'        => $quiz->public_token,
            'attemptToken' => $attempt->access_token,
        ])->with('success', __('Your answers were submitted successfully!'));
    }

    public function result(string $token, string $attemptToken): View
    {
        $quiz = $this->getPublicQuiz($token);
        $attempt = $this->getAttempt($quiz, $attemptToken);

        if (!$attempt->is_completed) {
            abort(404);
        }

        $attempt->load(['responses.option.question', 'student']);

        return view('public.quizzes.result', compact('quiz', 'attempt'));
    }

    private function getPublicQuiz(string $token): Quiz
    {
        $quizId = Quiz::query()
            ->where('public_token', $token)
            ->value('id');

        abort_if(!$quizId, 404);

        return Cache::remember("public_quiz:{$quizId}", now()->addMinutes(5), function () use ($quizId) {
            $quiz = Quiz::with(['subject', 'questions.options'])->findOrFail($quizId);
            
            if (!$quiz->is_active) {
                abort(403, __('This quiz has been disabled by the administration.'));
            }
            
            return $quiz;
        });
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
