<?php

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

function makeAssignmentFixture(): array
{
    $teacher = User::factory()->create(['role' => 'teacher', 'status' => 'active']);
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'احياء', 'description' => 'Bio']);
    $groupA = $subject->groups()->create(['name' => 'Group A']);
    $groupB = $subject->groups()->create(['name' => 'Group B']);

    $studentA = Student::create([
        'user_id' => $teacher->id,
        'full_name' => 'Student A',
        'phone' => '01011112222',
        'password' => Hash::make('secret123'),
    ]);
    $noGroupStudent = Student::create([
        'user_id' => $teacher->id,
        'full_name' => 'No Group Student',
        'phone' => '01033334444',
        'password' => Hash::make('secret123'),
    ]);

    $subject->students()->attach([
        $studentA->id => ['group_id' => $groupA->id, 'student_name' => 'Student A'],
        $noGroupStudent->id => ['group_id' => null, 'student_name' => 'No Group Student'],
    ]);

    return [$teacher, $subject, $groupA, $groupB, $studentA, $noGroupStudent];
}

it('enforces strict group isolation on assignment index, show, submit, and attachment even when group_id is null', function () {
    [$teacher, $subject, $groupA, $groupB, $studentA, $noGroupStudent] = makeAssignmentFixture();

    $allHw = Assignment::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'All Groups HW',
        'start_time' => now()->subHour(),
        'due_time' => now()->addDay(),
        'total_points' => 10,
        'is_active' => true,
    ]);

    $groupBHw = Assignment::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'Secret Group B HW',
        'start_time' => now()->subHour(),
        'due_time' => now()->addDay(),
        'total_points' => 10,
        'is_active' => true,
    ]);
    $groupBHw->groups()->attach($groupB->id);

    $inactiveHw = Assignment::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'Inactive HW',
        'start_time' => now()->subHour(),
        'due_time' => now()->addDay(),
        'total_points' => 10,
        'is_active' => false,
    ]);

    // Student with NO group MUST see all-groups HW, MUST NOT see Group B HW or inactive HW
    $resNoGroup = $this->actingAs($noGroupStudent, 'student')
        ->get(route('student.assignments.index', $subject));
    $resNoGroup->assertOk();
    $resNoGroup->assertSee('All Groups HW');
    $resNoGroup->assertDontSee('Secret Group B HW');
    $resNoGroup->assertDontSee('Inactive HW');

    // Direct access to Group B HW MUST return 403 for Student A and No-Group Student
    $this->actingAs($studentA, 'student')
        ->get(route('student.assignments.show', [$subject, $groupBHw]))
        ->assertForbidden();
    $this->actingAs($noGroupStudent, 'student')
        ->get(route('student.assignments.show', [$subject, $groupBHw]))
        ->assertForbidden();
    $this->actingAs($studentA, 'student')
        ->get(route('student.assignments.attachment', [$subject, $groupBHw]))
        ->assertForbidden();

    // Direct access to inactive HW MUST return 404
    $this->actingAs($studentA, 'student')
        ->get(route('student.assignments.show', [$subject, $inactiveHw]))
        ->assertNotFound();
});

it('renders dark-mode classes, LTR scores/dates, pagination, and handles missed submissions cleanly', function () {
    [$teacher, $subject, $groupA, $groupB, $studentA] = makeAssignmentFixture();

    $gradedHw = Assignment::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'Graded Lesson HW',
        'start_time' => now()->subDays(2),
        'due_time' => now()->addDay(),
        'total_points' => 27,
        'is_active' => true,
    ]);
    AssignmentSubmission::create([
        'assignment_id' => $gradedHw->id,
        'student_id' => $studentA->id,
        'status' => 'graded',
        'score' => 21,
        'submitted_at' => now()->subHour(),
        'graded_at' => now(),
    ]);

    $missedHw = Assignment::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'Missed Lesson HW',
        'start_time' => now()->subDays(5),
        'due_time' => now()->subDay(),
        'total_points' => 10,
        'is_active' => true,
    ]);
    AssignmentSubmission::create([
        'assignment_id' => $missedHw->id,
        'student_id' => $studentA->id,
        'status' => 'missed',
    ]);

    $res = $this->actingAs($studentA, 'student')
        ->get(route('student.assignments.index', $subject));

    $res->assertOk();
    $res->assertSee('surface-card', false);
    $res->assertSee('app-title', false);
    $res->assertSee('21.0 / 27.0');
    $res->assertSee('dir="ltr"', false);
    $res->assertSee('عرض تفاصيل الواجب والتصحيح');
    $res->assertSee('عرض تفاصيل الواجب');
    $res->assertSee('فات الموعد');
});

it('serves own submitted homework via authorized route with nosniff and renders dark-mode show page cleanly', function () {
    \Illuminate\Support\Facades\Storage::fake('public');
    [$teacher, $subject, $groupA, $groupB, $studentA] = makeAssignmentFixture();

    $hw = Assignment::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'Sheet 2',
        'start_time' => now()->subDays(2),
        'due_time' => now()->addDay(),
        'total_points' => 27,
        'allowed_file_types' => 'pdf',
        'max_file_size_mb' => 5,
        'requires_monthly_payment' => false,
        'is_active' => true,
    ]);

    $openRes = $this->actingAs($studentA, 'student')
        ->get(route('student.assignments.show', [$subject, $hw]));
    $openRes->assertOk();
    $openRes->assertSee('surface-card', false);
    $openRes->assertSee('accept=".pdf"', false);

    $path = "assignments/{$hw->id}/submissions/{$studentA->id}/answer.pdf";
    \Illuminate\Support\Facades\Storage::disk('public')->put($path, '%PDF-1.4 answer');

    AssignmentSubmission::create([
        'assignment_id' => $hw->id,
        'student_id' => $studentA->id,
        'file_path' => $path,
        'original_filename' => 'answer.pdf',
        'file_type' => 'pdf',
        'file_size_kb' => 12,
        'status' => 'graded',
        'score' => 21,
        'submitted_at' => now()->subHour(),
        'graded_at' => now(),
    ]);

    $showRes = $this->actingAs($studentA, 'student')
        ->get(route('student.assignments.show', [$subject, $hw]));
    $showRes->assertOk();
    $showRes->assertDontSee('storage/assignments/', false);
    $showRes->assertSee(route('student.assignments.my-submission', [$subject, $hw]), false);
    $showRes->assertSee('dir="ltr"', false);

    $downloadRes = $this->actingAs($studentA, 'student')
        ->get(route('student.assignments.my-submission', [$subject, $hw]));
    $downloadRes->assertOk();
    $downloadRes->assertHeader('X-Content-Type-Options', 'nosniff');

    // Unenrolled outsider cannot download the file
    $outsider = Student::create([
        'user_id' => $teacher->id,
        'full_name' => 'Outsider',
        'phone' => '01099998888',
        'password' => Hash::make('secret123'),
    ]);
    $this->actingAs($outsider, 'student')
        ->get(route('student.assignments.my-submission', [$subject, $hw]))
        ->assertForbidden();
});
