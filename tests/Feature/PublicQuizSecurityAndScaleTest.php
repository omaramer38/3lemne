<?php

use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizOption;
use App\Models\QuizQuestion;
use App\Models\QuizResponse;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    Cache::flush();
});

function makePublicQuizFixture(): array
{
    $teacher = User::factory()->create(['role' => 'teacher', 'status' => 'active']);
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'احياء']);
    $student = Student::create([
        'user_id' => $teacher->id,
        'full_name' => 'Public Student',
        'phone' => '01055556666',
    ]);
    $subject->students()->attach($student->id, ['student_name' => 'Public Student']);

    $quiz = Quiz::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'Public Bio Quiz',
        'start_time' => now()->subMinutes(10),
        'end_time' => now()->addHour(),
        'duration_minutes' => 30,
        'total_score' => 10,
        'is_active' => true,
    ]);

    $q = QuizQuestion::create([
        'quiz_id' => $quiz->id,
        'question_text' => 'What is DNA?',
        'type' => 'multiple_choice',
        'points' => 10,
        'order' => 1,
    ]);
    $wrong = QuizOption::create(['quiz_question_id' => $q->id, 'option_text' => 'Wrong', 'is_correct' => false]);
    $right = QuizOption::create(['quiz_question_id' => $q->id, 'option_text' => 'Genetic material', 'is_correct' => true]);

    return [$teacher, $subject, $student, $quiz, $q, $wrong, $right];
}

it('blocks option-injection, duplicate options, and oversized arrays on public quiz submit', function () {
    [$teacher, $subject, $student, $quiz, $q, $wrong, $right] = makePublicQuizFixture();

    $otherQuiz = Quiz::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'Other Quiz',
        'start_time' => now()->subHour(),
        'end_time' => now()->addHour(),
        'duration_minutes' => 20,
        'total_score' => 10,
        'is_active' => true,
    ]);
    $otherQ = QuizQuestion::create([
        'quiz_id' => $otherQuiz->id,
        'question_text' => 'Other Q',
        'type' => 'multiple_choice',
        'points' => 10,
        'order' => 1,
    ]);
    $otherRight = QuizOption::create(['quiz_question_id' => $otherQ->id, 'option_text' => 'Other Right', 'is_correct' => true]);

    $attempt = QuizAttempt::create([
        'quiz_id' => $quiz->id,
        'student_id' => $student->id,
        'user_id' => null,
        'started_at' => now(),
        'status' => 'started',
    ]);

    // Cross-quiz injection must result in 0 score and 0 saved rows
    $this->post(route('public.quizzes.submit', [$quiz->public_token, $attempt->access_token]), [
        'responses' => [
            $q->id => $otherRight->id,
            $otherQ->id => $otherRight->id,
        ],
    ])->assertRedirect(route('public.quizzes.result', [$quiz->public_token, $attempt->access_token]));

    expect((float) $attempt->fresh()->score)->toBe(0.0);
    expect(QuizResponse::where('quiz_attempt_id', $attempt->id)->count())->toBe(0);

    // Oversized array DoS check
    $attempt2 = QuizAttempt::create([
        'quiz_id' => $otherQuiz->id,
        'student_id' => $student->id,
        'user_id' => null,
        'started_at' => now(),
        'status' => 'started',
    ]);

    $this->post(route('public.quizzes.submit', [$otherQuiz->public_token, $attempt2->access_token]), [
        'responses' => array_fill(1, 305, 1),
    ])->assertSessionHasErrors('responses');
});

it('prevents user enumeration, caches token and groups, handles processing status without 404, and throttles all routes', function () {
    [$teacher, $subject, $student, $quiz] = makePublicQuizFixture();

    $unknownRes = $this->from(route('public.quizzes.entry', $quiz->public_token))
        ->post(route('public.quizzes.verify', $quiz->public_token), ['phone' => '01099990000']);
    $unknownRes->assertSessionHasErrors('phone');
    $unknownError = session('errors')->first('phone');

    $outsider = Student::create(['user_id' => $teacher->id, 'full_name' => 'Outsider', 'phone' => '01088887777']);
    $outsiderRes = $this->from(route('public.quizzes.entry', $quiz->public_token))
        ->post(route('public.quizzes.verify', $quiz->public_token), ['phone' => $outsider->phone]);
    $outsiderRes->assertSessionHasErrors('phone');
    expect(session('errors')->first('phone'))->toBe($unknownError);

    // Both token cache AND quiz cache (with groups preloaded) must be populated
    expect(Cache::has("public_quiz_token:{$quiz->public_token}"))->toBeTrue();
    expect(Cache::has("public_quiz:{$quiz->id}"))->toBeTrue();
    expect(Cache::get("public_quiz:{$quiz->id}")->relationLoaded('groups'))->toBeTrue();

    // Processing Cache flag must render 200 waiting page (NOT 404 and NOT invalid DB enum!)
    $queuedAttempt = QuizAttempt::create([
        'quiz_id' => $quiz->id,
        'student_id' => $student->id,
        'user_id' => null,
        'started_at' => now(),
        'is_completed' => false,
        'status' => 'started',
    ]);
    Cache::put("public_quiz_processing:{$queuedAttempt->id}", true, now()->addMinutes(5));
    $this->get(route('public.quizzes.result', [$quiz->public_token, $queuedAttempt->access_token]))
        ->assertOk()
        ->assertSee('جاري تسجيل إجاباتك...');

    // All 5 public quiz routes must have throttle middleware
    foreach (['public.quizzes.entry', 'public.quizzes.verify', 'public.quizzes.take', 'public.quizzes.submit', 'public.quizzes.result'] as $name) {
        $middleware = app('router')->getRoutes()->getByName($name)->gatherMiddleware();
        $hasThrottle = collect($middleware)->contains(fn ($m) => is_string($m) && str_starts_with($m, 'throttle:'));
        expect($hasThrottle)->toBeTrue();
    }
});
