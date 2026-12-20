<?php

namespace App\Http\Controllers;

use App\Models\Quiz;
use App\Models\Subject;
use App\Models\Student;
use App\Models\QuizAttempt;
use App\Models\QuizResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StudentQuizController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:student');
    }

    public function list(Subject $subject)
    {
        $student = $this->authorizedStudentForQuizSubject($subject);

        $now = now();
        // Load attempts for this student in one query to avoid N+1
        $studentAttempts = QuizAttempt::where('student_id', $student->id)
            ->whereHas('quiz', fn($q) => $q->where('subject_id', $subject->id))
            ->get()
            ->keyBy('quiz_id');

        $quizzes = $subject->quizzes()
            ->where('is_active', true)
            ->withCount('questions')
            ->with(['groups'])
            ->get()
            ->filter(fn ($quiz) => $quiz->appliesToStudent($student))
            ->map(function ($quiz) use ($student, $now, $studentAttempts) {
                $attempt = $studentAttempts->get($quiz->id);
                $timing  = $quiz->getStudentTiming($student);

                return [
                    'quiz'        => $quiz,
                    'attempt'     => $attempt,
                    'timing'      => $timing,
                    'can_take'    => $quiz->isOngoing($student) && !$attempt,
                    'has_taken'   => !!$attempt,
                    'is_upcoming' => $timing->start_time > $now,
                    'is_ended'    => $timing->end_time < $now,
                ];
            });

        return view('student.quizzes.list', compact('subject', 'quizzes'));
    }

    public function start(Subject $subject, Quiz $quiz)
    {
        $student = $this->authorizedStudentForQuizSubject($subject, $quiz);

        // Check if quiz is available
        if (!$quiz->appliesToStudent($student) || !$quiz->isOngoing($student)) {
            return back()->with('error', 'This quiz is not available at the moment.');
        }

        // Check if student already attempted
        $existingAttempt = $quiz->attempts()
            ->where('student_id', $student->id)
            ->first();

        if ($existingAttempt) {
            return back()->with('error', 'You have already taken this quiz.');
        }

        // Create attempt
        $attempt = $quiz->attempts()->create([
            'student_id' => $student->id,
            'user_id' => $subject->user_id ?? $quiz->user_id,
            'started_at' => now(),
        ]);

        return redirect()->route('quizzes.take', [$subject, $quiz, $attempt]);
    }

    public function take(Subject $subject, Quiz $quiz, QuizAttempt $attempt)
    {
        $student = $this->authorizedStudentForQuizSubject($subject, $quiz);

        if ($attempt->student_id !== $student->id || $attempt->quiz_id !== $quiz->id) {
            abort(403, 'Unauthorized');
        }

        // Check if attempt is still valid
        $startedAt = $attempt->started_at;
        $minutesElapsed = $startedAt->diffInMinutes(now());

        if (now()->greaterThan($attempt->allowedUntil())) {
            $attempt->update([
                'is_completed' => true,
                'submitted_at' => now(),
                'score' => $attempt->calculateScore(),
                'status' => 'timed_out',
            ]);

            return redirect()->route('quizzes.result', [$subject, $quiz, $attempt])
                ->with('info', 'Time is up! Your responses have been submitted.');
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

        if ($attempt->student_id !== $student->id || $attempt->quiz_id !== $quiz->id) {
            abort(403, 'Unauthorized');
        }

        // Check if attempt already submitted
        if ($attempt->is_completed) {
            return back()->with('error', 'This attempt has already been submitted.');
        }

        if (now()->greaterThan($attempt->allowedUntil())) {
            $attempt->update([
                'score' => $attempt->calculateScore(),
                'is_completed' => true,
                'submitted_at' => now(),
                'status' => 'timed_out',
            ]);

            return redirect()->route('quizzes.result', [$subject, $quiz, $attempt])
                ->with('info', 'Time is up! Your responses have been submitted.');
        }

        $validated = $request->validate([
            'responses'        => 'array',
            'responses.*'      => 'nullable', // Can be integer or array of integers
            'text_responses'   => 'array',
            'text_responses.*' => 'nullable|string|max:5000',
        ]);

        $now = now();

        // Delete old responses and bulk-insert new ones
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

        // Calculate score (single join query)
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

        \App\Services\StudentPortalCache::forgetStudent($student->id);

        return redirect()->route('quizzes.result', [$subject, $quiz, $attempt])
            ->with('success', 'Quiz submitted successfully!');
    }

    public function result(Subject $subject, Quiz $quiz, QuizAttempt $attempt)
    {
        $student = $this->authorizedStudentForQuizSubject($subject, $quiz);

        if ($attempt->student_id !== $student->id || $attempt->quiz_id !== $quiz->id) {
            abort(403, 'Unauthorized');
        }

        if (!$attempt->is_completed) {
            return redirect()->route('quizzes.take', [$subject, $quiz, $attempt]);
        }

        $attempt->load(['responses.option.question']);
        $quiz->load(['questions.options']);

        return view('student.quizzes.result', compact('subject', 'quiz', 'attempt'));
    }

    private function authorizedStudentForQuizSubject(Subject $subject, ?Quiz $quiz = null): Student
    {
        $student = Auth::guard('student')->user();

        if (
            !$student
            || !$student->isEnrolledInSubject($subject)
            || ($quiz && $quiz->subject_id !== $subject->id)
        ) {
            abort(403, 'Unauthorized');
        }

        return $student;
    }
}
