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

it('defaults assignments access mode to disabled (fail-closed)', function () {
    expect(AssignmentsAccessService::mode())->toBe('disabled');
});

it('grades decimals, preserves blank lines, preserves multi-letter unit case, and handles Arabic digits', function () {
    // 1. Numeric with Arabic digits, decimals (3.14!), ranges (1-2!), & numbering prefix with whitespace
    $numeric = StructuredAnswerGrader::grade("1\n3.14\n1-2", "1) ١\n2. 3.14\n1-2", 15.0);
    expect($numeric['total'])->toBe(3);
    expect($numeric['correct'])->toBe(3);
    expect($numeric['score'])->toBe(15.0);
    expect(StructuredAnswerGrader::normalize('1-2'))->toBe('1-2');
    expect(StructuredAnswerGrader::normalize('1 - 2'))->toBe('1-2');
    expect(StructuredAnswerGrader::normalize('1) 2'))->toBe('2');
    expect(StructuredAnswerGrader::normalize('2. 3.14'))->toBe('3.14');

    // 2. Leading blank lines MUST be preserved so Q1 skipped keeps Q2 in slot #2!
    $withLeadingBlank = StructuredAnswerGrader::grade("10\n20\n30", "\n20\n30", 15.0);
    expect($withLeadingBlank['total'])->toBe(3);
    expect($withLeadingBlank['correct'])->toBe(2);
    expect($withLeadingBlank['details'][0]['is_correct'])->toBeFalse();
    expect($withLeadingBlank['details'][1]['is_correct'])->toBeTrue();
    expect($withLeadingBlank['details'][2]['is_correct'])->toBeTrue();
    expect($withLeadingBlank['score'])->toBe(10.0);

    // 3. Internal blank lines MUST NOT shift Q3 into Q2's slot!
    $withBlank = StructuredAnswerGrader::grade("10\n20\n30", "10\n\n30", 15.0);
    expect($withBlank['total'])->toBe(3);
    expect($withBlank['correct'])->toBe(2);
    expect($withBlank['details'][0]['is_correct'])->toBeTrue();
    expect($withBlank['details'][1]['is_correct'])->toBeFalse();
    expect($withBlank['details'][2]['is_correct'])->toBeTrue();
    expect($withBlank['score'])->toBe(10.0);

    // 3. Single-letter MCQ choices are case-insensitive
    $letters = StructuredAnswerGrader::grade("a\nb\nc", "A\nB\nd", 9.0);
    expect($letters['total'])->toBe(3);
    expect($letters['correct'])->toBe(2);
    expect($letters['score'])->toBe(6.0);

    // 4. Multi-letter scientific units preserve case (54ms != 54Ms)
    $units = StructuredAnswerGrader::grade("34N\n53s\n54ms", "34 N\n53 s\n54Ms", 12.0);
    expect($units['total'])->toBe(3);
    expect($units['correct'])->toBe(2);
    expect($units['details'][2]['is_correct'])->toBeFalse();
    expect($units['score'])->toBe(8.0);
});

it('streams anonymized ML training dataset CSV and forbids non-admin export', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $teacher = User::factory()->create(['role' => 'teacher']);
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'فيزياء']);
    $student = \App\Models\Student::create([
        'user_id' => $teacher->id,
        'full_name' => 'اسم سري لا يجب تصديره',
        'phone' => '01098765432',
    ]);

    $assignment = Assignment::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'واجب تدريب',
        'description' => 'وصف السؤال الكامل للتدريب',
        'instructions' => 'تعليمات الحل',
        'grading_mode' => 'structured',
        'structured_answer_key' => "3.14\n54ms",
        'model_answer' => 'حل نموذجي',
        'start_time' => now()->subHour(),
        'due_time' => now()->addDay(),
        'total_points' => 10,
        'is_active' => true,
    ]);

    \App\Models\AssignmentSubmission::create([
        'assignment_id' => $assignment->id,
        'student_id' => $student->id,
        'student_answers' => "3.14\n54ms",
        'file_path' => 'assignments/1/submissions/1/solution.jpg',
        'score' => 10,
        'status' => 'graded',
        'submitted_at' => now(),
        'graded_at' => now(),
    ]);

    $this->actingAs($teacher)
        ->get(route('admin.platform.assignments.export'))
        ->assertForbidden();

    $response = $this->actingAs($admin)
        ->get(route('admin.platform.assignments.export'))
        ->assertOk();

    $csv = $response->streamedContent();
    expect($csv)->toContain('assignment_id,assignment_title,subject_name,description,instructions');
    expect($csv)->toContain('وصف السؤال الكامل للتدريب');
    expect($csv)->toContain('حل نموذجي');
    expect($csv)->toContain('3.14');
    expect($csv)->toContain('submission_file_url');
    // PII MUST NOT be exported!
    expect($csv)->not->toContain('اسم سري لا يجب تصديره');
    expect($csv)->not->toContain('01098765432');

    // Admin assignment details viewer shows question, model answer, structured key, and submissions
    $this->actingAs($admin)
        ->get(route('admin.platform.assignments.show', $assignment))
        ->assertOk()
        ->assertSee('وصف السؤال الكامل للتدريب')
        ->assertSee('حل نموذجي')
        ->assertSee('3.14')
        ->assertSee('54ms');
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
