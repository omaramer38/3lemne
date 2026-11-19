<?php

use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Services\QuestionBankService;

function createAttemptForMultipleAnswerQuestion(float $points = 5.0): array
{
    $teacher = User::factory()->create([
        'role' => 'teacher',
    ]);

    $student = Student::create([
        'user_id' => $teacher->id,
        'full_name' => 'Scoring Student',
        'phone' => fake()->unique()->numerify('010########'),
    ]);

    $subject = Subject::create([
        'user_id' => $teacher->id,
        'name' => 'Scoring',
    ]);

    $quiz = Quiz::create([
        'subject_id' => $subject->id,
        'user_id' => $teacher->id,
        'title' => 'Scoring Quiz',
        'start_time' => now()->subMinute(),
        'end_time' => now()->addHour(),
        'duration_minutes' => 30,
        'is_active' => true,
        'total_score' => $points,
    ]);

    $question = QuizQuestion::create([
        'quiz_id' => $quiz->id,
        'question_text' => 'Choose both correct answers',
        'points' => $points,
        'question_order' => 0,
    ]);

    $correctA = $question->options()->create([
        'option_text' => 'Correct A',
        'is_correct' => true,
        'option_order' => 0,
    ]);

    $correctB = $question->options()->create([
        'option_text' => 'Correct B',
        'is_correct' => true,
        'option_order' => 1,
    ]);

    $wrong = $question->options()->create([
        'option_text' => 'Wrong',
        'is_correct' => false,
        'option_order' => 2,
    ]);

    $attempt = QuizAttempt::create([
        'quiz_id' => $quiz->id,
        'student_id' => $student->id,
        'user_id' => null,
        'started_at' => now(),
        'status' => 'started',
    ]);

    return [$quiz, $question, $attempt, $correctA, $correctB, $wrong];
}

test('multiple correct answers award the teacher configured question points only once', function () {
    [, $question, $attempt, $correctA, $correctB] = createAttemptForMultipleAnswerQuestion(5);

    $attempt->responses()->createMany([
        [
            'quiz_question_id' => $question->id,
            'quiz_option_id' => $correctA->id,
        ],
        [
            'quiz_question_id' => $question->id,
            'quiz_option_id' => $correctB->id,
        ],
    ]);

    expect($attempt->calculateScore())->toBe(5.0);
    expect($attempt->fresh()->score_percentage)->toBeNull();

    $attempt->update(['score' => $attempt->calculateScore()]);

    expect(round($attempt->fresh()->score_percentage, 1))->toBe(100.0);
});

test('partial multiple answer selection does not multiply or partially award question points', function () {
    [, $question, $attempt, $correctA] = createAttemptForMultipleAnswerQuestion(5);

    $attempt->responses()->create([
        'quiz_question_id' => $question->id,
        'quiz_option_id' => $correctA->id,
    ]);

    expect($attempt->calculateScore())->toBe(0.0);
});

test('selecting an extra wrong answer makes the multiple answer question incorrect', function () {
    [, $question, $attempt, $correctA, $correctB, $wrong] = createAttemptForMultipleAnswerQuestion(5);

    $attempt->responses()->createMany([
        [
            'quiz_question_id' => $question->id,
            'quiz_option_id' => $correctA->id,
        ],
        [
            'quiz_question_id' => $question->id,
            'quiz_option_id' => $correctB->id,
        ],
        [
            'quiz_question_id' => $question->id,
            'quiz_option_id' => $wrong->id,
        ],
    ]);

    expect($attempt->calculateScore())->toBe(0.0);
});

test('bank question default points are used when attaching it to a quiz', function () {
    $teacher = User::factory()->create([
        'role' => 'teacher',
    ]);

    $subject = Subject::create([
        'user_id' => $teacher->id,
        'name' => 'Bank Scoring',
    ]);

    $quiz = Quiz::create([
        'subject_id' => $subject->id,
        'user_id' => $teacher->id,
        'title' => 'Bank Quiz',
        'start_time' => now()->subMinute(),
        'end_time' => now()->addHour(),
        'duration_minutes' => 30,
        'is_active' => true,
        'total_score' => 0,
    ]);

    $service = app(QuestionBankService::class);
    $bankQuestion = $service->createQuestionIfNotExists(
        $subject->id,
        'Question with default points',
        [
            ['text' => 'Correct', 'is_correct' => true],
            ['text' => 'Wrong', 'is_correct' => false],
        ],
        $teacher->id,
        null,
        3
    );

    $createdIds = $service->attachToQuiz($quiz, [$bankQuestion->id]);
    $quizQuestion = QuizQuestion::findOrFail($createdIds[0]);

    expect((float) $quizQuestion->points)->toBe(3.0);
});
