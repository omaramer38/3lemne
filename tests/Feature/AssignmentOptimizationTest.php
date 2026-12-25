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

it('hardens previewFile headers and forces non-inline types to download', function () {
    Storage::fake('public');
    $teacher = makeAssignmentTeacher('preview@example.com');
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'Arabic']);
    $student = Student::create(['user_id' => $teacher->id, 'full_name' => 'S1', 'phone' => '01099880033']);

    $assignment = $subject->assignments()->create([
        'user_id' => $teacher->id,
        'title' => 'Preview HW',
        'start_time' => now(),
        'due_time' => now()->addDay(),
        'total_points' => 10,
        'max_file_size_mb' => 10,
        'allowed_file_types' => 'pdf',
    ]);

    // Safe PDF with malicious filename characters
    $pdfPath = "assignments/{$subject->id}/submissions/safe.pdf";
    Storage::disk('public')->put($pdfPath, '%PDF-1.4 test');
    $pdfSub = AssignmentSubmission::create([
        'assignment_id' => $assignment->id,
        'student_id' => $student->id,
        'file_path' => $pdfPath,
        'file_type' => 'pdf',
        'original_filename' => "evil\"\r\nX-Injected: yes.pdf",
        'status' => 'submitted',
    ]);

    $pdfResponse = $this->actingAs($teacher)
        ->get(route('assignments.submissions.preview', [$subject, $assignment, $pdfSub]));

    $pdfResponse->assertOk();
    $pdfResponse->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($pdfResponse->headers->get('Content-Disposition'))->not->toContain("\r");
    expect($pdfResponse->headers->get('Content-Disposition'))->not->toContain("\n");
    expect($pdfResponse->headers->get('Content-Disposition'))->toContain('inline;');

    // Legacy HTML file must NEVER be served inline
    $student2 = Student::create(['user_id' => $teacher->id, 'full_name' => 'S2', 'phone' => '01099880034']);
    $htmlPath = "assignments/{$subject->id}/submissions/legacy.html";
    Storage::disk('public')->put($htmlPath, '<script>alert(1)</script>');
    $htmlSub = AssignmentSubmission::create([
        'assignment_id' => $assignment->id,
        'student_id' => $student2->id,
        'file_path' => $htmlPath,
        'file_type' => 'html',
        'original_filename' => 'legacy.html',
        'status' => 'submitted',
    ]);

    $htmlResponse = $this->actingAs($teacher)
        ->get(route('assignments.submissions.preview', [$subject, $assignment, $htmlSub]));

    $htmlResponse->assertOk();
    $htmlResponse->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($htmlResponse->headers->get('Content-Disposition'))->toContain('attachment');
});

it('stores new teacher attachments privately and downloads via authorized route', function () {
    Storage::fake('local');
    Storage::fake('public');

    $teacher = makeAssignmentTeacher('owner@example.com');
    $otherTeacher = makeAssignmentTeacher('other@example.com');
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'English']);

    $file = UploadedFile::fake()->create('worksheet.pdf', 100, 'application/pdf');

    $this->actingAs($teacher)->post(route('assignments.store', $subject), [
        'title' => 'Private Attachment HW',
        'start_time' => now()->format('Y-m-d\TH:i'),
        'due_time' => now()->addDays(2)->format('Y-m-d\TH:i'),
        'total_points' => 10,
        'max_file_size_mb' => 10,
        'attachment' => $file,
    ])->assertRedirect();

    $assignment = Assignment::where('subject_id', $subject->id)->firstOrFail();
    Storage::disk('local')->assertExists($assignment->attachment_path);
    Storage::disk('public')->assertMissing($assignment->attachment_path);

    $this->actingAs($teacher)
        ->get(route('assignments.attachment.download', [$subject, $assignment]))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    $this->actingAs($otherTeacher)
        ->get(route('assignments.attachment.download', [$subject, $assignment]))
        ->assertForbidden();
});

it('paginates show eligible students, uses per-teacher name, and excludes missed from index avg_score', function () {
    $teacher = makeAssignmentTeacher('page@example.com');
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'History']);

    $assignment = $subject->assignments()->create([
        'user_id' => $teacher->id,
        'title' => 'Paged HW',
        'start_time' => now(),
        'due_time' => now()->addDay(),
        'total_points' => 20,
        'max_file_size_mb' => 10,
        'allowed_file_types' => 'pdf',
    ]);

    $s1 = Student::create(['user_id' => $teacher->id, 'full_name' => 'Global Name 1', 'phone' => '01010000001']);
    $s2 = Student::create(['user_id' => $teacher->id, 'full_name' => 'Global Name 2', 'phone' => '01010000002']);
    $subject->students()->attach($s1->id, ['student_name' => 'Custom Teacher Name']);
    $subject->students()->attach($s2->id, ['student_name' => 'Student Two']);

    AssignmentSubmission::create([
        'assignment_id' => $assignment->id,
        'student_id' => $s1->id,
        'status' => 'graded',
        'score' => 18,
    ]);
    AssignmentSubmission::create([
        'assignment_id' => $assignment->id,
        'student_id' => $s2->id,
        'status' => 'missed',
        'score' => 0,
    ]);

    // Index avg_score should ignore missed submission (avg = 18, not 9)
    $indexResponse = $this->actingAs($teacher)->get(route('assignments.index', $subject));
    $indexResponse->assertOk();
    $loadedAssignment = $indexResponse->viewData('assignments')->first();
    expect((float) $loadedAssignment->avg_score)->toBe(18.0);

    // Show should display teacher-isolated name and paginate
    $showResponse = $this->actingAs($teacher)->get(route('assignments.show', [$subject, $assignment]));
    $showResponse->assertOk();
    $showResponse->assertSee('Custom Teacher Name');
    $showResponse->assertDontSee('Global Name 1');
    expect($showResponse->viewData('eligibleStudents'))->toBeInstanceOf(\Illuminate\Contracts\Pagination\LengthAwarePaginator::class);
});

it('protects manually graded submissions on regradeAi unless force=1 is confirmed and renders grading guide', function () {
    Queue::fake();
    Storage::fake('public');
    Cache::flush();

    $teacher = makeAssignmentTeacher('manual-guard@example.com');
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'Geography']);
    $student = Student::create(['user_id' => $teacher->id, 'full_name' => 'S1', 'phone' => '01099880055']);
    $subject->students()->attach($student->id, ['student_name' => 'Student Guard']);

    $assignment = $subject->assignments()->create([
        'user_id' => $teacher->id,
        'title' => 'Guarded HW',
        'start_time' => now(),
        'due_time' => now()->addDay(),
        'total_points' => 10,
        'max_file_size_mb' => 10,
        'allowed_file_types' => 'pdf',
    ]);

    $subPath = "assignments/{$subject->id}/submissions/manual.pdf";
    Storage::disk('public')->put($subPath, 'content');

    $submission = AssignmentSubmission::create([
        'assignment_id' => $assignment->id,
        'student_id' => $student->id,
        'file_path' => $subPath,
        'status' => 'graded',
        'score' => 9,
        'is_manually_graded' => true,
    ]);

    // Without force=1, must refuse instead of silently succeeding
    $this->actingAs($teacher)
        ->post(route('assignments.submissions.regrade', [$subject, $assignment, $submission]))
        ->assertSessionHas('error');
    Queue::assertNothingPushed();

    // With explicit force=1 confirmation, must dispatch forced job
    $this->actingAs($teacher)
        ->post(route('assignments.submissions.regrade', [$subject, $assignment, $submission]), ['force' => 1])
        ->assertSessionHas('success');
    Queue::assertPushed(GradeAssignmentSubmissionJob::class, fn ($job) => $job->force === true);

    // Show page displays the teacher grading guide
    $this->actingAs($teacher)
        ->get(route('assignments.show', [$subject, $assignment]))
        ->assertOk()
        ->assertSee('دليل سريع: كيف تتعامل مع تصحيح الواجب؟');
});

it('attaches throttle middleware to assignment download, preview, and attachment routes', function () {
    $routes = app('router')->getRoutes();
    foreach (['assignments.attachment.download', 'assignments.submissions.download', 'assignments.submissions.preview'] as $name) {
        $route = $routes->getByName($name);
        expect($route)->not->toBeNull();
        $middleware = implode(',', $route->gatherMiddleware());
        expect($middleware)->toContain('throttle:');
    }
});
