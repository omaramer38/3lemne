<?php

use App\Models\Plan;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Subscription;
use App\Models\User;

function createActiveTeacher(Plan $plan): User
{
    $teacher = User::factory()->create([
        'role' => 'teacher',
        'status' => 'active',
        'plan_id' => $plan->id,
    ]);

    Subscription::create([
        'user_id' => $teacher->id,
        'plan_id' => $plan->id,
        'reference' => (string) \Illuminate\Support\Str::uuid(),
        'started_at' => now()->subDay(),
        'ended_at' => now()->addDays(30),
        'method' => 'card',
        'gateway' => 'paymob',
        'status' => 'paid',
        'original_amount' => 100,
        'discount_amount' => 0,
        'amount' => 100,
    ]);

    return $teacher;
}

test('multiple teachers can enroll the same student by phone number without duplicate error', function () {
    $plan = Plan::create([
        'name' => 'Basic Plan',
        'price' => 100,
        'max_students' => 10,
        'storage_limit_bytes' => 1000000,
        'status' => 'active',
    ]);

    $teacherA = createActiveTeacher($plan);
    $teacherB = createActiveTeacher($plan);

    $subjectA = Subject::create([
        'user_id' => $teacherA->id,
        'name' => 'Physics',
    ]);

    $subjectB = Subject::create([
        'user_id' => $teacherB->id,
        'name' => 'Chemistry',
    ]);

    // Teacher A adds student Ahmed
    $responseA = $this->actingAs($teacherA)->post(route('subjects.addStudent', $subjectA), [
        'full_name' => 'Ahmed Ali',
        'phone' => '01012345678',
        'parents_phone' => '01099999999',
    ]);

    $responseA->assertSessionHasNoErrors();
    expect(Student::count())->toBe(1);
    $student = Student::first();
    expect($student->phone)->toBe('01012345678');
    expect($subjectA->students()->count())->toBe(1);

    // Teacher B adds the SAME student Ahmed by phone number
    $responseB = $this->actingAs($teacherB)->post(route('subjects.addStudent', $subjectB), [
        'full_name' => 'Ahmed Ali',
        'phone' => '01012345678',
    ]);

    $responseB->assertSessionHasNoErrors();

    // Verify still only 1 student record in database
    expect(Student::count())->toBe(1);

    // Verify student is enrolled in both subjects
    expect($subjectA->fresh()->students()->whereKey($student->id)->exists())->toBeTrue();
    expect($subjectB->fresh()->students()->whereKey($student->id)->exists())->toBeTrue();

    // Verify Teacher B can view the student details in Subject B (StudentPolicy works)
    $viewResponse = $this->actingAs($teacherB)->get(route('subject.students.show', [$subjectB, $student]));
    $viewResponse->assertStatus(200);

    // Verify Teacher B can update student within Subject B
    $updateResponse = $this->actingAs($teacherB)->patch(route('subject.students.update', [$subjectB, $student]), [
        'full_name' => 'Ahmed Ali Updated',
        'phone' => '01012345678',
    ]);
    $updateResponse->assertSessionHasNoErrors();
    expect($student->fresh()->full_name)->toBe('Ahmed Ali Updated');

    // Verify Teacher A detaching the student does not delete from Teacher B
    $detachResponse = $this->actingAs($teacherA)->delete(route('subjects.removeStudent', [$subjectA, $student]));
    $detachResponse->assertSessionHasNoErrors();
    expect($subjectA->fresh()->students()->whereKey($student->id)->exists())->toBeFalse();
    expect($subjectB->fresh()->students()->whereKey($student->id)->exists())->toBeTrue();
    expect(Student::whereKey($student->id)->exists())->toBeTrue();
});

test('re-adding a soft-deleted student restores them instead of crashing with duplicate key', function () {
    $plan = Plan::create([
        'name' => 'Basic Plan',
        'price' => 100,
        'max_students' => 10,
        'storage_limit_bytes' => 1000000,
        'status' => 'active',
    ]);

    $teacher = createActiveTeacher($plan);

    $subject = Subject::create([
        'user_id' => $teacher->id,
        'name' => 'Math',
    ]);

    $student = Student::create([
        'user_id' => $teacher->id,
        'full_name' => 'Deleted Student',
        'phone' => '01122334455',
    ]);

    $student->delete(); // Soft delete
    expect($student->trashed())->toBeTrue();

    // Re-add student with same phone
    $response = $this->actingAs($teacher)->post(route('subjects.addStudent', $subject), [
        'full_name' => 'Restored Student',
        'phone' => '01122334455',
    ]);

    $response->assertSessionHasNoErrors();
    expect($student->fresh()->trashed())->toBeFalse();
    expect($student->fresh()->full_name)->toBe('Restored Student');
    expect($subject->students()->whereKey($student->id)->exists())->toBeTrue();
});


test('teacher cannot bypass plan student quota by adding existing platform students', function () {
    $plan = Plan::create([
        'name' => 'Single Student Plan',
        'price' => 50,
        'max_students' => 1,
        'storage_limit_bytes' => 1000000,
        'status' => 'active',
    ]);

    $teacherA = createActiveTeacher($plan);
    $teacherB = createActiveTeacher($plan);

    $subjectA = Subject::create(['user_id' => $teacherA->id, 'name' => 'Bio']);
    $subjectB = Subject::create(['user_id' => $teacherB->id, 'name' => 'Geo']);

    // Teacher A creates student 1 and student 2 (override limit for A)
    $teacherA->update(['max_students_override' => 10]);

    $this->actingAs($teacherA)->post(route('subjects.addStudent', $subjectA), [
        'full_name' => 'Student 1',
        'phone' => '01011111111',
    ])->assertSessionHasNoErrors();

    $this->actingAs($teacherA)->post(route('subjects.addStudent', $subjectA), [
        'full_name' => 'Student 2',
        'phone' => '01022222222',
    ])->assertSessionHasNoErrors();

    // Teacher B enrolls Student 1 (allowed, quota 0 -> 1)
    $this->actingAs($teacherB)->post(route('subjects.addStudent', $subjectB), [
        'full_name' => 'Student 1',
        'phone' => '01011111111',
    ])->assertSessionHasNoErrors();

    // Teacher B tries to enroll Student 2 (blocked by quota, 1/1)
    $response = $this->actingAs($teacherB)->post(route('subjects.addStudent', $subjectB), [
        'full_name' => 'Student 2',
        'phone' => '01022222222',
    ]);

    $response->assertSessionHasErrors('students');
    expect($subjectB->fresh()->students()->count())->toBe(1);
});
