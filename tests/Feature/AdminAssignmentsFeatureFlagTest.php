<?php

use App\Models\Assignment;
use App\Models\Subject;
use App\Models\User;
use App\Services\AssignmentsAccessService;
use App\Services\StructuredAnswerGrader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

beforeEach(function () {
    Cache::flush();
    app()->setLocale('ar');
});

it('forbids non-admin users from accessing admin assignments hub and access settings', function () {
    $teacher = User::factory()->create(['role' => 'teacher']);

    $this->actingAs($teacher)
        ->get(route('admin.platform.assignments'))
        ->assertForbidden();

    $this->actingAs($teacher)
        ->post(route('admin.platform.assignments.access'), ['mode' => 'disabled'])
        ->assertForbidden();
});

it('controls teacher access using global feature flag and pilot teacher allowlist', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $plan = \App\Models\Plan::create([
        'name' => 'Pro',
        'price' => 100,
        'duration_days' => 30,
        'max_students' => 1000,
        'max_subjects' => 10,
        'max_storage_mb' => 1000,
        'is_active' => true,
    ]);

    $pilotTeacher = User::factory()->create(['role' => 'teacher', 'name' => 'مدرس تجريبي', 'plan_id' => $plan->id, 'status' => 'active']);
    $otherTeacher = User::factory()->create(['role' => 'teacher', 'name' => 'مدرس عادي', 'plan_id' => $plan->id, 'status' => 'active']);

    foreach ([$pilotTeacher, $otherTeacher] as $t) {
        \App\Models\Subscription::create([
            'user_id' => $t->id,
            'plan_id' => $plan->id,
            'amount' => 100,
            'method' => 'cash',
            'status' => 'paid',
            'started_at' => now()->subDay(),
            'ended_at' => now()->addDays(29),
        ]);
    }

    $pilotSubject = Subject::create(['user_id' => $pilotTeacher->id, 'name' => 'فيزياء']);
    $otherSubject = Subject::create(['user_id' => $otherTeacher->id, 'name' => 'كيمياء']);

    // 1. Admin switches to DISABLED mode
    $this->actingAs($admin)
        ->post(route('admin.platform.assignments.access'), [
            'mode' => AssignmentsAccessService::MODE_DISABLED,
        ])
        ->assertRedirect();

    expect(AssignmentsAccessService::mode())->toBe('disabled');
    expect(AssignmentsAccessService::canTeacherUse($pilotTeacher->id))->toBeFalse();

    $this->actingAs($pilotTeacher)
        ->get(route('assignments.index', $pilotSubject))
        ->assertForbidden();

    // 2. Admin switches to PILOT mode with ONLY pilotTeacher selected
    $this->actingAs($admin)
        ->post(route('admin.platform.assignments.access'), [
            'mode' => AssignmentsAccessService::MODE_PILOT,
            'pilot_teacher_ids' => [$pilotTeacher->id],
        ])
        ->assertRedirect();

    expect(AssignmentsAccessService::mode())->toBe('pilot');
    expect(AssignmentsAccessService::canTeacherUse($pilotTeacher->id))->toBeTrue();
    expect(AssignmentsAccessService::canTeacherUse($otherTeacher->id))->toBeFalse();

    $this->actingAs($pilotTeacher)
        ->get(route('assignments.index', $pilotSubject))
        ->assertOk();

    $this->actingAs($otherTeacher)
        ->get(route('assignments.index', $otherSubject))
        ->assertForbidden();

    // 3. Admin switches to ENABLED mode
    $this->actingAs($admin)
        ->post(route('admin.platform.assignments.access'), [
            'mode' => AssignmentsAccessService::MODE_ENABLED,
        ])
        ->assertRedirect();

    expect(AssignmentsAccessService::canTeacherUse($otherTeacher->id))->toBeTrue();
});

it('validates filters, avoids N+1 and unbounded teacher queries on admin assignments hub', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $teacherA = User::factory()->create(['role' => 'teacher', 'name' => 'أحمد علي']);
    $teacherB = User::factory()->create(['role' => 'teacher', 'name' => 'سارة حسن']);

    $subjectA = Subject::create(['user_id' => $teacherA->id, 'name' => 'رياضيات']);
    $subjectB = Subject::create(['user_id' => $teacherB->id, 'name' => 'فيزياء']);

    Assignment::create([
        'user_id' => $teacherA->id,
        'subject_id' => $subjectA->id,
        'title' => 'واجب التفاضل',
        'grading_mode' => 'structured',
        'start_time' => now()->subHour(),
        'due_time' => now()->addDay(),
        'total_points' => 10,
        'is_active' => true,
    ]);

    Assignment::create([
        'user_id' => $teacherB->id,
        'subject_id' => $subjectB->id,
        'title' => 'واجب الحركة',
        'grading_mode' => 'manual',
        'start_time' => now()->subDays(3),
        'due_time' => now()->subDay(),
        'total_points' => 20,
        'is_active' => true,
    ]);

    $this->actingAs($admin)
        ->from(route('admin.platform.assignments'))
        ->get(route('admin.platform.assignments', ['status' => 'invalid']))
        ->assertSessionHasErrors('status');

    // Filter by grading_mode = structured
    $this->actingAs($admin)
        ->get(route('admin.platform.assignments', ['grading_mode' => 'structured']))
        ->assertOk()
        ->assertSee('واجب التفاضل')
        ->assertDontSee('واجب الحركة');

    // Search by teacher name
    $this->actingAs($admin)
        ->get(route('admin.platform.assignments', ['search' => 'سارة حسن']))
        ->assertOk()
        ->assertSee('واجب الحركة')
        ->assertDontSee('واجب التفاضل');

    // Check query count is tightly bounded
    Cache::forget('admin:assignments_overview_stats:v1');
    DB::flushQueryLog();
    DB::enableQueryLog();

    $this->actingAs($admin)->get(route('admin.platform.assignments'))->assertOk();
    $queryCount = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($queryCount)->toBeLessThanOrEqual(10);
});

it('grades numeric, Arabic-digit, letter, and value+unit structured answers with zero AI cost', function () {
    // 1. Numeric with Arabic digits & numbering prefix
    $numeric = StructuredAnswerGrader::grade("1\n2\n3", "1) ١\n2. 2\n3- ٣", 15.0);
    expect($numeric['total'])->toBe(3);
    expect($numeric['correct'])->toBe(3);
    expect($numeric['score'])->toBe(15.0);

    // 2. Letters case-insensitive
    $letters = StructuredAnswerGrader::grade("a\nb\nc", "A\nB\nd", 9.0);
    expect($letters['total'])->toBe(3);
    expect($letters['correct'])->toBe(2);
    expect($letters['score'])->toBe(6.0);

    // 3. Value + unit with flexible spacing & uppercase
    $units = StructuredAnswerGrader::grade("34n\n53s\n54ms", "34 N\n53 S\n54 MS", 12.0);
    expect($units['total'])->toBe(3);
    expect($units['correct'])->toBe(3);
    expect($units['score'])->toBe(12.0);
});

it('rolls back and re-applies structured grading migration cleanly', function () {
    $migration = require database_path('migrations/2026_12_30_163000_add_structured_grading_to_assignments.php');

    $migration->down();
    expect(Schema::hasColumn('assignments', 'grading_mode'))->toBeFalse();
    expect(Schema::hasColumn('assignment_submissions', 'student_answers'))->toBeFalse();

    $migration->up();
    expect(Schema::hasColumn('assignments', 'grading_mode'))->toBeTrue();
    expect(Schema::hasColumn('assignments', 'structured_answer_key'))->toBeTrue();
    expect(Schema::hasColumn('assignments', 'answer_format_hint'))->toBeTrue();
    expect(Schema::hasColumn('assignment_submissions', 'student_answers'))->toBeTrue();
    expect(Schema::hasColumn('assignment_submissions', 'structured_result'))->toBeTrue();
});
