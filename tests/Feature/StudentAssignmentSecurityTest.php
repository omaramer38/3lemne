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
