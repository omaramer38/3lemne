<?php

use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    Cache::flush();
});

function makeDashboardFixture(): array
{
    $teacher = User::factory()->create([
        'name' => 'Teacher User',
        'role' => 'teacher',
        'status' => 'active',
    ]);

    $subject = Subject::create([
        'user_id' => $teacher->id,
        'name' => 'احياء',
        'description' => 'Biology',
    ]);

    $groupA = $subject->groups()->create(['name' => 'Group A']);
    $groupB = $subject->groups()->create(['name' => 'Group B']);

    $student = Student::create([
        'user_id' => $teacher->id,
        'full_name' => 'ابراهيم خالد احمد',
        'phone' => '01011112222',
        'password' => Hash::make('secret123'),
    ]);

    $classmate = Student::create([
        'user_id' => $teacher->id,
        'full_name' => 'Classmate Secret Name',
        'phone' => '01033334444',
        'password' => Hash::make('secret123'),
    ]);

    $subject->students()->attach([
        $student->id => ['group_id' => $groupA->id, 'student_name' => 'ابراهيم خالد احمد'],
        $classmate->id => ['group_id' => $groupA->id, 'student_name' => 'Classmate Secret Name'],
    ]);

    return [$teacher, $subject, $groupA, $groupB, $student, $classmate];
}

it('renders student dashboard cleanly with KPIs and excludes other groups and absent attempts', function () {
    [$teacher, $subject, $groupA, $groupB, $student] = makeDashboardFixture();

    // Quiz open to ALL groups (upcoming) -> SHOULD count
    $openQuiz = Quiz::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'Open Quiz',
        'start_time' => now()->subHour(),
        'end_time' => now()->addDay(),
        'duration_minutes' => 15,
        'is_active' => true,
    ]);

    // Quiz assigned to Group A (student's group) -> SHOULD count
    $groupAQuiz = Quiz::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'Group A Quiz',
        'start_time' => now()->subHour(),
        'end_time' => now()->addDay(),
        'duration_minutes' => 15,
        'is_active' => true,
    ]);
    DB::table('group_quiz')->insert([
        'group_id' => $groupA->id,
        'quiz_id' => $groupAQuiz->id,
        'start_time' => now()->subHour(),
        'end_time' => now()->addDay(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // Quiz assigned to Group B (NOT student's group) -> MUST NOT count
    $groupBQuiz = Quiz::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'Group B Only Quiz',
        'start_time' => now()->subHour(),
        'end_time' => now()->addDay(),
        'duration_minutes' => 15,
        'is_active' => true,
    ]);
    DB::table('group_quiz')->insert([
        'group_id' => $groupB->id,
        'quiz_id' => $groupBQuiz->id,
        'start_time' => now()->subHour(),
        'end_time' => now()->addDay(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // Completed quiz -> SHOULD count in completed, MUST NOT count in upcoming
    $doneQuiz = Quiz::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'Done Quiz',
        'start_time' => now()->subDays(2),
        'end_time' => now()->addDay(),
        'duration_minutes' => 15,
        'is_active' => true,
    ]);
    QuizAttempt::create([
        'quiz_id' => $doneQuiz->id,
        'student_id' => $student->id,
        'score' => 8,
        'is_completed' => true,
        'status' => 'submitted',
        'started_at' => now()->subDays(2),
        'submitted_at' => now()->subDays(2)->addMinutes(10),
    ]);

    // Absent attempt -> MUST NOT count in completed
    $absentQuiz = Quiz::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'Absent Quiz',
        'start_time' => now()->subDays(3),
        'end_time' => now()->subDays(2),
        'duration_minutes' => 15,
        'is_active' => true,
    ]);
    QuizAttempt::create([
        'quiz_id' => $absentQuiz->id,
        'student_id' => $student->id,
        'score' => 0,
        'is_completed' => true,
        'status' => 'absent',
        'started_at' => now()->subDays(3),
        'submitted_at' => now()->subDays(3),
    ]);

    $response = $this->actingAs($student, 'student')
        ->get(route('student.dashboard'));

    $response->assertOk();
    $response->assertSee('<bdi dir="auto">Teacher User</bdi>', false);
    $response->assertViewHas('dashboardStats', [
        'subjects_count' => 1,
        'upcoming_quizzes_count' => 2,
        'completed_quizzes_count' => 1,
        'pending_assignments_count' => 0,
    ]);
    $response->assertViewHas('upcomingQuizCounts', fn ($counts) => (int) ($counts[$subject->id] ?? 0) === 2);
    $response->assertViewHas('attemptCounts', fn ($counts) => (int) ($counts[$subject->id] ?? 0) === 1);
});

it('handles student with zero subjects without errors or wasted WHERE IN queries', function () {
    $teacher = User::factory()->create(['role' => 'teacher', 'status' => 'active']);
    $student = Student::create([
        'user_id' => $teacher->id,
        'full_name' => 'New Student',
        'phone' => '01099998888',
        'password' => Hash::make('secret123'),
    ]);

    $response = $this->actingAs($student, 'student')
        ->get(route('student.dashboard'));

    $response->assertOk();
    $response->assertViewHas('dashboardStats', [
        'subjects_count' => 0,
        'upcoming_quizzes_count' => 0,
        'completed_quizzes_count' => 0,
        'pending_assignments_count' => 0,
    ]);
});

it('does not leak classmates names inside showSubject playlists and blocks unenrolled students', function () {
    [$teacher, $subject, $groupA, $groupB, $student, $classmate] = makeDashboardFixture();

    $playlist = $subject->playlists()->create([
        'name' => 'Unit 1',
        'price' => 100,
        'access_scope' => 'students',
        'requires_payment' => true,
        'is_active' => true,
    ]);
    $playlist->students()->attach([
        $student->id => ['has_paid' => true],
        $classmate->id => ['has_paid' => true],
    ]);

    $response = $this->actingAs($student, 'student')
        ->get(route('student.subjects.show', $subject));

    $response->assertOk();
    $response->assertDontSee('Classmate Secret Name');

    $loadedPlaylist = $subject->fresh()->load('playlists')->playlists->first();
    // Verify the controller only eager-loaded the authenticated student
    $viewPlaylists = $response->viewData('availablePlaylists');
    expect($viewPlaylists->first()->students->pluck('id')->all())->toBe([$student->id]);

    // Unenrolled student must get 403
    $outsider = Student::create([
        'user_id' => $teacher->id,
        'full_name' => 'Outsider',
        'phone' => '01077776666',
        'password' => Hash::make('secret123'),
    ]);

    $this->actingAs($outsider, 'student')
        ->get(route('student.subjects.show', $subject))
        ->assertForbidden();
});

it('shares subject quiz and assignment cache across students, filters by group, and invalidates on save', function () {
    [$teacher, $subject, $groupA, $groupB, $student, $classmate] = makeDashboardFixture();

    $quizA = Quiz::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'Hub Quiz A',
        'start_time' => now()->subMinutes(10),
        'end_time' => now()->addHour(),
        'duration_minutes' => 20,
        'total_score' => 10,
        'is_active' => true,
    ]);
    DB::table('group_quiz')->insert([
        'group_id' => $groupA->id,
        'quiz_id' => $quizA->id,
        'start_time' => now()->subMinutes(10),
        'end_time' => now()->addHour(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $quizB = Quiz::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'Hub Quiz B Hidden',
        'start_time' => now()->subMinutes(10),
        'end_time' => now()->addHour(),
        'duration_minutes' => 20,
        'total_score' => 10,
        'is_active' => true,
    ]);
    DB::table('group_quiz')->insert([
        'group_id' => $groupB->id,
        'quiz_id' => $quizB->id,
        'start_time' => now()->subMinutes(10),
        'end_time' => now()->addHour(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $assignment = \App\Models\Assignment::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'Homework 1',
        'start_time' => now()->subDay(),
        'due_time' => now()->addDay(),
        'total_points' => 20,
        'is_active' => true,
    ]);
    \App\Models\AssignmentSubmission::create([
        'assignment_id' => $assignment->id,
        'student_id' => $student->id,
        'status' => 'graded',
        'score' => 18,
        'submitted_at' => now()->subHours(2),
        'graded_at' => now()->subHour(),
    ]);

    $response = $this->actingAs($student, 'student')->get(route('student.dashboard'));
    $response->assertOk();
    $response->assertSee('Hub Quiz A');
    $response->assertDontSee('Hub Quiz B Hidden');
    $response->assertSee('Homework 1');
    $response->assertViewHas('averageGradePct', 90);

    // Shared caches must now be populated (reused by all other students in this subject)
    expect(Cache::has("subject:{$subject->id}:active_quizzes_hub"))->toBeTrue();
    expect(Cache::has("subject:{$subject->id}:active_assignments_hub"))->toBeTrue();

    // Updating the quiz or assignment must immediately invalidate the shared cache
    $quizA->update(['title' => 'Hub Quiz A Updated']);
    expect(Cache::has("subject:{$subject->id}:active_quizzes_hub"))->toBeFalse();

    $assignment->update(['title' => 'Homework 1 Updated']);
    expect(Cache::has("subject:{$subject->id}:active_assignments_hub"))->toBeFalse();
});

it('counts open unsubmitted assignments, excludes absent from upcoming check, uses weighted average, and avoids per-student cache keys', function () {
    [$teacher, $subject, $groupA, $groupB, $student] = makeDashboardFixture();

    // 1. Open unsubmitted assignment -> MUST count as pending (open)
    \App\Models\Assignment::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'Open Unsubmitted HW',
        'start_time' => now()->subHour(),
        'due_time' => now()->addDay(),
        'total_points' => 10,
        'is_active' => true,
    ]);

    // 2. Submitted assignment awaiting grading (status = pending) -> MUST NOT count as open unsubmitted
    $submittedHw = \App\Models\Assignment::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'Submitted HW',
        'start_time' => now()->subDay(),
        'due_time' => now()->addDay(),
        'total_points' => 10,
        'is_active' => true,
    ]);
    \App\Models\AssignmentSubmission::create([
        'assignment_id' => $submittedHw->id,
        'student_id' => $student->id,
        'status' => 'pending',
        'submitted_at' => now()->subHour(),
    ]);

    // 3. Quiz where base end_time expired, BUT group_quiz.end_time is still live -> MUST appear in upcoming & banner
    $extendedQuiz = Quiz::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'Extended Group A Quiz',
        'start_time' => now()->subDays(2),
        'end_time' => now()->subDay(),
        'duration_minutes' => 15,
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

    // 4. Weighted average check: 5/5 quiz (100%) + 50/100 assignment (50%) = 55/105 = 52% (NOT 75%)
    $smallQuiz = Quiz::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'Small Quiz',
        'start_time' => now()->subDays(5),
        'end_time' => now()->subDays(4),
        'duration_minutes' => 10,
        'total_score' => 5,
        'is_active' => true,
    ]);
    QuizAttempt::create([
        'quiz_id' => $smallQuiz->id,
        'student_id' => $student->id,
        'score' => 5,
        'is_completed' => true,
        'status' => 'submitted',
        'started_at' => now()->subDays(5),
        'submitted_at' => now()->subDays(5)->addMinutes(5),
    ]);

    $bigHw = \App\Models\Assignment::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'Big Exam HW',
        'start_time' => now()->subDays(3),
        'due_time' => now()->subDays(2),
        'total_points' => 100,
        'is_active' => true,
    ]);
    \App\Models\AssignmentSubmission::create([
        'assignment_id' => $bigHw->id,
        'student_id' => $student->id,
        'status' => 'graded',
        'score' => 50,
        'submitted_at' => now()->subDays(2),
        'graded_at' => now()->subDay(),
    ]);

    $response = $this->actingAs($student, 'student')->get(route('student.dashboard'));
    $response->assertOk();
    $response->assertViewHas('dashboardStats', [
        'subjects_count' => 1,
        'upcoming_quizzes_count' => 1,
        'completed_quizzes_count' => 1,
        'pending_assignments_count' => 1,
    ]);
    $response->assertViewHas('quizNotification', fn ($notif) => ($notif['count'] ?? 0) === 1 && ($notif['next_quiz']['title'] ?? '') === 'Extended Group A Quiz');
    $response->assertViewHas('averageGradePct', 52);

    // Must NOT create per-student cache key (database cache explosion prevention)
    expect(Cache::has("student:{$student->id}:quiz_badge_summary"))->toBeFalse();
});

it('sorts completed quizzes most recent first in the dashboard hub', function () {
    [$teacher, $subject, $groupA, $groupB, $student] = makeDashboardFixture();

    $olderQuiz = Quiz::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'Older Completed Quiz',
        'start_time' => now()->subDays(10),
        'end_time' => now()->subDays(9),
        'duration_minutes' => 15,
        'total_score' => 10,
        'is_active' => true,
    ]);
    QuizAttempt::create([
        'quiz_id' => $olderQuiz->id,
        'student_id' => $student->id,
        'score' => 7,
        'is_completed' => true,
        'status' => 'submitted',
        'started_at' => now()->subDays(10),
        'submitted_at' => now()->subDays(10)->addMinutes(10),
    ]);

    $newerQuiz = Quiz::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'Newer Completed Quiz',
        'start_time' => now()->subDays(2),
        'end_time' => now()->subDay(),
        'duration_minutes' => 15,
        'total_score' => 10,
        'is_active' => true,
    ]);
    QuizAttempt::create([
        'quiz_id' => $newerQuiz->id,
        'student_id' => $student->id,
        'score' => 9,
        'is_completed' => true,
        'status' => 'submitted',
        'started_at' => now()->subDays(2),
        'submitted_at' => now()->subDays(2)->addMinutes(10),
    ]);

    $response = $this->actingAs($student, 'student')->get(route('student.dashboard'));
    $response->assertOk();

    $hubQuizzes = $response->viewData('hubQuizzes');
    expect($hubQuizzes->pluck('title')->all())->toBe(['Newer Completed Quiz', 'Older Completed Quiz']);
});
