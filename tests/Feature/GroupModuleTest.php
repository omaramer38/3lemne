<?php

use App\Models\Group;
use App\Models\Plan;
use App\Models\Quiz;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    Cache::flush();
});

function makeGroupTeacherAndSubject(string $subjectName = 'Physics'): array
{
    $plan = Plan::create([
        'name' => 'Pro ' . uniqid(),
        'description' => 'Pro plan',
        'max_students' => 1000,
        'max_files' => 100,
        'storage_limit_mb' => 1024,
        'price' => 300,
        'discount_percentage' => 0,
        'duration_days' => 30,
        'status' => 'active',
    ]);

    $teacher = User::factory()->create([
        'role' => 'teacher',
        'status' => 'active',
        'plan_id' => $plan->id,
    ]);

    Subscription::create([
        'user_id' => $teacher->id,
        'plan_id' => $plan->id,
        'reference' => 'SUB-' . uniqid(),
        'started_at' => now()->subDays(5),
        'ended_at' => now()->addDays(25),
        'method' => 'cash',
        'status' => 'paid',
        'original_amount' => 300,
        'discount_amount' => 0,
        'amount' => 300,
    ]);

    $subject = Subject::create([
        'user_id' => $teacher->id,
        'name' => $subjectName,
        'description' => 'Test subject',
    ]);

    return [$teacher, $subject];
}

it('creates a trimmed group and redirects to the #groups tab', function () {
    [$teacher, $subject] = makeGroupTeacherAndSubject();

    $response = $this->actingAs($teacher)
        ->post(route('groups.store', $subject), ['name' => '  Saturday 4PM  ']);

    $response->assertRedirect(route('subjects.show', $subject) . '#groups');
    expect(Group::where('subject_id', $subject->id)->where('name', 'Saturday 4PM')->exists())->toBeTrue();
});

it('rejects duplicate group names within the same subject but allows same name in another subject', function () {
    [$teacher, $subjectA] = makeGroupTeacherAndSubject('Physics');
    $subjectB = Subject::create([
        'user_id' => $teacher->id,
        'name' => 'Chemistry',
        'description' => 'Second subject',
    ]);

    $subjectA->groups()->create(['name' => 'Group A']);

    $this->actingAs($teacher)
        ->post(route('groups.store', $subjectA), ['name' => '  Group A  '])
        ->assertSessionHasErrors('name');

    $this->actingAs($teacher)
        ->post(route('groups.store', $subjectB), ['name' => 'Group A'])
        ->assertRedirect(route('subjects.show', $subjectB) . '#groups');

    expect($subjectA->groups()->count())->toBe(1);
    expect($subjectB->groups()->count())->toBe(1);
});

it('enforces max groups per subject limit', function () {
    config(['saas.max_groups_per_subject' => 2]);
    [$teacher, $subject] = makeGroupTeacherAndSubject();

    $subject->groups()->create(['name' => 'G1']);
    $subject->groups()->create(['name' => 'G2']);

    $this->actingAs($teacher)
        ->post(route('groups.store', $subject), ['name' => 'G3'])
        ->assertSessionHasErrors('name');

    expect($subject->groups()->count())->toBe(2);
});

it('renames a group and forbids cross-teacher rename or delete', function () {
    [$teacherA, $subjectA] = makeGroupTeacherAndSubject('Math');
    [$teacherB] = makeGroupTeacherAndSubject('History');

    $group = $subjectA->groups()->create(['name' => 'Old Name']);

    $this->actingAs($teacherA)
        ->patch(route('groups.update', $group), ['name' => 'New Name'])
        ->assertRedirect(route('subjects.show', $subjectA) . '#groups');

    expect($group->fresh()->name)->toBe('New Name');

    $this->actingAs($teacherB)
        ->patch(route('groups.update', $group), ['name' => 'Hacked'])
        ->assertForbidden();

    $this->actingAs($teacherB)
        ->delete(route('groups.destroy', $group))
        ->assertForbidden();

    expect($group->fresh()->name)->toBe('New Name');
});

it('clears cached quiz analysis and live counters when deleting a group', function () {
    [$teacher, $subject] = makeGroupTeacherAndSubject();
    $group = $subject->groups()->create(['name' => 'To Delete']);

    $quiz = Quiz::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'Quiz 1',
        'start_time' => now()->subHour(),
        'end_time' => now()->addHour(),
        'duration_minutes' => 10,
        'is_active' => true,
    ]);

    DB::table('group_quiz')->insert([
        'group_id' => $group->id,
        'quiz_id' => $quiz->id,
        'start_time' => now()->subHour(),
        'end_time' => now()->addHour(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    Cache::put("quiz_analysis:{$quiz->id}:group:{$group->id}", ['cached' => true], 600);
    Cache::put("quiz_analysis:{$quiz->id}:group:all", ['cached' => true], 600);
    Cache::put("teacher_live_quizzes:{$teacher->id}", ['live' => 1], 600);

    $this->actingAs($teacher)
        ->delete(route('groups.destroy', $group))
        ->assertRedirect(route('subjects.show', $subject) . '#groups');

    expect(Group::find($group->id))->toBeNull();
    expect(Cache::has("quiz_analysis:{$quiz->id}:group:{$group->id}"))->toBeFalse();
    expect(Cache::has("quiz_analysis:{$quiz->id}:group:all"))->toBeFalse();
    expect(Cache::has("teacher_live_quizzes:{$teacher->id}"))->toBeFalse();
});

it('enforces max students per group in addStudent and updateForSubject', function () {
    config(['saas.max_students_per_group' => 2]);
    [$teacher, $subject] = makeGroupTeacherAndSubject();
    $group = $subject->groups()->create(['name' => 'Small Group']);

    $s1 = Student::create(['user_id' => $teacher->id, 'full_name' => 'S1', 'phone' => '01000000001']);
    $s2 = Student::create(['user_id' => $teacher->id, 'full_name' => 'S2', 'phone' => '01000000002']);
    $s3 = Student::create(['user_id' => $teacher->id, 'full_name' => 'S3', 'phone' => '01000000003']);

    $subject->students()->attach([
        $s1->id => ['group_id' => $group->id, 'student_name' => 'S1'],
        $s2->id => ['group_id' => $group->id, 'student_name' => 'S2'],
        $s3->id => ['group_id' => null, 'student_name' => 'S3'],
    ]);

    // Adding a brand-new student into a full group should fail
    $this->actingAs($teacher)
        ->post(route('subjects.addStudent', $subject), [
            'full_name' => 'S4',
            'phone' => '01000000004',
            'group_id' => $group->id,
        ])
        ->assertSessionHasErrors('group_id');

    expect(Student::where('phone', '01000000004')->exists())->toBeFalse();

    // Moving S3 into the full group should fail
    $this->actingAs($teacher)
        ->patch(route('subject.students.update', [$subject, $s3]), [
            'full_name' => 'S3',
            'phone' => '01000000003',
            'group_id' => $group->id,
        ])
        ->assertSessionHasErrors('group_id');

    // Updating S1 who is ALREADY inside the full group must succeed
    $this->actingAs($teacher)
        ->patch(route('subject.students.update', [$subject, $s1]), [
            'full_name' => 'S1 Updated',
            'phone' => '01000000001',
            'group_id' => $group->id,
        ])
        ->assertSessionHasNoErrors();

    expect($group->students()->count())->toBe(2);
});

it('rejects non-string array input for group name safely', function () {
    [$teacher, $subject] = makeGroupTeacherAndSubject();
    $group = $subject->groups()->create(['name' => 'Valid']);

    $this->actingAs($teacher)
        ->post(route('groups.store', $subject), ['name' => ['bad', 'array']])
        ->assertSessionHasErrors('name');

    $this->actingAs($teacher)
        ->patch(route('groups.update', $group), ['name' => ['bad']])
        ->assertSessionHasErrors('name');

    expect($group->fresh()->name)->toBe('Valid');
});
