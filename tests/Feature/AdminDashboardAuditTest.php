<?php

use App\Models\Announcement;
use App\Models\Plan;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Subscription;
use App\Models\User;
use App\Services\SystemLoadMonitor;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('admin dashboard requires admin role', function () {
    $teacher = User::factory()->create(['role' => 'teacher']);

    $this->actingAs($teacher)
        ->get(route('admin.dashboard'))
        ->assertForbidden();
});

test('preference endpoints reject GET and accept CSRF-protected POST', function () {
    $admin = User::factory()->create([
        'role' => 'admin',
        'locale' => 'en',
        'theme' => 'light',
    ]);

    $this->actingAs($admin)
        ->get('/set-locale/ar')
        ->assertStatus(405);

    $this->actingAs($admin)
        ->get('/set-theme/dark')
        ->assertStatus(405);

    $this->actingAs($admin)
        ->from(route('admin.dashboard'))
        ->post(route('set-locale', 'ar'))
        ->assertRedirect(route('admin.dashboard'));

    $this->actingAs($admin)
        ->from(route('admin.dashboard'))
        ->post(route('set-theme', 'dark'))
        ->assertRedirect(route('admin.dashboard'));

    $admin->refresh();
    expect($admin->locale)->toBe('ar');
    expect($admin->theme)->toBe('dark');
});

test('QuizAttempt scopeLive works on sqlite and respects duration, completion, and soft deletes', function () {
    $teacher = User::factory()->create(['role' => 'teacher']);
    $subject = Subject::create([
        'user_id' => $teacher->id,
        'name' => 'Math',
    ]);
    $student = Student::create([
        'user_id' => $teacher->id,
        'full_name' => 'Ali Hassan',
        'phone' => '01000000001',
        'parents_phone' => '01000000002',
    ]);

    $quiz = Quiz::create([
        'subject_id' => $subject->id,
        'user_id' => $teacher->id,
        'title' => 'Active Quiz',
        'start_time' => Carbon::now()->subMinutes(10),
        'end_time' => Carbon::now()->addHours(1),
        'duration_minutes' => 30,
        'is_active' => true,
        'total_score' => 10,
    ]);

    // 1. Live attempt (started 10m ago, 30m duration, not completed)
    QuizAttempt::create([
        'quiz_id' => $quiz->id,
        'student_id' => $student->id,
        'started_at' => Carbon::now()->subMinutes(10),
        'is_completed' => false,
    ]);

    // 2. Expired attempt (started 45m ago, 30m duration)
    QuizAttempt::create([
        'quiz_id' => $quiz->id,
        'student_id' => $student->id,
        'started_at' => Carbon::now()->subMinutes(45),
        'is_completed' => false,
    ]);

    // 3. Completed attempt
    QuizAttempt::create([
        'quiz_id' => $quiz->id,
        'student_id' => $student->id,
        'started_at' => Carbon::now()->subMinutes(5),
        'is_completed' => true,
    ]);

    // 4. Future started_at attempt
    QuizAttempt::create([
        'quiz_id' => $quiz->id,
        'student_id' => $student->id,
        'started_at' => Carbon::now()->addMinutes(10),
        'is_completed' => false,
    ]);

    // 5. Soft-deleted quiz attempt
    $deletedQuiz = Quiz::create([
        'subject_id' => $subject->id,
        'user_id' => $teacher->id,
        'title' => 'Deleted Quiz',
        'start_time' => Carbon::now()->subMinutes(10),
        'end_time' => Carbon::now()->addHours(1),
        'duration_minutes' => 30,
        'is_active' => true,
        'total_score' => 10,
    ]);
    QuizAttempt::create([
        'quiz_id' => $deletedQuiz->id,
        'student_id' => $student->id,
        'started_at' => Carbon::now()->subMinutes(5),
        'is_completed' => false,
    ]);
    $deletedQuiz->delete();

    expect(QuizAttempt::live()->count())->toBe(1);
});

test('admin dashboard renders Arabic safely, shows real status, and reuses caches with low queries', function () {
    Cache::flush();

    $admin = User::factory()->create([
        'role' => 'admin',
        'name' => 'أحمد المدير',
        'locale' => 'ar',
    ]);

    $activePlan = Plan::create([
        'name' => 'Pro',
        'price' => 100,
        'duration_days' => 30,
        'max_students' => 100,
        'max_files' => 50,
        'storage_limit_mb' => 500,
        'status' => 'active',
    ]);
    Plan::create([
        'name' => 'Old',
        'price' => 50,
        'duration_days' => 30,
        'max_students' => 50,
        'max_files' => 20,
        'storage_limit_mb' => 200,
        'status' => 'inactive',
    ]);

    User::factory()->create([
        'role' => 'teacher',
        'name' => 'محمد علي',
        'plan_id' => $activePlan->id,
    ]);

    Announcement::create([
        'message' => 'Global alert',
        'type' => 'info',
        'is_active' => true,
        'target_type' => 'all',
    ]);

    // Simulate HIGH system load so status chips are NOT hardcoded "Stable"
    Cache::put('cached_system_load_status', SystemLoadMonitor::STATUS_HIGH, 60);

    $response = $this->actingAs($admin)->get(route('admin.dashboard'));

    $response->assertOk()
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertSee('Global alert')
        ->assertSee('1 / 2')
        ->assertSee('الحوادث والأعطال')
        ->assertSee('ضغط مرتفع')
        ->assertSee('status-chip warning')
        ->assertSee('noindex, nofollow')
        ->assertSee('الباقات المتاحة')
        ->assertSee('يختبرون الآن')
        ->assertDontSee('lucide@latest')
        ->assertDontSee('application/ld+json')
        ->assertSee('م');

    // Warm request should execute very few SQL queries (no N+1, no dead count queries)
    DB::enableQueryLog();
    DB::flushQueryLog();

    $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
    $queryCount = count(DB::getQueryLog());

    expect($queryCount)->toBeLessThanOrEqual(4);
});

test('Subscription lifecycle invalidates admin pending subscriptions count cache', function () {
    $teacher = User::factory()->create(['role' => 'teacher']);
    $plan = Plan::create([
        'name' => 'Starter',
        'price' => 100,
        'duration_days' => 30,
        'max_students' => 50,
        'max_files' => 20,
        'storage_limit_mb' => 200,
        'status' => 'active',
    ]);

    Cache::put('admin_pending_subscriptions_count', 99, 60);
    Cache::put('admin_teachers_directory_overview', ['expiring_soon' => 5], 60);

    $subscription = Subscription::create([
        'user_id' => $teacher->id,
        'plan_id' => $plan->id,
        'status' => 'pending',
        'amount' => 100,
        'original_amount' => 100,
        'discount_amount' => 0,
        'method' => 'manual',
    ]);

    expect(Cache::has('admin_pending_subscriptions_count'))->toBeFalse();
    expect(Cache::has('admin_teachers_directory_overview'))->toBeFalse();

    Cache::put('admin_pending_subscriptions_count', 42, 60);
    Cache::put('admin_teachers_directory_overview', ['expiring_soon' => 2], 60);
    $subscription->delete();

    expect(Cache::has('admin_pending_subscriptions_count'))->toBeFalse();
    expect(Cache::has('admin_teachers_directory_overview'))->toBeFalse();
});
