<?php

use App\Models\Group;
use App\Models\Plan;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\Subject;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeQuizTeacher(string $email = 'quiz-teacher@example.com'): User
{
    $plan = Plan::create([
        'name' => 'Pro',
        'description' => 'Pro plan',
        'max_students' => 1000,
        'max_files' => 100,
        'storage_limit_mb' => 1024,
        'price' => 300,
        'discount_percentage' => 0,
        'duration_days' => 30,
        'status' => 'active',
    ]);

    $teacher = User::factory()->create([
        'role' => 'teacher',
        'status' => 'active',
        'plan_id' => $plan->id,
        'email' => $email,
        'email_verified_at' => now(),
    ]);

    Subscription::create([
        'user_id' => $teacher->id,
        'plan_id' => $plan->id,
        'reference' => 'SUB-' . uniqid(),
        'status' => 'paid',
        'amount' => 300,
        'started_at' => now()->subDay(),
        'ended_at' => now()->addMonth(),
    ]);

    return $teacher;
}

it('renders quiz create page cleanly with XSS-safe group names and localized Arabic labels', function () {
    app()->setLocale('ar');
    $teacher = makeQuizTeacher();
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'Physics']);
    Group::create(['subject_id' => $subject->id, 'name' => 'Group `${alert(1)}` <script>']);

    $response = $this->actingAs($teacher)->get(route('quizzes.create', $subject));

    $response->assertOk();
    $response->assertDontSee('سيقوم الـ LLM');
    $response->assertDontSee("'>Loading...</p>", false);
    $response->assertDontSee('Group `${alert(1)}` <script>', false);
    $response->assertSee('dir="ltr"', false);
});

it('blocks another teacher from accessing create or store quiz endpoints', function () {
    $owner = makeQuizTeacher('owner-q@example.com');
    $other = makeQuizTeacher('other-q@example.com');
    $subject = Subject::create(['user_id' => $owner->id, 'name' => 'Chemistry']);

    $this->actingAs($other)
        ->get(route('quizzes.create', $subject))
        ->assertForbidden();

    $this->actingAs($other)
        ->post(route('quizzes.store', $subject), [
            'title' => 'Hacked Quiz',
        ])
        ->assertForbidden();
});

it('rejects quiz duration longer than the time window and enforces description/points bounds', function () {
    $teacher = makeQuizTeacher();
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'Math']);

    $start = now()->addHour()->format('Y-m-d\TH:i');
    $end = now()->addHour()->addMinutes(30)->format('Y-m-d\TH:i');

    $response = $this->actingAs($teacher)->post(route('quizzes.store', $subject), [
        'title' => 'Window Test',
        'description' => str_repeat('a', 501),
        'start_time' => $start,
        'end_time' => $end,
        'duration_minutes' => 60,
        'questions' => [
            [
                'type' => 'multiple_choice',
                'text' => 'Q1?',
                'points' => 1500,
                'options' => [
                    ['text' => 'A'],
                    ['text' => 'B'],
                ],
                'correct_option' => 0,
            ],
        ],
    ]);

    $response->assertSessionHasErrors(['description', 'duration_minutes', 'questions.0.points']);
});

it('stores quiz atomically with bank question image and group timing overrides', function () {
    $teacher = makeQuizTeacher();
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'Biology']);
    $group = Group::create(['subject_id' => $subject->id, 'name' => 'Sat 5pm']);

    $bankQuestion = Question::create([
        'subject_id' => $subject->id,
        'question_hash' => hash('sha256', 'cell unit'),
        'question_text' => 'What is the basic unit of life?',
        'image_path' => "questions/{$subject->id}/sample.png",
        'points' => 2,
        'created_by' => $teacher->id,
    ]);
    $bankQuestion->answers()->createMany([
        ['answer_text' => 'Cell', 'is_correct' => true],
        ['answer_text' => 'Atom', 'is_correct' => false],
    ]);

    $start = now()->addDay()->format('Y-m-d\TH:i');
    $end = now()->addDay()->addHours(2)->format('Y-m-d\TH:i');

    $response = $this->actingAs($teacher)->post(route('quizzes.store', $subject), [
        'title' => 'Chapter 1 Quiz',
        'description' => 'Basic biology',
        'start_time' => $start,
        'end_time' => $end,
        'duration_minutes' => 30,
        'groups' => [
            [
                'group_id' => $group->id,
                'start_time' => $start,
                'end_time' => $end,
            ],
        ],
        'questions' => [
            [
                'type' => 'multiple_choice',
                'bank_question_id' => $bankQuestion->id,
                'text' => $bankQuestion->question_text,
                'existing_image' => $bankQuestion->image_path,
                'points' => 2,
                'options' => [
                    ['text' => 'Cell'],
                    ['text' => 'Atom'],
                ],
                'correct_option' => 0,
            ],
        ],
    ]);

    $quiz = Quiz::where('subject_id', $subject->id)->first();
    expect($quiz)->not->toBeNull();
    expect((float) $quiz->total_score)->toBe(2.0);
    expect($quiz->groups)->toHaveCount(1);
    expect($quiz->questions->first()->image_path)->toBe("questions/{$subject->id}/sample.png");
    $response->assertRedirect(route('quizzes.show', [$subject, $quiz]));
});

it('filters quizzes by search and status on index with safe links and RTL arrow', function () {
    app()->setLocale('ar');
    $teacher = makeQuizTeacher('index-q@example.com');
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'Arabic']);

    Quiz::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'Live Grammar Quiz',
        'start_time' => now()->subMinutes(10),
        'end_time' => now()->addHour(),
        'duration_minutes' => 30,
        'total_score' => 10,
    ]);

    Quiz::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'Ended Poetry Quiz',
        'start_time' => now()->subDays(2),
        'end_time' => now()->subDay(),
        'duration_minutes' => 30,
        'total_score' => 10,
    ]);

    $response = $this->actingAs($teacher)->get(route('quizzes.index', [
        'subject' => $subject->id,
        'q' => 'Grammar',
        'status' => 'live',
    ]));

    $response->assertOk();
    $response->assertSee('Live Grammar Quiz');
    $response->assertDontSee('Ended Poetry Quiz');
    $response->assertSee('rel="noopener noreferrer"', false);
    $response->assertSee('arrow-right', false);
    $response->assertDontSee('lucide@latest', false);
});

it('blocks editing or updating a quiz that already has student attempts', function () {
    $teacher = makeQuizTeacher('lock-q@example.com');
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'Science']);
    $quiz = Quiz::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'Attempted Quiz',
        'start_time' => now()->addHour(),
        'end_time' => now()->addHours(3),
        'duration_minutes' => 30,
        'total_score' => 5,
    ]);

    $student = \App\Models\Student::create([
        'user_id' => $teacher->id,
        'full_name' => 'Ali Hassan',
        'phone' => '01099887766',
    ]);

    \App\Models\QuizAttempt::create([
        'quiz_id' => $quiz->id,
        'student_id' => $student->id,
        'started_at' => now(),
        'is_completed' => true,
        'status' => 'submitted',
        'score' => 4,
    ]);

    $editResponse = $this->actingAs($teacher)->get(route('quizzes.edit', [$subject, $quiz]));
    expect(in_array($editResponse->status(), [302, 403], true))->toBeTrue();

    $updateResponse = $this->actingAs($teacher)->patch(route('quizzes.update', [$subject, $quiz]), [
        'title' => 'Modified Title',
    ]);
    expect(in_array($updateResponse->status(), [302, 403], true))->toBeTrue();
    expect($quiz->fresh()->title)->toBe('Attempted Quiz');
});

it('shows quiz details with paginated attempts, per-teacher student name, essay model answer, and absent badge', function () {
    app()->setLocale('ar');
    $teacher = makeQuizTeacher('show-q@example.com');
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'History']);
    $quiz = Quiz::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'History Midterm',
        'start_time' => now()->subHour(),
        'end_time' => now()->addHour(),
        'duration_minutes' => 45,
        'total_score' => 10,
    ]);

    $quiz->questions()->create([
        'question_text' => 'Explain the revolution',
        'type' => 'essay',
        'model_answer' => 'Key causes include economic and social factors.',
        'points' => 10,
        'question_order' => 0,
    ]);

    $student = \App\Models\Student::create([
        'user_id' => $teacher->id,
        'full_name' => 'Global Name',
        'phone' => '01011223344',
    ]);
    $subject->students()->attach($student->id, ['student_name' => 'Teacher Custom Name']);

    \App\Models\QuizAttempt::create([
        'quiz_id' => $quiz->id,
        'student_id' => $student->id,
        'started_at' => now(),
        'is_completed' => true,
        'status' => 'absent',
        'score' => 0,
    ]);

    $response = $this->actingAs($teacher)->get(route('quizzes.show', [$subject, $quiz]));

    $response->assertOk();
    $response->assertSee('Teacher Custom Name');
    $response->assertDontSee('Global Name');
    $response->assertSee('Key causes include economic and social factors.');
    $response->assertSee('غائب');
    $response->assertSee('arrow-right', false);
    $response->assertDontSee('lucide@latest', false);
});

it('computes global quiz results stats excluding absent students and isolates student names', function () {
    app()->setLocale('ar');
    $teacher = makeQuizTeacher('results-q@example.com');
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'Biology']);
    $quiz = Quiz::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'Bio Results Test',
        'start_time' => now()->subHours(2),
        'end_time' => now()->subHour(),
        'duration_minutes' => 30,
        'total_score' => 15,
    ]);

    $s1 = \App\Models\Student::create(['user_id' => $teacher->id, 'full_name' => 'Global Student 1', 'phone' => '01000000001']);
    $s2 = \App\Models\Student::create(['user_id' => $teacher->id, 'full_name' => 'Global Student 2', 'phone' => '01000000002']);
    $s3 = \App\Models\Student::create(['user_id' => $teacher->id, 'full_name' => 'Absent Student', 'phone' => '01000000003']);

    $subject->students()->attach($s1->id, ['student_name' => 'Custom Teacher Name 1']);
    $subject->students()->attach($s2->id, ['student_name' => 'Custom Teacher Name 2']);
    $subject->students()->attach($s3->id, ['student_name' => 'Custom Absent Name']);

    \App\Models\QuizAttempt::create(['quiz_id' => $quiz->id, 'student_id' => $s1->id, 'started_at' => now()->subHours(2), 'submitted_at' => now()->subMinutes(100), 'is_completed' => true, 'status' => 'submitted', 'score' => 12]);
    \App\Models\QuizAttempt::create(['quiz_id' => $quiz->id, 'student_id' => $s2->id, 'started_at' => now()->subHours(2), 'submitted_at' => now()->subMinutes(105), 'is_completed' => true, 'status' => 'submitted', 'score' => 6]);
    \App\Models\QuizAttempt::create(['quiz_id' => $quiz->id, 'student_id' => $s3->id, 'started_at' => now()->subHours(2), 'is_completed' => true, 'status' => 'absent', 'score' => 0]);

    $response = $this->actingAs($teacher)->get(route('quizzes.results', [$subject, $quiz]));

    $response->assertOk();
    $response->assertSee('Custom Teacher Name 1');
    $response->assertDontSee('Global Student 1');
    // Global stats across non-absent attempts (12 and 6 => avg 9.0, max 12.0, min 6.0)
    $response->assertSee('9.0 / 15.0');
    $response->assertSee('12.0 / 15.0');
    $response->assertSee('6.0 / 15.0');
    $response->assertSee('arrow-right', false);
    $response->assertDontSee('lucide@latest', false);
});

it('analyzes quiz accurately using SQL aggregates, ignores incomplete attempts, handles essay questions, and resists group_id array crash', function () {
    app()->setLocale('ar');
    $teacher = makeQuizTeacher('analysis-q@example.com');
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'Chemistry']);
    $quiz = Quiz::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'Chem Analysis',
        'start_time' => now()->subHours(3),
        'end_time' => now()->subHour(),
        'duration_minutes' => 30,
        'total_score' => 15,
    ]);

    $mcq = $quiz->questions()->create([
        'question_text' => 'What is H2O?',
        'type' => 'multiple_choice',
        'points' => 5,
        'question_order' => 0,
    ]);
    $optWater = $mcq->options()->create(['option_text' => 'Water', 'is_correct' => true, 'option_order' => 0]);
    $optSalt = $mcq->options()->create(['option_text' => 'Salt', 'is_correct' => false, 'option_order' => 1]);

    $essay = $quiz->questions()->create([
        'question_text' => 'Explain evaporation',
        'type' => 'essay',
        'model_answer' => 'Liquid turns into gas.',
        'points' => 10,
        'question_order' => 1,
    ]);

    $s1 = \App\Models\Student::create(['user_id' => $teacher->id, 'full_name' => 'S1', 'phone' => '01011111111']);
    $s2 = \App\Models\Student::create(['user_id' => $teacher->id, 'full_name' => 'S2', 'phone' => '01022222222']);
    $s3 = \App\Models\Student::create(['user_id' => $teacher->id, 'full_name' => 'S3', 'phone' => '01033333333']);

    $a1 = \App\Models\QuizAttempt::create(['quiz_id' => $quiz->id, 'student_id' => $s1->id, 'started_at' => now()->subHours(2), 'is_completed' => true, 'status' => 'submitted', 'score' => 13]);
    $a2 = \App\Models\QuizAttempt::create(['quiz_id' => $quiz->id, 'student_id' => $s2->id, 'started_at' => now()->subHours(2), 'is_completed' => true, 'status' => 'submitted', 'score' => 3]);
    // Incomplete attempt must be ignored!
    $a3 = \App\Models\QuizAttempt::create(['quiz_id' => $quiz->id, 'student_id' => $s3->id, 'started_at' => now()->subHours(2), 'is_completed' => false, 'status' => 'started', 'score' => null]);

    \App\Models\QuizResponse::create(['quiz_attempt_id' => $a1->id, 'quiz_question_id' => $mcq->id, 'quiz_option_id' => $optWater->id]);
    \App\Models\QuizResponse::create(['quiz_attempt_id' => $a1->id, 'quiz_question_id' => $essay->id, 'essay_answer' => 'Heat turns liquid to gas', 'score' => 8]);
    // a2 skipped MCQ and scored 3 on essay
    \App\Models\QuizResponse::create(['quiz_attempt_id' => $a2->id, 'quiz_question_id' => $essay->id, 'essay_answer' => 'Short', 'score' => 3]);
    // a3 incomplete response must NOT count
    \App\Models\QuizResponse::create(['quiz_attempt_id' => $a3->id, 'quiz_question_id' => $mcq->id, 'quiz_option_id' => $optSalt->id]);

    $response = $this->actingAs($teacher)->get(route('quizzes.analysis', [
        'subject' => $subject->id,
        'quiz' => $quiz->id,
        'group_id' => ['invalid'],
    ]));

    $response->assertOk();
    $response->assertSee('What is H2O?');
    $response->assertSee('Explain evaporation');
    // Essay average of (8 + 3) / 2 = 5.5
    $response->assertSee('5.5 / 10.0');
    $response->assertSee('لم يُجب');
    $response->assertSee('arrow-right', false);
    $response->assertDontSee('lucide@latest', false);
});
