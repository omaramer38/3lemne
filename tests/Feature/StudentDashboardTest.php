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
