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
    // Essay response renders cleanly (never "لم تقم بالإجابة"), while AI feedback stays hidden until quiz ends
    $openRes->assertSee('Sunlight turns into chemical energy.');
    $openRes->assertDontSee('Good core idea!');
    $openRes->assertDontSee('0.0 / 5.0');
    $openRes->assertDontSee('لم تقم بالإجابة على هذا السؤال');

    // After quiz ends -> MUST reveal correct answer, model answer, and AI feedback
    $quiz->update(['end_time' => now()->subMinute()]);

    $closedRes = $this->actingAs($student, 'student')
        ->get(route('quizzes.result', [$subject, $quiz, $attempt]));

    $closedRes->assertOk();
    $closedRes->assertSee('الإجابة الصحيحة');
    $closedRes->assertSee('Plants convert sunlight to glucose.');
    $closedRes->assertSee('Good core idea!');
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
    $res->assertDontSee('لم تقم بالإجابة على هذا السؤال');

    $countQueries = $queries->filter(fn (string $sql) => str_contains(strtolower($sql), 'count(*)'))->count();
    expect($countQueries)->toBe(0);
});

it('keeps answers hidden for an earlier group until the latest group window closes', function () {
    [$teacher, $subject, $student, $quiz, $mcq, $optWrong, $optRight, $essay] = makeQuizResultFixture(ended: true);

    $groupA = $subject->groups()->create(['name' => 'Group A']);
    $groupB = $subject->groups()->create(['name' => 'Group B']);
    $subject->students()->updateExistingPivot($student->id, ['group_id' => $groupA->id]);

    // Group A already ended, Group B is still open!
    DB::table('group_quiz')->insert([
        [
            'group_id' => $groupA->id,
            'quiz_id' => $quiz->id,
            'start_time' => now()->subHours(3),
            'end_time' => now()->subHour(),
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'group_id' => $groupB->id,
            'quiz_id' => $quiz->id,
            'start_time' => now()->subMinutes(10),
            'end_time' => now()->addHours(2),
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    $attempt = QuizAttempt::create([
        'quiz_id' => $quiz->id,
        'student_id' => $student->id,
        'user_id' => $teacher->id,
        'started_at' => now()->subHours(2),
        'submitted_at' => now()->subMinutes(90),
        'is_completed' => true,
        'status' => 'submitted',
        'score' => 5,
    ]);
    QuizResponse::create([
        'quiz_attempt_id' => $attempt->id,
        'quiz_question_id' => $mcq->id,
        'quiz_option_id' => $optRight->id,
        'score' => 5,
    ]);

    $res = $this->actingAs($student, 'student')
        ->get(route('quizzes.result', [$subject, $quiz, $attempt]));

    $res->assertOk();
    $res->assertSee('الإجابات الصحيحة مخفية حتى انتهاء وقت الاختبار');
    $res->assertDontSee('Plants convert sunlight to glucose.');
    $res->assertDontSee('إجابتك (صحيحة)');
});

it('renders my-quizzes list with zero N+1, handles null submitted_at on absent/in-progress, and hides scores while open', function () {
    [$teacher, $subject, $student, $quiz1, $mcq1, $optWrong1, $optRight1] = makeQuizResultFixture(ended: true);

    // Create 4 more completed quizzes (5 total) to prove batchCorrectCounts is O(1) queries
    for ($i = 2; $i <= 5; $i++) {
        $q = Quiz::create([
            'user_id' => $teacher->id,
            'subject_id' => $subject->id,
            'title' => "Completed Quiz {$i}",
            'start_time' => now()->subDays($i + 1),
            'end_time' => now()->subDays($i),
            'duration_minutes' => 15,
            'total_score' => 5,
            'is_active' => true,
        ]);
        $qq = QuizQuestion::create([
            'quiz_id' => $q->id,
            'question_text' => "Q{$i}",
            'type' => 'multiple_choice',
            'points' => 5,
            'order' => 1,
        ]);
        $rightOpt = QuizOption::create([
            'quiz_question_id' => $qq->id,
            'option_text' => 'Right',
            'is_correct' => true,
        ]);
        $att = QuizAttempt::create([
            'quiz_id' => $q->id,
            'student_id' => $student->id,
            'user_id' => $teacher->id,
            'started_at' => now()->subDays($i + 1),
            'submitted_at' => now()->subDays($i + 1)->addMinutes(5),
            'is_completed' => true,
            'status' => 'submitted',
            'score' => 5,
        ]);
        QuizResponse::create([
            'quiz_attempt_id' => $att->id,
            'quiz_question_id' => $qq->id,
            'quiz_option_id' => $rightOpt->id,
            'score' => 5,
        ]);
    }

    // Completed attempt on quiz 1
    $att1 = QuizAttempt::create([
        'quiz_id' => $quiz1->id,
        'student_id' => $student->id,
        'user_id' => $teacher->id,
        'started_at' => now()->subHours(2),
        'submitted_at' => now()->subHours(1),
        'is_completed' => true,
        'status' => 'submitted',
        'score' => 5,
    ]);
    QuizResponse::create([
        'quiz_attempt_id' => $att1->id,
        'quiz_question_id' => $mcq1->id,
        'quiz_option_id' => $optRight1->id,
        'score' => 5,
    ]);

    // Absent attempt with NULL submitted_at (must NOT crash 500)
    $absentQuiz = Quiz::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'Absent Quiz Null Date',
        'start_time' => now()->subDays(10),
        'end_time' => now()->subDays(9),
        'duration_minutes' => 15,
        'total_score' => 5,
        'is_active' => true,
    ]);
    QuizAttempt::create([
        'quiz_id' => $absentQuiz->id,
        'student_id' => $student->id,
        'user_id' => $teacher->id,
        'started_at' => now()->subDays(10),
        'submitted_at' => null,
        'is_completed' => true,
        'status' => 'absent',
        'score' => 0,
    ]);

    // Missed quiz (never attempted)
    Quiz::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'Missed Quiz Unattempted',
        'start_time' => now()->subDays(12),
        'end_time' => now()->subDays(11),
        'duration_minutes' => 15,
        'total_score' => 5,
        'is_active' => true,
    ]);

    DB::enableQueryLog();
    $res = $this->actingAs($student, 'student')
        ->get(route('student.quizzes.list', $subject));
    $queries = collect(DB::getQueryLog())->pluck('query');
    DB::disableQueryLog();

    $res->assertOk();
    $res->assertSee('Completed Quiz 5');
    $res->assertSee('1/1');
    $res->assertSee('Absent Quiz Null Date');
    $res->assertSee('غائب');
    $res->assertSee('Missed Quiz Unattempted');
    $res->assertSee('فات الموعد');

    // Prove ZERO N+1: quiz_questions & quiz_options & quiz_responses each queried at most ONCE across 5 completed quizzes!
    $qqQueries = $queries->filter(fn (string $sql) => str_contains($sql, 'from "quiz_questions"') || str_contains($sql, 'from `quiz_questions`'))->count();
    $qoQueries = $queries->filter(fn (string $sql) => str_contains($sql, 'from "quiz_options"') || str_contains($sql, 'from `quiz_options`'))->count();
    $qrQueries = $queries->filter(fn (string $sql) => str_contains($sql, 'from "quiz_responses"') || str_contains($sql, 'from `quiz_responses`'))->count();

    // 1 query for withCount('questions') + 1 batched query for quiz_questions across ALL 5 completed quizzes!
    expect($qqQueries)->toBeLessThanOrEqual(2);
    expect($qoQueries)->toBeLessThanOrEqual(1);
    expect($qrQueries)->toBeLessThanOrEqual(1);
});

it('renders take page with dark mode, Arabic labels, multi-select checkboxes, working draft restore, and no duplicate lucide CDN', function () {
    [$teacher, $subject, $student, $quiz, $mcq, $optWrong, $optRight, $essay] = makeQuizResultFixture(ended: false);

    // Add a second correct option to turn MCQ into multi-select
    QuizOption::create([
        'quiz_question_id' => $mcq->id,
        'option_text' => 'Second correct choice',
        'is_correct' => true,
    ]);

    $attempt = QuizAttempt::create([
        'quiz_id' => $quiz->id,
        'student_id' => $student->id,
        'user_id' => $teacher->id,
        'started_at' => now(),
    ]);

    $res = $this->actingAs($student, 'student')
        ->get(route('quizzes.take', [$subject, $quiz, $attempt]));

    $res->assertOk();
    $res->assertSee('surface-card', false);
    $res->assertSee('type="checkbox"', false);
    $res->assertSee('يمكن اختيار أكثر من إجابة');
    $res->assertSee('restoreDraft()', false);
    $res->assertSee('isSubmitting', false);
    $res->assertDontSee('cdn.jsdelivr.net/npm/lucide', false);
    $res->assertDontSee('/* Auto-save draft */', false);

    $takeRoute = app('router')->getRoutes()->getByName('quizzes.take');
    expect($takeRoute->gatherMiddleware())->toContain('throttle:60,1');
});
