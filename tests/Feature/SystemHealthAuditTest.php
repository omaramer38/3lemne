<?php

use App\DTOs\SystemHealthDTO;
use App\Models\User;
use App\Services\SystemLoadMonitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

test('system health requires admin role', function () {
    $teacher = User::factory()->create(['role' => 'teacher']);

    $this->actingAs($teacher)
        ->get(route('admin.system-health'))
        ->assertForbidden();
});

test('SystemHealthDTO rounds float metrics on construction and toArray', function () {
    $dto = new SystemHealthDTO('normal', 63.859375, 12.3456, 4.5678, 5, 99.9876, 3, null, true, true);

    expect($dto->cpu)->toBe(63.86);
    expect($dto->redis_memory)->toBe(12.35);
    expect($dto->redis_latency)->toBe(4.57);
    expect($dto->cache_hit_ratio)->toBe(99.99);
    expect($dto->redis_enabled)->toBeTrue();
    expect($dto->sessions_tracked)->toBeTrue();
    expect($dto->toArray())->toMatchArray([
        'cpu' => 63.86,
        'redis_memory' => 12.35,
        'redis_latency' => 4.57,
        'cache_hit_ratio' => 99.99,
        'redis_enabled' => true,
        'sessions_tracked' => true,
    ]);
});

test('system health page renders rounded values, Arabic status, honest disabled states, and safe JS', function () {
    Cache::flush();

    $admin = User::factory()->create([
        'role' => 'admin',
        'locale' => 'ar',
    ]);

    // Pre-seed cached DTO with unrounded source values
    Cache::put('admin_system_health', new SystemHealthDTO(
        'normal',
        63.859375,
        0,
        0,
        0,
        0,
        0,
        null,
        false,
        false
    ), 60);

    $response = $this->actingAs($admin)->get(route('admin.system-health'));

    $response->assertOk()
        ->assertSee('63.86%')
        ->assertDontSee('63.859375%')
        ->assertSee('عادي')
        ->assertDontSee('NORMAL')
        ->assertSee('موقوف')
        ->assertSee('غير متاح')
        ->assertSee("querySelector('svg, i')", false)
        ->assertSee('data-confirm=', false)
        ->assertDontSee('onsubmit="return confirm(', false);

    // JSON endpoint returns exact rounded payload and flags
    $this->actingAs($admin)
        ->getJson(route('admin.system-health'))
        ->assertOk()
        ->assertJson([
            'status' => 'normal',
            'cpu' => 63.86,
            'redis_enabled' => false,
            'sessions_tracked' => false,
        ]);
});

test('pause and resume quiz endpoints invalidate system health caches', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $monitor = app(SystemLoadMonitor::class);

    // Ensure clean starting state
    $monitor->setQuizMode('normal');

    Cache::put('admin_system_health', new SystemHealthDTO('normal', 10, 0, 0, 0, 0, 0, null), 60);
    Cache::put('cached_system_load_status', 'normal', 60);

    $this->actingAs($admin)
        ->from(route('admin.system-health'))
        ->post(route('admin.system-health.pause'))
        ->assertRedirect(route('admin.system-health'));

    expect(Cache::has('admin_system_health'))->toBeFalse();
    expect(Cache::has('cached_system_load_status'))->toBeFalse();
    expect($monitor->isQuizPaused())->toBeTrue();

    // Restore normal state so lock file doesn't linger
    $this->actingAs($admin)
        ->from(route('admin.system-health'))
        ->post(route('admin.system-health.resume'))
        ->assertRedirect(route('admin.system-health'));

    expect($monitor->isQuizPaused())->toBeFalse();
});

test('admin pause button still pauses quizzes even when QUIZ_MODE=normal is configured', function () {
    config(['app.quiz_mode' => 'normal']);

    $admin = User::factory()->create(['role' => 'admin']);
    $monitor = app(SystemLoadMonitor::class);
    $monitor->setQuizMode('normal');

    expect($monitor->isQuizPaused())->toBeFalse();

    $this->actingAs($admin)->post(route('admin.system-health.pause'));
    expect($monitor->isQuizPaused())->toBeTrue();

    // Clean up lock file
    $this->actingAs($admin)->post(route('admin.system-health.resume'));
    expect($monitor->isQuizPaused())->toBeFalse();
});

test('pausing quizzes blocks logged-in portal students from starting a quiz and resuming allows it', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $teacher = User::factory()->create(['role' => 'teacher']);
    $subject = \App\Models\Subject::create([
        'user_id' => $teacher->id,
        'name' => 'Physics',
    ]);
    $student = \App\Models\Student::create([
        'user_id' => $teacher->id,
        'full_name' => 'Omar Student',
        'phone' => '01099999991',
        'parents_phone' => '01099999992',
        'password' => bcrypt('secret123'),
    ]);
    $subject->students()->attach($student->id);

    $quiz = \App\Models\Quiz::create([
        'subject_id' => $subject->id,
        'user_id' => $teacher->id,
        'title' => 'Midterm',
        'start_time' => now()->subMinutes(5),
        'end_time' => now()->addHour(),
        'duration_minutes' => 30,
        'is_active' => true,
        'total_score' => 10,
    ]);

    // Pause quizzes as admin
    $this->actingAs($admin)->post(route('admin.system-health.pause'));

    // Portal student is blocked before any DB transaction / attempt creation
    $this->actingAs($student, 'student')
        ->from(route('student.quizzes.list', $subject))
        ->post(route('quizzes.start', [$subject, $quiz]))
        ->assertRedirect(route('student.quizzes.list', $subject))
        ->assertSessionHas('error');

    expect(\App\Models\QuizAttempt::count())->toBe(0);

    // Resume quizzes as admin
    $this->actingAs($admin)->post(route('admin.system-health.resume'));

    // Portal student can now start the quiz
    $this->actingAs($student, 'student')
        ->post(route('quizzes.start', [$subject, $quiz]))
        ->assertRedirect();

    expect(\App\Models\QuizAttempt::count())->toBe(1);
});

test('SystemLoadControl skips latency cache writes on admin routes', function () {
    Cache::flush();

    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)->get(route('admin.system-health'))->assertOk();

    expect(Cache::has('system_avg_latency_ms'))->toBeFalse();
});
