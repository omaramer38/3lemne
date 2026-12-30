<?php

use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizOption;
use App\Models\QuizQuestion;
use App\Models\QuizResponse;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    app()->setLocale('ar');
});

it('forbids non-admin and rejects cross-quiz attempt mismatch with 404', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $teacher = User::factory()->create(['role' => 'teacher']);
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'أحياء']);
    $student = Student::create(['user_id' => $teacher->id, 'full_name' => 'طالب', 'phone' => '01000000051']);

    $quiz1 = Quiz::create([
        'subject_id' => $subject->id,
        'user_id' => $teacher->id,
        'title' => 'اختبار 1',
        'start_time' => now()->subHour(),
        'end_time' => now()->addHour(),
        'duration_minutes' => 30,
        'is_active' => true,
        'total_score' => 10,
    ]);

    $quiz2 = Quiz::create([
        'subject_id' => $subject->id,
        'user_id' => $teacher->id,
        'title' => 'اختبار 2',
        'start_time' => now()->subHour(),
        'end_time' => now()->addHour(),
        'duration_minutes' => 30,
        'is_active' => true,
        'total_score' => 10,
    ]);

    $attemptFromQuiz2 = QuizAttempt::create([
        'quiz_id' => $quiz2->id,
        'student_id' => $student->id,
        'started_at' => now()->subMinutes(10),
        'submitted_at' => now()->subMinutes(2),
        'is_completed' => true,
        'status' => 'submitted',
        'score' => 8,
    ]);

    $this->actingAs($teacher)
        ->get(route('admin.platform.quizzes.attempts.show', [$quiz2, $attemptFromQuiz2]))
        ->assertForbidden();

    // Attempt from quiz2 requested under quiz1 MUST return 404!
    $this->actingAs($admin)
        ->get(route('admin.platform.quizzes.attempts.show', [$quiz1, $attemptFromQuiz2]))
        ->assertNotFound();
});

it('renders accurate total_score, percentage, real correct count, multi-select choices, essay text, and zero N+1', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $teacher = User::factory()->create(['role' => 'teacher']);
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'أحياء']);
    $student = Student::create(['user_id' => $teacher->id, 'full_name' => 'إبراهيم خالد', 'phone' => '01010147852']);

    $quiz = Quiz::create([
        'subject_id' => $subject->id,
        'user_id' => $teacher->id,
        'title' => 'التكاثر في النباتات',
        'start_time' => now()->subHour(),
        'end_time' => now()->addHour(),
        'duration_minutes' => 30,
        'is_active' => true,
        'total_score' => 10,
    ]);

    // Q1: multi-select (5 pts)
    $q1 = QuizQuestion::create([
        'quiz_id' => $quiz->id,
        'question_text' => 'اختر إجابتين صحيحتين',
        'question_order' => 1,
        'type' => 'multiple_choice',
        'points' => 5,
    ]);
    $opt1 = QuizOption::create(['quiz_question_id' => $q1->id, 'option_text' => 'خيار أول صحيح', 'is_correct' => true]);
    $opt2 = QuizOption::create(['quiz_question_id' => $q1->id, 'option_text' => 'خيار ثاني صحيح', 'is_correct' => true]);
    QuizOption::create(['quiz_question_id' => $q1->id, 'option_text' => 'خيار خاطئ', 'is_correct' => false]);

    // Q2: essay (5 pts)
    $q2 = QuizQuestion::create([
        'quiz_id' => $quiz->id,
        'question_text' => 'اشرح عملية التكاثر',
        'question_order' => 2,
        'type' => 'essay',
        'points' => 5,
    ]);

    $attempt = QuizAttempt::create([
        'quiz_id' => $quiz->id,
        'student_id' => $student->id,
        'started_at' => now()->subMinutes(10),
        'submitted_at' => now()->subMinutes(8),
        'is_completed' => true,
        'status' => 'submitted',
        'score' => 9,
    ]);

    // Both multi-select choices MUST be preserved and highlighted!
    QuizResponse::create(['quiz_attempt_id' => $attempt->id, 'quiz_question_id' => $q1->id, 'quiz_option_id' => $opt1->id]);
    QuizResponse::create(['quiz_attempt_id' => $attempt->id, 'quiz_question_id' => $q1->id, 'quiz_option_id' => $opt2->id]);
    QuizResponse::create(['quiz_attempt_id' => $attempt->id, 'quiz_question_id' => $q2->id, 'text_response' => 'شرح مقالي ممتاز', 'score' => 4]);

    DB::flushQueryLog();
    DB::enableQueryLog();

    $response = $this->actingAs($admin)
        ->get(route('admin.platform.quizzes.attempts.show', [$quiz, $attempt]));

    $queryCount = count(DB::getQueryLog());
    DB::disableQueryLog();

    $response->assertOk()
        ->assertSee('9.00')
        ->assertSee('/ 10')
        ->assertSee('90%')
        ->assertDontSee('180%')
        ->assertSee('شرح مقالي ممتاز')
        ->assertSee('خيار أول صحيح')
        ->assertSee('خيار ثاني صحيح')
        ->assertSee('درجة جزئية');

    expect($response->viewData('correctAnswersCount'))->toBe(1);
    expect($response->viewData('maxScore'))->toBe(10.0);
    expect($queryCount)->toBeLessThanOrEqual(12);
});
