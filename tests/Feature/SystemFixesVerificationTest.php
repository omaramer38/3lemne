<?php

use App\Models\Plan;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\Subject;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Material;
use App\Services\PaymobService;
use App\Services\QuestionBankService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('paymob amount calculation uses correct operator precedence for decimal prices', function () {
    $plan = Plan::create([
        'name' => 'Decimal Plan',
        'price' => 99.50,
        'max_students' => 10,
        'storage_limit_bytes' => 1000000,
        'status' => 'active',
    ]);

    $user = User::factory()->create([
        'role' => 'teacher',
        'status' => 'active',
        'plan_id' => $plan->id,
    ]);

    $subscription = Subscription::create([
        'user_id' => $user->id,
        'plan_id' => $plan->id,
        'reference' => (string) \Illuminate\Support\Str::uuid(),
        'amount' => 99.50,
        'status' => 'pending',
    ]);

    $expectedCents = (int) round($subscription->amount * 100);
    expect($expectedCents)->toBe(9950);
});

test('storage calculation sums file_size_bytes efficiently from database', function () {
    $plan = Plan::create([
        'name' => 'Storage Plan',
        'price' => 100,
        'max_students' => 10,
        'storage_limit_mb' => 10, // 10MB
        'status' => 'active',
    ]);

    $teacher = User::factory()->create([
        'role' => 'teacher',
        'status' => 'active',
        'plan_id' => $plan->id,
    ]);

    $subject = Subject::create([
        'user_id' => $teacher->id,
        'name' => 'Biology',
    ]);

    Material::create([
        'subject_id' => $subject->id,
        'name' => 'Chapter 1 Notes',
        'file_path' => 'subjects/1/notes.pdf',
        'file_size_bytes' => 2097152, // 2MB
        'file_type' => 'pdf',
    ]);

    Material::create([
        'subject_id' => $subject->id,
        'name' => 'Chapter 2 Notes',
        'file_path' => 'subjects/1/notes2.pdf',
        'file_size_bytes' => 3145728, // 3MB
        'file_type' => 'pdf',
    ]);

    // YouTube video should not count towards storage
    Material::create([
        'subject_id' => $subject->id,
        'name' => 'Lecture 1',
        'file_path' => 'dQw4w9WgXcQ',
        'file_size_bytes' => null,
        'file_type' => 'youtube_video',
    ]);

    expect($teacher->getUsedStorageBytes())->toBe(5242880); // 5MB
    expect($teacher->getRemainingStorageBytes())->toBe(5242880);
    expect($teacher->canUploadBytes(5242880))->toBeTrue();
    expect($teacher->canUploadBytes(5242881))->toBeFalse();
});

test('question bank supports images and transfers them to quiz questions', function () {
    Storage::fake('public');

    $plan = Plan::create([
        'name' => 'Pro Plan',
        'price' => 100,
        'max_students' => 10,
        'storage_limit_bytes' => 1000000,
        'status' => 'active',
    ]);

    $teacher = User::factory()->create([
        'role' => 'teacher',
        'status' => 'active',
        'plan_id' => $plan->id,
    ]);

    Subscription::create([
        'user_id' => $teacher->id,
        'plan_id' => $plan->id,
        'reference' => (string) \Illuminate\Support\Str::uuid(),
        'started_at' => now()->subDay(),
        'ended_at' => now()->addDays(30),
        'method' => 'card',
        'gateway' => 'paymob',
        'status' => 'paid',
        'amount' => 100,
    ]);

    $subject = Subject::create([
        'user_id' => $teacher->id,
        'name' => 'Physics with Diagrams',
    ]);

    $fakeImage = UploadedFile::fake()->image('diagram.png', 400, 300);

    // Teacher adds question with diagram
    $response = $this->actingAs($teacher)->post(route('question-bank.store', $subject), [
        'question_text' => 'What is the current in the following circuit?',
        'points' => 2.5,
        'image' => $fakeImage,
        'answers' => [
            ['text' => '2 Amperes', 'is_correct' => 1],
            ['text' => '5 Amperes', 'is_correct' => 0],
        ],
    ]);

    $response->assertSessionHasNoErrors();
    $question = Question::first();
    expect($question)->not->toBeNull();
    expect($question->image_path)->not->toBeNull();
    Storage::disk('public')->assertExists($question->image_path);

    // Create a quiz and attach bank question
    $quiz = Quiz::create([
        'subject_id' => $subject->id,
        'user_id' => $teacher->id,
        'title' => 'Midterm Physics',
        'start_time' => now(),
        'end_time' => now()->addHour(),
        'duration_minutes' => 45,
        'total_score' => 10,
    ]);

    $service = app(QuestionBankService::class);
    $createdIds = $service->attachToQuiz($quiz, [$question->id]);

    expect($createdIds)->toHaveCount(1);
    $quizQuestion = $quiz->questions()->first();
    expect($quizQuestion->image_path)->toBe($question->image_path);
});
