<?php

use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Student;
use App\Models\StudentPayment;
use App\Models\Subject;
use App\Models\User;
use App\Http\Controllers\QuizController;
use App\Services\QuestionBankService;
use App\Services\SystemLoadMonitor;
use Illuminate\Validation\ValidationException;

test('enrolled student can start a quiz without paying the current month', function () {
    $teacher = User::factory()->create([
        'role' => 'teacher',
    ]);

    $studentUser = User::factory()->create([
        'role' => 'student',
    ]);

    $subject = Subject::create([
        'user_id' => $teacher->id,
        'name' => 'Physics',
    ]);

    $student = Student::create([
        'user_id' => $studentUser->id,
        'full_name' => 'Unpaid Quiz Student',
        'phone' => '01000000100',
    ]);

    $subject->students()->attach($student->id);

    $quiz = Quiz::create([
        'subject_id' => $subject->id,
        'user_id' => $teacher->id,
        'title' => 'Monthly Quiz',
        'start_time' => now()->subMinute(),
        'end_time' => now()->addHour(),
        'duration_minutes' => 30,
        'is_active' => true,
        'total_score' => 0,
    ]);

    expect(StudentPayment::where('student_id', $student->id)->exists())->toBeFalse();

    $response = $this
        ->actingAs($studentUser)
        ->post(route('quizzes.start', [$subject, $quiz]));

    $attempt = QuizAttempt::where('quiz_id', $quiz->id)
        ->where('student_id', $student->id)
        ->first();

    expect($attempt)->not->toBeNull();

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('quizzes.take', [$subject, $quiz, $attempt]));
});

test('public quiz phone verification allows enrolled students without monthly payment', function () {
    $teacher = User::factory()->create([
        'role' => 'teacher',
    ]);

    $studentUser = User::factory()->create([
        'role' => 'student',
    ]);

    $subject = Subject::create([
        'user_id' => $teacher->id,
        'name' => 'Chemistry',
    ]);

    $student = Student::create([
        'user_id' => $studentUser->id,
        'full_name' => 'Public Unpaid Student',
        'phone' => '01000000101',
    ]);

    $subject->students()->attach($student->id);

    $quiz = Quiz::create([
        'subject_id' => $subject->id,
        'user_id' => $teacher->id,
        'title' => 'Public Monthly Quiz',
        'start_time' => now()->subMinute(),
        'end_time' => now()->addHour(),
        'duration_minutes' => 30,
        'is_active' => true,
        'total_score' => 0,
    ]);

    expect(StudentPayment::where('student_id', $student->id)->exists())->toBeFalse();

    $response = $this->post(route('public.quizzes.verify', $quiz->public_token), [
        'phone' => $student->phone,
    ]);

    $attempt = QuizAttempt::where('quiz_id', $quiz->id)
        ->where('student_id', $student->id)
        ->first();

    expect($attempt)->not->toBeNull();

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('public.quizzes.take', [
            'token' => $quiz->public_token,
            'attemptToken' => $attempt->access_token,
        ]));
});

test('quiz scheduling is not blocked by high system load status', function () {
    app()->detectEnvironment(fn () => 'production');

    $teacher = User::factory()->create([
        'role' => 'teacher',
    ]);

    $subject = Subject::create([
        'user_id' => $teacher->id,
        'name' => 'Local Scheduling',
    ]);

    app()->instance(SystemLoadMonitor::class, new class extends SystemLoadMonitor {
        public function getSystemLoadStatus(): string
        {
            return self::STATUS_HIGH;
        }
    });

    $controller = new QuizController(app(QuestionBankService::class));
    $method = new ReflectionMethod($controller, 'validateConcurrencyLimit');
    $method->setAccessible(true);

    $method->invoke($controller, [
        'start_time' => now()->addHour()->format('Y-m-d H:i:s'),
        'end_time' => now()->addHours(2)->format('Y-m-d H:i:s'),
    ], $subject);

    expect(true)->toBeTrue();
});

test('quiz scheduling is blocked only when system load is critical', function () {
    app()->detectEnvironment(fn () => 'production');

    $teacher = User::factory()->create([
        'role' => 'teacher',
    ]);

    $subject = Subject::create([
        'user_id' => $teacher->id,
        'name' => 'Critical Scheduling',
    ]);

    app()->instance(SystemLoadMonitor::class, new class extends SystemLoadMonitor {
        public function getSystemLoadStatus(): string
        {
            return self::STATUS_CRITICAL;
        }
    });

    $controller = new QuizController(app(QuestionBankService::class));
    $method = new ReflectionMethod($controller, 'validateConcurrencyLimit');
    $method->setAccessible(true);

    expect(fn () => $method->invoke($controller, [
        'start_time' => now()->addHour()->format('Y-m-d H:i:s'),
        'end_time' => now()->addHours(2)->format('Y-m-d H:i:s'),
    ], $subject))->toThrow(ValidationException::class);
});
