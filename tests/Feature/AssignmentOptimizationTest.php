<?php

use App\Jobs\GradeAssignmentSubmissionJob;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Group;
use App\Models\Plan;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function makeAssignmentTeacher(string $email = 'assign-teacher@example.com'): User
{
    $plan = Plan::create([
        'name' => 'Pro',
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
        'email' => $email,
        'email_verified_at' => now(),
    ]);

    Subscription::create([
        'user_id' => $teacher->id,
        'plan_id' => $plan->id,
        'reference' => 'SUB-' . uniqid(),
        'status' => 'paid',
        'amount' => 300,
        'started_at' => now()->subDay(),
        'ended_at' => now()->addMonth(),
    ]);

    return $teacher;
}

it('renders assignment create page without internal AI model name and with safe defaults', function () {
    $teacher = makeAssignmentTeacher();
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'Physics']);

    $response = $this->actingAs($teacher)->get(route('assignments.create', $subject));

    $response->assertOk();
    $response->assertDontSee('Qwen');
    $response->assertDontSee('(Deadline)');
    $response->assertSee('min="0.5"', false);
    $response->assertSee('max="20"', false);
    $response->assertSee('name="requires_monthly_payment" value="0"', false);
    $response->assertSee('#4f46e5', false);
});

it('sanitizes allowed_file_types whitelist, rejects >20MB limits, and persists unchecked payment flag', function () {
    $teacher = makeAssignmentTeacher();
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'Math']);

    // Reject max_file_size_mb > 20
    $this->actingAs($teacher)->post(route('assignments.store', $subject), [
        'title' => 'Huge Upload HW',
        'start_time' => now()->format('Y-m-d\TH:i'),
        'due_time' => now()->addDays(2)->format('Y-m-d\TH:i'),
        'total_points' => 10,
        'max_file_size_mb' => 50,
    ])->assertSessionHasErrors('max_file_size_mb');

    // Sanitize dangerous extensions & allow requires_monthly_payment = 0
    $this->actingAs($teacher)->post(route('assignments.store', $subject), [
        'title' => 'Safe HW',
        'start_time' => now()->format('Y-m-d\TH:i'),
        'due_time' => now()->addDays(2)->format('Y-m-d\TH:i'),
        'total_points' => 10,
        'max_file_size_mb' => 10,
        'allowed_file_types' => ['pdf', 'php', 'exe', 'html', 'jpg'],
        'requires_monthly_payment' => '0',
    ])->assertRedirect();

    $assignment = Assignment::where('subject_id', $subject->id)->firstOrFail();
    expect($assignment->allowed_file_types)->toBe('pdf,jpg');
    expect((bool) $assignment->requires_monthly_payment)->toBeFalse();
});

it('batch-deletes attachment and submission files when deleting an assignment', function () {
    Storage::fake('public');
    $teacher = makeAssignmentTeacher();
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'Biology']);
    $student = Student::create(['user_id' => $teacher->id, 'full_name' => 'S1', 'phone' => '01099880011']);

    $attachmentPath = "assignments/{$subject->id}/attachments/sheet.pdf";
    $subPath = "assignments/{$subject->id}/submissions/answer.pdf";
    Storage::disk('public')->put($attachmentPath, 'sheet');
    Storage::disk('public')->put($subPath, 'answer');

    $assignment = $subject->assignments()->create([
        'user_id' => $teacher->id,
        'title' => 'HW to delete',
        'start_time' => now(),
        'due_time' => now()->addDay(),
        'total_points' => 10,
        'max_file_size_mb' => 10,
        'allowed_file_types' => 'pdf',
        'attachment_path' => $attachmentPath,
    ]);

    AssignmentSubmission::create([
        'assignment_id' => $assignment->id,
        'student_id' => $student->id,
        'file_path' => $subPath,
        'status' => 'submitted',
    ]);

    $this->actingAs($teacher)
        ->delete(route('assignments.destroy', [$subject, $assignment]))
        ->assertRedirect(route('subjects.show', $subject));

    Storage::disk('public')->assertMissing($attachmentPath);
    Storage::disk('public')->assertMissing($subPath);
});

it('enforces cooldown on regradeAi to protect AI quota', function () {
    Queue::fake();
    Storage::fake('public');
    Cache::flush();

    $teacher = makeAssignmentTeacher();
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'Chemistry']);
    $student = Student::create(['user_id' => $teacher->id, 'full_name' => 'S1', 'phone' => '01099880022']);

    $assignment = $subject->assignments()->create([
        'user_id' => $teacher->id,
        'title' => 'AI HW',
        'start_time' => now(),
        'due_time' => now()->addDay(),
        'total_points' => 10,
        'max_file_size_mb' => 10,
        'allowed_file_types' => 'pdf',
    ]);

    $subPath = "assignments/{$subject->id}/submissions/ai.pdf";
    Storage::disk('public')->put($subPath, 'content');

    $submission = AssignmentSubmission::create([
        'assignment_id' => $assignment->id,
        'student_id' => $student->id,
        'file_path' => $subPath,
        'status' => 'submitted',
    ]);

    $this->actingAs($teacher)
        ->post(route('assignments.submissions.regrade', [$subject, $assignment, $submission]))
        ->assertSessionHas('success');

    $this->actingAs($teacher)
        ->post(route('assignments.submissions.regrade', [$subject, $assignment, $submission]))
        ->assertSessionHas('error');

    Queue::assertPushed(GradeAssignmentSubmissionJob::class, 1);
});
