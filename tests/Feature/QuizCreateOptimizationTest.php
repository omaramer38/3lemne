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
