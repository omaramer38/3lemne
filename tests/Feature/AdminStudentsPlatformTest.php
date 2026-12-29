<?php

use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Student;
use App\Models\StudentPayment;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

beforeEach(function () {
    Cache::flush();
    app()->setLocale('ar');
});

it('forbids non-admin users from accessing admin students registry', function () {
    $teacher = User::factory()->create(['role' => 'teacher']);

    $this->actingAs($teacher)
        ->get(route('admin.platform.students'))
        ->assertForbidden();
});

it('validates search array and teacher_id inputs instead of throwing 500', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->from(route('admin.platform.students'))
        ->get(route('admin.platform.students', ['search' => ['bad']]))
        ->assertRedirect(route('admin.platform.students'))
        ->assertSessionHasErrors('search');

    $this->actingAs($admin)
        ->from(route('admin.platform.students'))
        ->get(route('admin.platform.students', ['search' => str_repeat('a', 256)]))
        ->assertRedirect(route('admin.platform.students'))
        ->assertSessionHasErrors('search');

    $this->actingAs($admin)
        ->from(route('admin.platform.students'))
        ->get(route('admin.platform.students', ['teacher_id' => $admin->id]))
        ->assertRedirect(route('admin.platform.students'))
        ->assertSessionHasErrors('teacher_id');
});

it('searches by name, phone prefix, and teacher email and separates total from filtered count', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $teacherA = User::factory()->create(['role' => 'teacher', 'name' => 'أحمد علي', 'email' => 'alpha@example.com']);
    $teacherB = User::factory()->create(['role' => 'teacher', 'name' => 'منى حسن', 'email' => 'beta@example.com']);

    Student::create([
        'user_id' => $teacherA->id,
        'full_name' => 'ابراهيم خالد احمد',
        'phone' => '01010147852',
    ]);

    Student::create([
        'user_id' => $teacherB->id,
        'full_name' => 'محمود احمد',
        'phone' => '01099998888',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.platform.students', ['search' => 'beta@example.com']))
        ->assertOk()
        ->assertSee('محمود احمد')
        ->assertDontSee('ابراهيم خالد احمد')
        ->assertSee('نتائج البحث')
        ->assertSee('مسح الفلاتر')
        ->assertViewHas('totalStudents', 2);

    $this->actingAs($admin)
        ->get(route('admin.platform.students', ['search' => '010101']))
        ->assertOk()
        ->assertSee('ابراهيم خالد احمد')
        ->assertDontSee('محمود احمد');

    $this->actingAs($admin)
        ->get(route('admin.platform.students', ['teacher_id' => $teacherA->id]))
        ->assertOk()
        ->assertSee('ابراهيم خالد احمد')
        ->assertDontSee('محمود احمد')
        ->assertSee('مسح الفلاتر');
});

it('renders valid arabic initials, handles null user safely, hides empty pagination, and avoids N+1 queries', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $teacher = User::factory()->create(['role' => 'teacher', 'email' => 'teacher@example.com']);

    for ($i = 1; $i <= 5; $i++) {
        Student::create([
            'user_id' => $i === 5 ? null : $teacher->id,
            'full_name' => "إبراهيم طالب {$i}",
            'phone' => "0100000000{$i}",
        ]);
    }

    DB::flushQueryLog();
    DB::enableQueryLog();

    $response = $this->actingAs($admin)
        ->get(route('admin.platform.students'));

    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    $response->assertOk()
        ->assertSee('إ')
        ->assertDontSee("\u{FFFD}")
        ->assertDontSee('nav role="navigation"', false);

    // Constant query count (student count, paginate count, students page, eager-loaded users, teachers list)
    expect(count($queries))->toBeLessThanOrEqual(8);
});

it('computes student details aggregates via SQL and handles nullable user safely', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $teacher = User::factory()->create(['role' => 'teacher']);
    $subject = Subject::create([
        'user_id' => $teacher->id,
        'name' => 'الرياضيات',
        'grade' => 'الصف الثالث الثانوي',
    ]);

    $student = Student::create([
        'user_id' => null,
        'full_name' => 'طالب بدون معلم',
        'phone' => '01234567890',
    ]);

    $student->subjects()->attach($subject->id);

    StudentPayment::create([
        'user_id' => $teacher->id,
        'student_id' => $student->id,
        'subject_id' => $subject->id,
        'type' => 'monthly',
        'amount' => 300,
        'paid_at' => now(),
    ]);

    $quiz = Quiz::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'اختبار الجبر',
        'is_active' => true,
        'start_time' => now()->subHour(),
        'end_time' => now()->addHour(),
        'duration_minutes' => 30,
    ]);

    QuizAttempt::create([
        'quiz_id' => $quiz->id,
        'student_id' => $student->id,
        'score' => 80,
        'is_completed' => true,
        'status' => 'submitted',
        'started_at' => now()->subMinutes(20),
        'submitted_at' => now(),
    ]);

    $this->actingAs($admin)
        ->get(route('admin.platform.students.show', $student))
        ->assertOk()
        ->assertSee('طالب بدون معلم')
        ->assertSee('300')
        ->assertSee('80%');
});

it('creates and drops listing indexes on students table cleanly', function () {
    $migration = require database_path('migrations/2026_12_29_150000_add_listing_indexes_to_students_table.php');

    $migration->down();
    expect(Schema::hasIndex('students', 'students_deleted_created_index'))->toBeFalse();
    expect(Schema::hasIndex('students', 'students_user_deleted_created_index'))->toBeFalse();

    $migration->up();
    expect(Schema::hasIndex('students', 'students_deleted_created_index'))->toBeTrue();
    expect(Schema::hasIndex('students', 'students_user_deleted_created_index'))->toBeTrue();
});

it('invalidates cached student count and teacher filter list immediately on model changes', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $teacher = User::factory()->create(['role' => 'teacher', 'name' => 'أستاذ قديم']);

    $this->actingAs($admin)
        ->get(route('admin.platform.students'))
        ->assertOk()
        ->assertViewHas('totalStudents', 0)
        ->assertSee('أستاذ قديم');

    $student = Student::create([
        'user_id' => $teacher->id,
        'full_name' => 'طالب جديد',
        'phone' => '01111111111',
    ]);

    $teacher->update(['name' => 'أستاذ محدث']);

    $this->actingAs($admin)
        ->get(route('admin.platform.students'))
        ->assertOk()
        ->assertViewHas('totalStudents', 1)
        ->assertSee('أستاذ محدث')
        ->assertDontSee('أستاذ قديم');

    $student->delete();

    $this->actingAs($admin)
        ->get(route('admin.platform.students'))
        ->assertOk()
        ->assertViewHas('totalStudents', 0);
});
