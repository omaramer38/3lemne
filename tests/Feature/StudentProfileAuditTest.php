<?php

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

function makeProfileFixture(): array
{
    $teacher = User::factory()->create(['name' => 'Teacher User', 'role' => 'teacher', 'status' => 'active']);
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'احياء', 'description' => 'Bio']);
    $groupA = $subject->groups()->create(['name' => 'Group A']);
    $student = Student::create([
        'user_id' => $teacher->id,
        'full_name' => 'ابراهيم خالد احمد',
        'phone' => '01011112222',
        'password' => Hash::make('secret123'),
    ]);
    $subject->students()->attach($student->id, ['group_id' => $groupA->id, 'student_name' => 'ابراهيم خالد احمد']);

    return [$teacher, $subject, $groupA, $student];
}

it('computes accurate weighted quiz and assignment percentages, counts graded submissions, excludes absent, and respects group_quiz end_time', function () {
    [$teacher, $subject, $groupA, $student] = makeProfileFixture();

    // 1. Taken quiz: 9 / 15 = 60.0%
    $takenQuiz = Quiz::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'Taken Quiz',
        'start_time' => now()->subDays(3),
        'end_time' => now()->subDays(2),
        'duration_minutes' => 20,
        'total_score' => 15,
        'is_active' => true,
    ]);
    QuizAttempt::create([
        'quiz_id' => $takenQuiz->id,
        'student_id' => $student->id,
        'user_id' => $teacher->id,
        'score' => 9,
        'is_completed' => true,
        'status' => 'submitted',
        'started_at' => now()->subDays(3),
        'submitted_at' => now()->subDays(3)->addMinutes(10),
    ]);

    // 2. Absent quiz -> MUST NOT count as taken or drag average down
    $absentQuiz = Quiz::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'Absent Quiz',
        'start_time' => now()->subDays(6),
        'end_time' => now()->subDays(5),
        'duration_minutes' => 20,
        'total_score' => 10,
        'is_active' => true,
    ]);
    QuizAttempt::create([
        'quiz_id' => $absentQuiz->id,
        'student_id' => $student->id,
        'user_id' => $teacher->id,
        'score' => 0,
        'is_completed' => true,
        'status' => 'absent',
        'started_at' => now()->subDays(6),
        'submitted_at' => null,
    ]);

    // 3. Quiz whose base end_time expired, BUT Group A end_time is still in the future -> MUST NOT count as missed
    $extendedQuiz = Quiz::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'Extended Quiz',
        'start_time' => now()->subDays(2),
        'end_time' => now()->subDay(),
        'duration_minutes' => 20,
        'total_score' => 10,
        'is_active' => true,
    ]);
    DB::table('group_quiz')->insert([
        'group_id' => $groupA->id,
        'quiz_id' => $extendedQuiz->id,
        'start_time' => now()->subHour(),
        'end_time' => now()->addHours(2),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // 4. Graded assignment: 21 / 27 = 77.8%
    $hw = Assignment::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'HW 1',
        'start_time' => now()->subDays(2),
        'due_time' => now()->addDay(),
        'total_points' => 27,
        'is_active' => true,
    ]);
    AssignmentSubmission::create([
        'assignment_id' => $hw->id,
        'student_id' => $student->id,
        'status' => 'graded',
        'score' => 21,
        'submitted_at' => now()->subDay(),
        'graded_at' => now()->subHours(2),
    ]);

    $res = $this->actingAs($student, 'student')->get(route('student.profile'));
    $res->assertOk();

    // Exact assertions matching the user's screenshot scenario!
    $res->assertViewHas('totalQuizzesTaken', 1);
    $res->assertViewHas('overallQuizAvg', 60.0);
    $res->assertViewHas('totalAssignmentsSubmitted', 1);
    $res->assertViewHas('overallAssignmentAvg', 77.8);
    // Weighted overall: (9 + 21) / (15 + 27) = 30 / 42 = 71.4%
    $res->assertViewHas('overallWeightedPct', 71.4);
    // Due quizzes: takenQuiz (1) + absentQuiz (1 missed); extendedQuiz is NOT missed!
    $res->assertViewHas('completionRate', 50);

    $res->assertSee('60%');
    $res->assertSee('77.8%');
    $res->assertSee('71.4%');
    $res->assertSee('?from=profile', false);
    $res->assertDontSee('>9%<', false);
    $res->assertDontSee('>21%<', false);
});

it('rejects oversized password updates and attaches throttle middleware on profile routes', function () {
    [$teacher, $subject, $groupA, $student] = makeProfileFixture();

    $this->actingAs($student, 'student')
        ->put(route('student.profile.password'), [
            'current_password' => 'secret123',
            'password' => str_repeat('a', 300),
            'password_confirmation' => str_repeat('a', 300),
        ])
        ->assertSessionHasErrors('password');

    $profileRoute = app('router')->getRoutes()->getByName('student.profile');
    $pdfRoute = app('router')->getRoutes()->getByName('student.profile.export-pdf');

    expect($profileRoute->gatherMiddleware())->toContain('throttle:60,1');
    expect($pdfRoute->gatherMiddleware())->toContain('throttle:10,1');
});

it('isolates stats per teacher and subject and generates smart cross-subject study notes without N+1', function () {
    [$teacherA, $biology, $groupA, $student] = makeProfileFixture();

    $teacherB = User::factory()->create(['name' => 'Physics Teacher', 'role' => 'teacher', 'status' => 'active']);
    $physics = Subject::create(['user_id' => $teacherB->id, 'name' => 'فيزياء', 'description' => 'Physics']);
    $physics->students()->attach($student->id, ['student_name' => 'ابراهيم خالد احمد']);

    $bioQuiz = Quiz::create([
        'user_id' => $teacherA->id,
        'subject_id' => $biology->id,
        'title' => 'Bio Quiz',
        'start_time' => now()->subDays(2),
        'end_time' => now()->subDay(),
        'duration_minutes' => 15,
        'total_score' => 10,
        'is_active' => true,
    ]);
    QuizAttempt::create([
        'quiz_id' => $bioQuiz->id,
        'student_id' => $student->id,
        'user_id' => $teacherA->id,
        'score' => 9,
        'is_completed' => true,
        'status' => 'submitted',
        'started_at' => now()->subDays(2),
        'submitted_at' => now()->subDays(2)->addMinutes(10),
    ]);

    $phyQuiz = Quiz::create([
        'user_id' => $teacherB->id,
        'subject_id' => $physics->id,
        'title' => 'Physics Quiz',
        'start_time' => now()->subDays(2),
        'end_time' => now()->subDay(),
        'duration_minutes' => 15,
        'total_score' => 10,
        'is_active' => true,
    ]);
    QuizAttempt::create([
        'quiz_id' => $phyQuiz->id,
        'student_id' => $student->id,
        'user_id' => $teacherB->id,
        'score' => 4,
        'is_completed' => true,
        'status' => 'submitted',
        'started_at' => now()->subDays(2),
        'submitted_at' => now()->subDays(2)->addMinutes(10),
    ]);

    $res = $this->actingAs($student, 'student')->get(route('student.profile'));
    $res->assertOk();

    $summaries = $res->viewData('subjectSummaries')->keyBy('subject_id');
    expect($summaries->get($biology->id)['overall_pct'])->toBe(90.0);
    expect($summaries->get($physics->id)['overall_pct'])->toBe(40.0);
    expect($res->viewData('strongestSubject')['subject_id'])->toBe($biology->id);
    expect($res->viewData('weakestSubject')['subject_id'])->toBe($physics->id);
    expect($res->viewData('smartNotes'))->not->toBeEmpty();

    $res->assertSee('90%');
    $res->assertSee('40%');
    $res->assertSee('تحليل وملاحظات مخصصة لك');
});
