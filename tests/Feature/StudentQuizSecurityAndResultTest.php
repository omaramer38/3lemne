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
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    Cache::flush();
});

function makeQuizResultFixture(bool $ended = false): array
{
    $teacher = User::factory()->create(['role' => 'teacher', 'status' => 'active']);
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'احياء', 'description' => 'Bio']);

    $student = Student::create([
        'user_id' => $teacher->id,
        'full_name' => 'Student One',
        'phone' => '01011112222',
        'password' => Hash::make('secret123'),
    ]);
    $subject->students()->attach($student->id, ['student_name' => 'Student One']);

    $quiz = Quiz::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'Bio Quiz',
        'start_time' => now()->subHours(2),
        'end_time' => $ended ? now()->subMinutes(10) : now()->addHours(2),
        'duration_minutes' => 30,
        'total_score' => 10,
        'is_active' => true,
    ]);

    $mcq = QuizQuestion::create([
        'quiz_id' => $quiz->id,
        'question_text' => 'What is ATP?',
        'type' => 'multiple_choice',
        'points' => 5,
        'order' => 1,
    ]);
    $optWrong = QuizOption::create([
        'quiz_question_id' => $mcq->id,
        'option_text' => 'Wrong choice',
        'is_correct' => false,
    ]);
    $optRight = QuizOption::create([
        'quiz_question_id' => $mcq->id,
        'option_text' => 'Energy currency',
        'is_correct' => true,
    ]);

    $essay = QuizQuestion::create([
        'quiz_id' => $quiz->id,
        'question_text' => 'Explain photosynthesis',
        'type' => 'essay',
        'model_answer' => 'Plants convert sunlight to glucose.',
        'points' => 5,
        'order' => 2,
    ]);

    return [$teacher, $subject, $student, $quiz, $mcq, $optWrong, $optRight, $essay];
}

it('blocks option-injection IDOR cheating inside submit()', function () {
    [$teacher, $subject, $student, $quiz, $mcq, $optWrong, $optRight] = makeQuizResultFixture(ended: false);

    // Another quiz with a valid correct option
    $otherQuiz = Quiz::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'Other Quiz',
        'start_time' => now()->subHour(),
        'end_time' => now()->addHour(),
        'duration_minutes' => 20,
        'total_score' => 5,
        'is_active' => true,
    ]);
    $otherQ = QuizQuestion::create([
        'quiz_id' => $otherQuiz->id,
        'question_text' => 'Other Q',
        'type' => 'multiple_choice',
        'points' => 5,
        'order' => 1,
    ]);
    $otherCorrectOpt = QuizOption::create([
        'quiz_question_id' => $otherQ->id,
        'option_text' => 'Injected Correct Option',
        'is_correct' => true,
    ]);

    $attempt = QuizAttempt::create([
        'quiz_id' => $quiz->id,
        'student_id' => $student->id,
        'user_id' => $teacher->id,
        'started_at' => now(),
    ]);

    $this->actingAs($student, 'student')
        ->post(route('quizzes.submit', [$subject, $quiz, $attempt]), [
            'responses' => [
                $mcq->id => $otherCorrectOpt->id, // cross-quiz option injection!
                $otherQ->id => $otherCorrectOpt->id, // cross-quiz question injection!
            ],
        ])
        ->assertRedirect(route('quizzes.result', [$subject, $quiz, $attempt]));

    expect((float) $attempt->fresh()->score)->toBe(0.0);
    expect(QuizResponse::where('quiz_attempt_id', $attempt->id)->count())->toBe(0);
});

it('hides correct answers while quiz window is still open and reveals them after it ends', function () {
    [$teacher, $subject, $student, $quiz, $mcq, $optWrong, $optRight, $essay] = makeQuizResultFixture(ended: false);

    $attempt = QuizAttempt::create([
        'quiz_id' => $quiz->id,
        'student_id' => $student->id,
        'user_id' => $teacher->id,
        'started_at' => now()->subMinutes(10),
        'submitted_at' => now()->subMinutes(5),
        'is_completed' => true,
        'status' => 'submitted',
        'score' => 3,
        'essay_grading_status' => 'completed',
    ]);
    QuizResponse::create([
        'quiz_attempt_id' => $attempt->id,
        'quiz_question_id' => $mcq->id,
        'quiz_option_id' => $optWrong->id,
        'score' => 0,
    ]);
    QuizResponse::create([
        'quiz_attempt_id' => $attempt->id,
        'quiz_question_id' => $essay->id,
        'text_response' => 'Sunlight turns into chemical energy.',
        'score' => 3,
        'ai_feedback' => 'Good core idea!',
    ]);

    // While quiz is open -> MUST hide correct answer & model answer & right/wrong reveal
    $openRes = $this->actingAs($student, 'student')
        ->get(route('quizzes.result', [$subject, $quiz, $attempt]));

    $openRes->assertOk();
    $openRes->assertSee('الإجابات الصحيحة مخفية حتى انتهاء وقت الاختبار');
    $openRes->assertSee('إجابتك المسجّلة');
    $openRes->assertDontSee('الإجابة الصحيحة');
    $openRes->assertDontSee('Plants convert sunlight to glucose.');
    // Essay response renders cleanly (never "لم تقم بالإجابة")
    $openRes->assertSee('Sunlight turns into chemical energy.');
    $openRes->assertSee('Good core idea!');
    $openRes->assertDontSee('لم تقم بالإجابة على هذا السؤال');

    // After quiz ends -> MUST reveal correct answer & model answer
    $quiz->update(['end_time' => now()->subMinute()]);

    $closedRes = $this->actingAs($student, 'student')
        ->get(route('quizzes.result', [$subject, $quiz, $attempt]));

    $closedRes->assertOk();
    $closedRes->assertSee('الإجابة الصحيحة');
    $closedRes->assertSee('Plants convert sunlight to glucose.');
    $closedRes->assertSee('30%', false);
});

it('renders absent attempt safely without null crash or duplicate questions count query', function () {
    [$teacher, $subject, $student, $quiz] = makeQuizResultFixture(ended: true);

    $absentAttempt = QuizAttempt::create([
        'quiz_id' => $quiz->id,
        'student_id' => $student->id,
        'user_id' => $teacher->id,
        'started_at' => now()->subDays(2),
        'submitted_at' => null,
        'is_completed' => true,
        'status' => 'absent',
        'score' => 0,
    ]);

    DB::enableQueryLog();
    $res = $this->actingAs($student, 'student')
        ->get(route('quizzes.result', [$subject, $quiz, $absentAttempt]));
    $queries = collect(DB::getQueryLog())->pluck('query');
    DB::disableQueryLog();

    $res->assertOk();
    $res->assertSee('غائب — لم تحضر الاختبار');

    $countQueries = $queries->filter(fn (string $sql) => str_contains(strtolower($sql), 'count(*)'))->count();
    expect($countQueries)->toBe(0);
});
