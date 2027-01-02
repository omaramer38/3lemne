<?php

use App\Models\Material;
use App\Models\Plan;
use App\Models\Playlist;
use App\Models\PlaylistPayment;
use App\Models\Quiz;
use App\Models\Student;
use App\Models\StudentPayment;
use App\Models\Subject;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    app()->setLocale('ar');
});

it('forbids non-admin users from viewing admin teacher details', function () {
    $teacher = User::factory()->create(['role' => 'teacher']);

    $this->actingAs($teacher)
        ->get(route('admin.teachers.show', $teacher))
        ->assertForbidden();
});

it('returns 404 when viewing a non-teacher user via admin teacher details', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $otherAdmin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->get(route('admin.teachers.show', $otherAdmin))
        ->assertNotFound();
});

it('renders teacher subjects, SQL aggregates, usage, subscriptions, and hides subjects link from sidebar', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $plan = Plan::create([
        'name' => 'باقة المحترفين',
        'max_students' => 100,
        'max_files' => 50,
        'storage_limit_mb' => 500,
        'price' => 400,
        'duration_days' => 30,
        'status' => 'active',
    ]);

    $teacher = User::factory()->create([
        'role' => 'teacher',
        'name' => 'أحمد محمود',
        'email' => 'ahmed.teacher@example.com',
        'status' => 'active',
        'plan_id' => $plan->id,
    ]);

    $subject = Subject::create([
        'user_id' => $teacher->id,
        'name' => 'أحياء',
    ]);

    $student = Student::create([
        'user_id' => $teacher->id,
        'full_name' => 'سارة علي',
        'phone' => '01012345678',
    ]);
    $student->subjects()->attach($subject->id);

    $playlist = Playlist::create([
        'subject_id' => $subject->id,
        'name' => 'مراجعة ليلة الامتحان',
        'is_active' => true,
        'requires_payment' => true,
        'price' => 200,
    ]);

    Material::create([
        'subject_id' => $subject->id,
        'playlist_id' => $playlist->id,
        'name' => 'ملزمة الأولى',
        'file_path' => 'materials/sample.pdf',
        'file_type' => 'pdf',
        'file_size_bytes' => 5 * 1024 * 1024, // 5 MB
        'is_active' => true,
    ]);

    Quiz::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'كويز الفصل الأول',
        'is_active' => true,
        'start_time' => now()->subHour(),
        'end_time' => now()->addHour(),
        'duration_minutes' => 30,
        'total_score' => 10,
    ]);

    StudentPayment::create([
        'user_id' => $teacher->id,
        'student_id' => $student->id,
        'subject_id' => $subject->id,
        'type' => 'monthly',
        'amount' => 300,
        'paid_at' => now(),
    ]);

    PlaylistPayment::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'playlist_id' => $playlist->id,
        'student_id' => $student->id,
        'amount' => 200,
        'method' => 'cash',
        'paid_at' => now(),
    ]);

    Subscription::create([
        'user_id' => $teacher->id,
        'plan_id' => $plan->id,
        'amount' => 400,
        'method' => 'instapay',
        'status' => 'paid',
        'started_at' => now()->subDays(5),
        'ended_at' => now()->addDays(25),
    ]);

    DB::flushQueryLog();
    DB::enableQueryLog();

    $response = $this->actingAs($admin)
        ->get(route('admin.teachers.show', $teacher));

    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    $response->assertOk()
        ->assertSee('أحمد محمود')
        ->assertSee('أحياء')
        ->assertSee('باقة المحترفين')
        ->assertSee('500') // total subject revenue (300 + 200)
        ->assertSee('400') // paid to platform total
        ->assertSee('5.0') // storage MB
        ->assertSee(route('admin.platform.quizzes', ['teacher_id' => $teacher->id]), false)
        ->assertSee(route('admin.platform.materials', ['teacher_id' => $teacher->id]), false)
        ->assertSee('data-confirm=', false)
        ->assertDontSee(route('admin.platform.subjects'), false)
        ->assertSee('المراقبة والنظام')
        ->assertSee('المدرسون والمحتوى')
        ->assertSee('المالية والباقات')
        ->assertSee('الإدارة والإعدادات')
        ->assertViewHas('stats', fn (array $stats) => $stats['subjects_count'] === 1
            && $stats['students_count'] === 1
            && abs($stats['storage_used_mb'] - 5.0) < 0.01
            && abs($stats['total_revenue'] - 500.0) < 0.01
            && abs($stats['month_revenue'] - 500.0) < 0.01
            && abs($stats['platform_paid_total'] - 400.0) < 0.01);

    // Bounded query count (no N+1)
    expect(count($queries))->toBeLessThanOrEqual(14);
});

it('links teachers index rows to admin.teachers.show', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $teacher = User::factory()->create(['role' => 'teacher', 'name' => 'أستاذ تجريبي']);

    $this->actingAs($admin)
        ->get(route('admin.teachers.index'))
        ->assertOk()
        ->assertSee(route('admin.teachers.show', $teacher), false);
});

it('backfills legacy null file sizes and marks expired paid subscriptions clearly', function () {
    Storage::fake('public');
    $content = str_repeat('a', 2 * 1024 * 1024); // 2 MB
    Storage::disk('public')->put('materials/legacy.pdf', $content);

    $admin = User::factory()->create(['role' => 'admin']);
    $plan = Plan::create([
        'name' => 'باقة أساسية',
        'max_students' => 50,
        'max_files' => 20,
        'storage_limit_mb' => 100,
        'price' => 200,
        'duration_days' => 30,
        'status' => 'active',
    ]);

    $teacher = User::factory()->create([
        'role' => 'teacher',
        'name' => 'مدرس قديم',
        'email' => 'legacy@example.com',
        'status' => 'active',
        'plan_id' => $plan->id,
    ]);

    $subject = Subject::create([
        'user_id' => $teacher->id,
        'name' => 'فيزياء',
    ]);

    $material = Material::create([
        'subject_id' => $subject->id,
        'name' => 'ملزمة قديمة',
        'file_path' => 'materials/legacy.pdf',
        'file_type' => 'pdf',
        'file_size_bytes' => null,
        'is_active' => true,
    ]);

    $missingMaterial = Material::create([
        'subject_id' => $subject->id,
        'name' => 'ملزمة مفقودة',
        'file_path' => 'materials/does-not-exist.pdf',
        'file_type' => 'pdf',
        'file_size_bytes' => null,
        'is_active' => true,
    ]);

    Subscription::create([
        'user_id' => $teacher->id,
        'plan_id' => $plan->id,
        'amount' => 200,
        'method' => 'cash',
        'status' => 'paid',
        'started_at' => now()->subDays(40),
        'ended_at' => now()->subDays(10),
    ]);

    // GET page must be pure read-only SQL (no disk I/O or DB writes)
    $this->actingAs($admin)
        ->get(route('admin.teachers.show', $teacher))
        ->assertOk()
        ->assertSee('تاريخ انتهاء آخر اشتراك مدفوع')
        ->assertSee('منتهي')
        ->assertViewHas('stats', fn (array $stats) => abs($stats['storage_used_mb'] - 0.0) < 0.01
            && $stats['storage_unknown_count'] === 2
            && $stats['is_subscription_expired'] === true);

    expect($material->fresh()->file_size_bytes)->toBeNull();

    // Dry-run must not modify DB
    $this->artisan('materials:backfill-sizes --dry-run')->assertSuccessful();
    expect($material->fresh()->file_size_bytes)->toBeNull();

    // Actual backfill updates existing file and leaves missing file NULL
    $this->artisan('materials:backfill-sizes')->assertSuccessful();
    expect($material->fresh()->file_size_bytes)->toBe(2 * 1024 * 1024)
        ->and($missingMaterial->fresh()->file_size_bytes)->toBeNull();

    // Subsequent GET reflects DB-stored size with zero disk checks
    $this->actingAs($admin)
        ->get(route('admin.teachers.show', $teacher))
        ->assertOk()
        ->assertSee('2.0')
        ->assertViewHas('stats', fn (array $stats) => abs($stats['storage_used_mb'] - 2.0) < 0.01
            && $stats['storage_unknown_count'] === 1
            && $stats['is_subscription_expired'] === true);
});
