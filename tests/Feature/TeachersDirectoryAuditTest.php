<?php

use App\Models\Plan;
use App\Models\Playlist;
use App\Models\Student;
use App\Models\StudentPayment;
use App\Models\Subject;
use App\Models\Subscription;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('teachers directory requires admin role', function () {
    $teacher = User::factory()->create(['role' => 'teacher']);

    $this->actingAs($teacher)
        ->get(route('admin.teachers.index'))
        ->assertForbidden();
});

test('teachers directory counts distinct students, runs on sqlite without N+1, and renders Arabic/KPIs', function () {
    Cache::flush();

    $admin = User::factory()->create(['role' => 'admin', 'locale' => 'ar']);
    $plan = Plan::create([
        'name' => 'Pro',
        'price' => 500,
        'duration_days' => 30,
        'max_students' => 100,
        'max_files' => 50,
        'storage_limit_mb' => 500,
        'status' => 'active',
    ]);

    $teacher = User::factory()->create([
        'role' => 'teacher',
        'name' => 'أحمد المدرس',
        'phone' => '01012345678',
        'status' => 'active',
        'plan_id' => $plan->id,
    ]);

    $sub1 = Subject::create(['user_id' => $teacher->id, 'name' => 'Physics']);
    $sub2 = Subject::create(['user_id' => $teacher->id, 'name' => 'Chemistry']);

    // Same student enrolled in 2 subjects of same teacher MUST count as 1, NOT 2!
    $student = Student::create([
        'user_id' => $teacher->id,
        'full_name' => 'Ali',
        'phone' => '01099999991',
        'parents_phone' => '01099999992',
    ]);
    $sub1->students()->attach($student->id);
    $sub2->students()->attach($student->id);

    Playlist::create(['subject_id' => $sub1->id, 'name' => 'Unit 1', 'price' => 100]);
    StudentPayment::create([
        'student_id' => $student->id,
        'subject_id' => $sub1->id,
        'amount' => 300,
        'paid_at' => Carbon::now(),
        'method' => 'cash',
    ]);

    Subscription::create([
        'user_id' => $teacher->id,
        'plan_id' => $plan->id,
        'status' => 'paid',
        'started_at' => now()->subDays(25),
        'ended_at' => now()->addDays(5), // Expiring soon (within 7 days)
        'amount' => 500,
        'original_amount' => 500,
        'discount_amount' => 0,
        'method' => 'manual',
    ]);

    DB::enableQueryLog();
    DB::flushQueryLog();

    $response = $this->actingAs($admin)->get(route('admin.teachers.index'));
    $queryCount = count(DB::getQueryLog());

    $response->assertOk()
        ->assertSee('نشط')
        ->assertSee('تاريخ الانتهاء')
        ->assertSee('ج.م')
        ->assertSee('https://wa.me/201012345678', false)
        ->assertSee('data-confirm=', false)
        ->assertDontSee('onsubmit="return confirm(', false);

    $row = $response->viewData('teachers')->first();
    expect($row->total_students_count)->toBe(1);
    expect($row->total_playlists_count)->toBe(1);
    expect($row->current_month_revenue)->toBe(300.0);
    expect($row->student_limit)->toBe(100);
    expect($response->viewData('overview')['expiring_soon'])->toBe(1);
    expect($queryCount)->toBeLessThanOrEqual(15);

    // Filter: expiring_soon finds the teacher
    $expiring = $this->actingAs($admin)->get(route('admin.teachers.index', ['status' => 'expiring_soon']));
    $expiring->assertOk();
    expect($expiring->viewData('teachers')->total())->toBe(1);
});

test('editing teacher profile does not wipe existing paid subscription dates or amount', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $plan = Plan::create([
        'name' => 'Classic',
        'price' => 400,
        'duration_days' => 30,
        'max_students' => 100,
        'max_files' => 50,
        'storage_limit_mb' => 500,
        'status' => 'active',
    ]);
    $teacher = User::factory()->create([
        'role' => 'teacher',
        'name' => 'Old Name',
        'status' => 'active',
        'plan_id' => $plan->id,
    ]);

    $originalEnd = now()->addDays(20)->startOfSecond();
    $subscription = Subscription::create([
        'user_id' => $teacher->id,
        'plan_id' => $plan->id,
        'status' => 'paid',
        'started_at' => now()->subDays(10),
        'ended_at' => $originalEnd,
        'amount' => 400,
        'original_amount' => 400,
        'discount_amount' => 0,
        'method' => 'manual',
    ]);

    // Admin only changes teacher's name (no duration or amount provided)
    $this->actingAs($admin)->put(route('admin.teachers.update', $teacher), [
        'name' => 'New Name',
        'email' => $teacher->email,
        'status' => 'active',
        'plan_id' => $plan->id,
    ])->assertRedirect(route('admin.teachers.index'));

    $teacher->refresh();
    $subscription->refresh();

    expect($teacher->name)->toBe('New Name');
    expect($subscription->amount)->toBe(400);
    expect($subscription->ended_at->format('Y-m-d'))->toBe($originalEnd->format('Y-m-d'));
});

test('toggleStatus flips active and suspended and invalidates overview cache', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $teacher = User::factory()->create(['role' => 'teacher', 'status' => 'active']);

    Cache::put('admin_teachers_directory_overview', ['total' => 99], 60);

    $this->actingAs($admin)
        ->from(route('admin.teachers.index'))
        ->patch(route('admin.teachers.toggleStatus', $teacher))
        ->assertRedirect(route('admin.teachers.index'));

    expect($teacher->refresh()->status)->toBe('suspended');
    expect(Cache::has('admin_teachers_directory_overview'))->toBeFalse();

    $this->actingAs($admin)
        ->from(route('admin.teachers.index'))
        ->patch(route('admin.teachers.toggleStatus', $teacher))
        ->assertRedirect(route('admin.teachers.index'));

    expect($teacher->refresh()->status)->toBe('active');
});

test('updateLocale rejects non-teacher users with 404', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $otherAdmin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->patch(route('admin.teachers.updateLocale', $otherAdmin), ['locale' => 'ar'])
        ->assertNotFound();
});

test('deleting a teacher reassigns shared students so cascadeOnDelete does not wipe them from other teachers', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $teacher1 = User::factory()->create(['role' => 'teacher']);
    $teacher2 = User::factory()->create(['role' => 'teacher']);

    $sub1 = Subject::create(['user_id' => $teacher1->id, 'name' => 'Physics']);
    $sub2 = Subject::create(['user_id' => $teacher2->id, 'name' => 'Math']);

    $sharedStudent = Student::create([
        'user_id' => $teacher1->id,
        'full_name' => 'Shared Kid',
        'phone' => '01077777771',
        'parents_phone' => '01077777772',
    ]);
    $sub1->students()->attach($sharedStudent->id);
    $sub2->students()->attach($sharedStudent->id);

    $this->actingAs($admin)
        ->delete(route('admin.teachers.destroy', $teacher1))
        ->assertRedirect(route('admin.teachers.index'));

    // Teacher 1 is deleted, but the shared student MUST survive and belong to Teacher 2!
    expect(User::find($teacher1->id))->toBeNull();
    $survived = Student::find($sharedStudent->id);
    expect($survived)->not->toBeNull();
    expect($survived->user_id)->toBe($teacher2->id);
    expect($sub2->students()->where('students.id', $sharedStudent->id)->exists())->toBeTrue();
});

test('expiring_soon uses MAX(ended_at) and revenue excludes future-dated payments', function () {
    Cache::flush();

    $admin = User::factory()->create(['role' => 'admin']);
    $plan = Plan::create([
        'name' => 'Pro',
        'price' => 500,
        'duration_days' => 30,
        'max_students' => 100,
        'max_files' => 50,
        'storage_limit_mb' => 500,
        'status' => 'active',
    ]);

    $teacher = User::factory()->create(['role' => 'teacher', 'status' => 'active', 'plan_id' => $plan->id]);
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'Biology']);
    $student = Student::create([
        'user_id' => $teacher->id,
        'full_name' => 'Sara',
        'phone' => '01088888881',
        'parents_phone' => '01088888882',
    ]);

    // Old subscription ending in 2 days, PLUS renewed subscription ending in 35 days
    Subscription::create([
        'user_id' => $teacher->id,
        'plan_id' => $plan->id,
        'status' => 'paid',
        'started_at' => now()->subDays(28),
        'ended_at' => now()->addDays(2),
        'amount' => 500,
        'original_amount' => 500,
        'discount_amount' => 0,
        'method' => 'manual',
    ]);
    Subscription::create([
        'user_id' => $teacher->id,
        'plan_id' => $plan->id,
        'status' => 'paid',
        'started_at' => now()->addDays(2),
        'ended_at' => now()->addDays(35),
        'amount' => 500,
        'original_amount' => 500,
        'discount_amount' => 0,
        'method' => 'manual',
    ]);

    // One valid payment today + one future payment next month
    StudentPayment::create([
        'student_id' => $student->id,
        'subject_id' => $subject->id,
        'amount' => 250,
        'paid_at' => now(),
        'method' => 'cash',
    ]);
    StudentPayment::create([
        'student_id' => $student->id,
        'subject_id' => $subject->id,
        'amount' => 999,
        'paid_at' => now()->addDays(2),
        'method' => 'cash',
    ]);

    $response = $this->actingAs($admin)->get(route('admin.teachers.index'));
    $response->assertOk();

    // Renewed teacher MUST NOT count as expiring_soon
    expect($response->viewData('overview')['expiring_soon'])->toBe(0);
    // Future payment (999) MUST NOT count in current month revenue
    expect($response->viewData('teachers')->first()->current_month_revenue)->toBe(250.0);

    $expiringFilter = $this->actingAs($admin)->get(route('admin.teachers.index', ['status' => 'expiring_soon']));
    expect($expiringFilter->viewData('teachers')->total())->toBe(0);
});

test('teacher edit form leaves duration and amount empty by default and renders Arabic', function () {
    $admin = User::factory()->create(['role' => 'admin', 'locale' => 'ar']);
    $plan = Plan::create([
        'name' => 'Classic',
        'price' => 400,
        'duration_days' => 30,
        'max_students' => 100,
        'max_files' => 50,
        'storage_limit_mb' => 500,
        'status' => 'inactive',
    ]);
    $teacher = User::factory()->create(['role' => 'teacher', 'status' => 'active', 'plan_id' => $plan->id]);

    $this->actingAs($admin)
        ->get(route('admin.teachers.edit', $teacher))
        ->assertOk()
        ->assertSee('تعديل بيانات المدرس')
        ->assertSee('الباقة والاشتراك اليدوي')
        ->assertSee('Classic (غير نشط)')
        ->assertSee('name="subscription_duration_days"', false)
        ->assertSee('value=""', false);

    // Create form keeps 30 default
    $this->actingAs($admin)
        ->get(route('admin.teachers.create'))
        ->assertOk()
        ->assertSee('إضافة مدرس')
        ->assertSee('value="30"', false);
});
