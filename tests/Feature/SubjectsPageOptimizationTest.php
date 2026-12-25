<?php

use App\Models\Announcement;
use App\Models\Plan;
use App\Models\Playlist;
use App\Models\PlaylistPayment;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Student;
use App\Models\StudentPayment;
use App\Models\Subject;
use App\Models\Subscription;
use App\Models\SystemTutorial;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Cache::flush();
});

function createSubscribedTeacher(): array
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
    ]);

    $subscription = Subscription::create([
        'user_id' => $teacher->id,
        'plan_id' => $plan->id,
        'reference' => 'SUB-' . uniqid(),
        'started_at' => now()->subDays(5),
        'ended_at' => now()->addDays(25),
        'method' => 'cash',
        'status' => 'paid',
        'original_amount' => 300,
        'discount_amount' => 0,
        'amount' => 300,
    ]);

    return [$teacher, $plan, $subscription];
}

it('adds and rolls back missing performance indexes on quiz_attempts and playlist_payments', function () {
    expect(Schema::hasIndex('quiz_attempts', 'qa_completed_started_at'))->toBeTrue();
    expect(Schema::hasIndex('playlist_payments', 'pp_subject_paid_at'))->toBeTrue();

    $migration = require database_path('migrations/2026_12_25_150000_add_subjects_dashboard_indexes.php');
    $migration->down();

    expect(Schema::hasIndex('quiz_attempts', 'qa_completed_started_at'))->toBeFalse();
    expect(Schema::hasIndex('playlist_payments', 'pp_subject_paid_at'))->toBeFalse();

    $migration->up();
});

it('paginates subjects and supports server-side search across all pages', function () {
    [$teacher] = createSubscribedTeacher();

    for ($i = 1; $i <= 14; $i++) {
        Subject::create([
            'user_id' => $teacher->id,
            'name' => $i === 1 ? 'Rare Biology Subject' : "Subject {$i}",
            'description' => "Description {$i}",
            'created_at' => now()->subDays(20 - $i),
        ]);
    }

    $response = $this->actingAs($teacher)->get(route('subjects.index'));
    $response->assertOk();
    $response->assertViewHas('subjects', fn ($subjects) => $subjects->count() === 12 && $subjects->hasPages());
    $response->assertDontSee('card.innerHTML');

    $searchResponse = $this->actingAs($teacher)->get(route('subjects.index', ['q' => 'Rare Biology']));
    $searchResponse->assertOk();
    $searchResponse->assertSee('Rare Biology Subject');
    $searchResponse->assertViewHas('subjects', fn ($subjects) => $subjects->total() === 1);
});

it('computes accurate global and per-subject profits with consolidated queries', function () {
    [$teacher] = createSubscribedTeacher();

    $subjectA = Subject::create(['user_id' => $teacher->id, 'name' => 'Math']);
    $subjectB = Subject::create(['user_id' => $teacher->id, 'name' => 'Physics']);

    $student = Student::create([
        'user_id' => $teacher->id,
        'full_name' => 'Ali Student',
        'phone' => '01000000001',
    ]);

    $playlist = Playlist::create([
        'subject_id' => $subjectB->id,
        'name' => 'Unit 1',
    ]);

    StudentPayment::create([
        'student_id' => $student->id,
        'subject_id' => $subjectA->id,
        'amount' => 200,
        'paid_at' => now(),
    ]);

    StudentPayment::create([
        'student_id' => $student->id,
        'subject_id' => $subjectA->id,
        'amount' => 150,
        'paid_at' => now()->subMonthNoOverflow()->startOfMonth()->addDay(),
    ]);

    PlaylistPayment::create([
        'student_id' => $student->id,
        'subject_id' => $subjectB->id,
        'playlist_id' => $playlist->id,
        'amount' => 300,
        'paid_at' => now(),
    ]);

    PlaylistPayment::create([
        'student_id' => $student->id,
        'subject_id' => $subjectB->id,
        'playlist_id' => $playlist->id,
        'amount' => 100,
        'paid_at' => now()->subMonthNoOverflow()->startOfMonth()->addDay(),
    ]);

    $response = $this->actingAs($teacher)->get(route('subjects.index'));
    $response->assertOk();
    $response->assertViewHas('currentMonthProfit', fn ($v) => (float) $v === 500.0);
    $response->assertViewHas('lastMonthProfit', fn ($v) => (float) $v === 250.0);
    $response->assertViewHas('subjectCurrentProfits', fn ($map) => (float) $map[$subjectA->id] === 200.0 && (float) $map[$subjectB->id] === 300.0);
    $response->assertViewHas('subjectLastProfits', fn ($map) => (float) $map[$subjectA->id] === 150.0 && (float) $map[$subjectB->id] === 100.0);
});

it('caches subscription with eager-loaded plan and live quiz stats', function () {
    [$teacher] = createSubscribedTeacher();

    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'Chemistry']);
    $student = Student::create([
        'user_id' => $teacher->id,
        'full_name' => 'Sara Student',
        'phone' => '01000000002',
    ]);
    $quiz = Quiz::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'Midterm',
        'start_time' => now()->subHour(),
        'end_time' => now()->addHour(),
        'duration_minutes' => 60,
        'is_active' => true,
        'total_score' => 10,
    ]);

    QuizAttempt::create([
        'quiz_id' => $quiz->id,
        'student_id' => $student->id,
        'started_at' => now()->subMinutes(10),
        'is_completed' => false,
        'status' => 'started',
    ]);

    $response = $this->actingAs($teacher)->get(route('subjects.index'));
    $response->assertOk();
    $response->assertViewHas('liveStudentsCount', 1);

    $cachedSub = Cache::get("user_subscription:{$teacher->id}");
    expect($cachedSub)->not->toBeNull();
    expect($cachedSub->relationLoaded('plan'))->toBeTrue();
    expect(Cache::has("teacher_live_quizzes:{$teacher->id}"))->toBeTrue();
});

it('uses shared cache keys for announcements and tutorials and blocks invalid dismissals', function () {
    [$teacher] = createSubscribedTeacher();
    $otherTeacher = User::factory()->create(['role' => 'teacher']);

    $otherTutorial = SystemTutorial::create([
        'title' => 'Secret Tutorial',
        'video_url' => 'https://youtu.be/dQw4w9WgXcQ',
        'is_active' => true,
        'target_user_id' => $otherTeacher->id,
    ]);

    $otherAnnouncement = Announcement::create([
        'message' => 'Private Announcement',
        'type' => 'info',
        'is_active' => true,
        'target_type' => 'user',
        'target_user_id' => $otherTeacher->id,
    ]);

    Cache::flush();
    expect(SystemTutorial::latestForUser($teacher->id))->toBeNull();
    expect(Announcement::latestForUser($teacher))->toBeNull();
    expect(Cache::has(SystemTutorial::ACTIVE_LIST_CACHE_KEY))->toBeTrue();
    expect(Cache::has(Announcement::ACTIVE_LIST_CACHE_KEY))->toBeTrue();

    $this->actingAs($teacher)
        ->post(route('tutorials.dismiss'), ['tutorial_id' => $otherTutorial->id])
        ->assertSessionHas('error');

    $this->actingAs($teacher)
        ->post(route('announcements.dismiss'), ['announcement_id' => $otherAnnouncement->id])
        ->assertSessionHas('error');

    expect($teacher->fresh()->last_tutorial_dismissed_id)->toBeNull();
    expect($teacher->fresh()->dismissed_announcement_id)->toBeNull();

    // Updating a model automatically invalidates the shared cache key
    $otherTutorial->update(['is_active' => false]);
    expect(Cache::has(SystemTutorial::ACTIVE_LIST_CACHE_KEY))->toBeFalse();

    $otherAnnouncement->update(['is_active' => false]);
    expect(Cache::has(Announcement::ACTIVE_LIST_CACHE_KEY))->toBeFalse();
});

it('validates description max length and returns urls JSON on AJAX subject creation', function () {
    [$teacher] = createSubscribedTeacher();

    $this->actingAs($teacher)
        ->postJson(route('subjects.store'), [
            'name' => 'Too Long Subject',
            'description' => str_repeat('a', 2001),
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['description']);

    $createResponse = $this->actingAs($teacher)
        ->postJson(route('subjects.store'), [
            'name' => '<b>Safe Subject</b>',
            'description' => 'Valid description',
        ]);

    $createResponse->assertCreated()
        ->assertJsonStructure(['subject', 'urls' => ['show', 'quizzes'], 'message']);
});
