<?php

use App\Models\Plan;
use App\Models\Subject;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Cache::flush();
});

function createSubscribedTeacherForPivotTest(string $name): array
{
    $plan = Plan::create([
        'name' => "Plan {$name}",
        'description' => 'Plan',
        'max_students' => 1000,
        'max_files' => 100,
        'storage_limit_mb' => 1024,
        'price' => 200,
        'discount_percentage' => 0,
        'duration_days' => 30,
        'status' => 'active',
    ]);

    $teacher = User::factory()->create([
        'name' => $name,
        'role' => 'teacher',
        'status' => 'active',
        'plan_id' => $plan->id,
    ]);

    Subscription::create([
        'user_id' => $teacher->id,
        'plan_id' => $plan->id,
        'reference' => 'SUB-' . uniqid(),
        'started_at' => now()->subDays(2),
        'ended_at' => now()->addDays(28),
        'method' => 'cash',
        'status' => 'paid',
        'original_amount' => 200,
        'discount_amount' => 0,
        'amount' => 200,
    ]);

    $subject = Subject::create([
        'user_id' => $teacher->id,
        'name' => "Subject {$name}",
    ]);

    return [$teacher, $subject];
}

it('adds and rolls back student_name and parents_phone on student_subjects pivot table', function () {
    expect(Schema::hasColumn('student_subjects', 'student_name'))->toBeTrue();
    expect(Schema::hasColumn('student_subjects', 'parents_phone'))->toBeTrue();

    $migration = require database_path('migrations/2026_12_25_160000_add_teacher_overrides_to_student_subjects_table.php');
    $migration->down();

    expect(Schema::hasColumn('student_subjects', 'student_name'))->toBeFalse();
    expect(Schema::hasColumn('student_subjects', 'parents_phone'))->toBeFalse();

    $migration->up();
});

it('keeps student name and parent phone isolated per teacher and allows phone === parents_phone', function () {
    [$teacherA, $subjectA] = createSubscribedTeacherForPivotTest('Teacher A');
    [$teacherB, $subjectB] = createSubscribedTeacherForPivotTest('Teacher B');

    // Teacher A enters student with a typo in name and parent phone equal to student phone
    $this->actingAs($teacherA)
        ->post(route('subjects.addStudent', $subjectA), [
            'full_name' => 'محمد يوسسسف',
            'phone' => '01055555555',
            'parents_phone' => '01055555555',
        ])
        ->assertRedirect(route('subjects.show', $subjectA));

    // Teacher B enrolls the same phone number with the corrected name
    $this->actingAs($teacherB)
        ->post(route('subjects.addStudent', $subjectB), [
            'full_name' => 'محمد يوسف',
            'phone' => '01055555555',
            'parents_phone' => '01055555555',
        ])
        ->assertRedirect(route('subjects.show', $subjectB));

    $student = $subjectA->students()->firstOrFail();

    // Teacher A still sees their own name; Teacher B sees their own name
    $this->actingAs($teacherA)->get(route('subjects.show', $subjectA))
        ->assertOk()
        ->assertSee('محمد يوسسسف');

    $this->actingAs($teacherB)->get(route('subjects.show', $subjectB))
        ->assertOk()
        ->assertSee('محمد يوسف')
        ->assertDontSee('محمد يوسسسف');

    // Teacher B updates the student name & parents_phone (same as phone) in their own subject
    $this->actingAs($teacherB)
        ->patch(route('subject.students.update', [$subjectB, $student]), [
            'full_name' => 'محمد يوسف علي',
            'parents_phone' => '01055555555',
        ])
        ->assertRedirect(route('subject.students.show', [$subjectB, $student]));

    $this->actingAs($teacherB)->get(route('subject.students.show', [$subjectB, $student]))
        ->assertOk()
        ->assertSee('محمد يوسف علي')
        ->assertSee('01055555555');

    // Teacher A is completely unaffected
    $this->actingAs($teacherA)->get(route('subject.students.show', [$subjectA, $student]))
        ->assertOk()
        ->assertSee('محمد يوسسسف')
        ->assertDontSee('محمد يوسف علي');
});
