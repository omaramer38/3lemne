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

    // Show page displays the teacher grading guide and interactive popup button
    $this->actingAs($teacher)
        ->get(route('assignments.show', [$subject, $assignment]))
        ->assertOk()
        ->assertSee('دليل سريع: كيف تتعامل مع تصحيح الواجب؟')
        ->assertSee('شرح استخدام الواجبات والتصحيح')
        ->assertSee('assignmentGuideModal', false);
});

it('attaches throttle middleware to assignment download, preview, and attachment routes', function () {
    $routes = app('router')->getRoutes();
    foreach (['assignments.attachment.download', 'assignments.submissions.download', 'assignments.submissions.preview', 'assignments.batch-grade'] as $name) {
        $route = $routes->getByName($name);
        expect($route)->not->toBeNull();
        $middleware = implode(',', $route->gatherMiddleware());
        expect($middleware)->toContain('throttle:');
    }
});

it('never gives fake scores for images or unreadable files and grades text batches in one anonymized AI call', function () {
    Storage::fake('public');
    \Illuminate\Support\Facades\Http::fake([
        '*' => \Illuminate\Support\Facades\Http::response([
            'choices' => [[
                'message' => [
                    'content' => json_encode([
                        'results' => [
                            ['id' => 1, 'score' => 999, 'feedback' => 'إجابة ممتازة'],
                            ['id' => 2, 'score' => 6.5, 'feedback' => 'إجابة جيدة تحتاج تفصيل'],
                            ['id' => 9999, 'score' => 10, 'feedback' => 'hallucinated id'],
                        ],
                    ], JSON_UNESCAPED_UNICODE),
                ],
            ]],
        ], 200),
    ]);
    config(['services.ai.api_key' => 'test-key']);

    $teacher = makeAssignmentTeacher('batch@example.com');
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'Science']);
    $assignment = $subject->assignments()->create([
        'user_id' => $teacher->id,
        'title' => 'Batch HW',
        'description' => 'Explain photosynthesis',
        'model_answer' => 'Plants convert sunlight to energy.',
        'start_time' => now(),
        'due_time' => now()->addDay(),
        'total_points' => 10,
        'max_file_size_mb' => 10,
        'allowed_file_types' => 'pdf,docx,jpg,txt',
    ]);

    $s1 = Student::create(['user_id' => $teacher->id, 'full_name' => 'SECRET NAME ONE', 'phone' => '01020000001']);
    $s2 = Student::create(['user_id' => $teacher->id, 'full_name' => 'SECRET NAME TWO', 'phone' => '01020000002']);
    $s3 = Student::create(['user_id' => $teacher->id, 'full_name' => 'IMAGE STUDENT', 'phone' => '01020000003']);

    Storage::disk('public')->put('t1.txt', 'Plants use sunlight and chlorophyll to make glucose.');
    Storage::disk('public')->put('t2.txt', 'Plants need sun to grow.');
    Storage::disk('public')->put('img.jpg', 'fake-image-bytes');

    $sub1 = AssignmentSubmission::create(['id' => 1, 'assignment_id' => $assignment->id, 'student_id' => $s1->id, 'file_path' => 't1.txt', 'file_type' => 'txt', 'status' => 'submitted']);
    $sub2 = AssignmentSubmission::create(['id' => 2, 'assignment_id' => $assignment->id, 'student_id' => $s2->id, 'file_path' => 't2.txt', 'file_type' => 'txt', 'status' => 'submitted']);
    $sub3 = AssignmentSubmission::create(['id' => 3, 'assignment_id' => $assignment->id, 'student_id' => $s3->id, 'file_path' => 'img.jpg', 'file_type' => 'jpg', 'status' => 'submitted']);

    $service = app(\App\Services\AssignmentAiGradingService::class);
    $stats = $service->gradeBatch($assignment, collect([$sub1, $sub2, $sub3]));

    expect($stats['graded'])->toBe(2);
    expect($stats['manual_review'])->toBe(1);

    // Ensure score was clamped to total_points (10, not 999)
    expect((float) $sub1->fresh()->score)->toBe(10.0);
    expect((float) $sub2->fresh()->score)->toBe(6.5);
    expect($sub1->fresh()->status)->toBe('graded');
    expect($sub2->fresh()->status)->toBe('graded');

    // Image must NEVER receive a fake score (90% or 50%)
    expect($sub3->fresh()->score)->toBeNull();
    expect($sub3->fresh()->status)->toBe('submitted');

    // Single HTTP call made, with zero student PII sent
    \Illuminate\Support\Facades\Http::assertSentCount(1);
    \Illuminate\Support\Facades\Http::assertSent(function ($request) {
        $body = json_encode($request->data(), JSON_UNESCAPED_UNICODE);
        return !str_contains($body, 'SECRET NAME ONE')
            && !str_contains($body, 'SECRET NAME TWO')
            && !str_contains($body, '01020000001');
    });
});

it('dispatches batch grading job once with cooldown and displays batch button on show page', function () {
    Queue::fake();
    Cache::flush();

    $teacher = makeAssignmentTeacher('batch-btn@example.com');
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'Biology']);
    $student = Student::create(['user_id' => $teacher->id, 'full_name' => 'S1', 'phone' => '01030000001']);
    $subject->students()->attach($student->id, ['student_name' => 'Student One']);

    $assignment = $subject->assignments()->create([
        'user_id' => $teacher->id,
        'title' => 'Batch Button HW',
        'start_time' => now(),
        'due_time' => now()->addDay(),
        'total_points' => 10,
        'max_file_size_mb' => 10,
        'allowed_file_types' => 'docx,pdf,jpg',
    ]);

    AssignmentSubmission::create([
        'assignment_id' => $assignment->id,
        'student_id' => $student->id,
        'file_path' => 'dummy.txt',
        'file_type' => 'txt',
        'status' => 'submitted',
    ]);

    $this->actingAs($teacher)
        ->get(route('assignments.show', [$subject, $assignment]))
        ->assertOk()
        ->assertSee('تصحيح الكل بالذكاء الاصطناعي')
        ->assertSee('التصحيح الجماعي بالذكاء الاصطناعي');

    $this->actingAs($teacher)
        ->post(route('assignments.batch-grade', [$subject, $assignment]))
        ->assertSessionHas('success');

    // Second immediate click blocked by cooldown
    $this->actingAs($teacher)
        ->post(route('assignments.batch-grade', [$subject, $assignment]))
        ->assertSessionHas('error');

    Queue::assertPushed(\App\Jobs\BatchGradeAssignmentSubmissionsJob::class, 1);
});

it('splits failed or incomplete batch via Divide & Conquer and tracks live status in cache', function () {
    Storage::fake('public');
    Cache::flush();

    $teacher = makeAssignmentTeacher('dnc@example.com');
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'Math']);
    $assignment = $subject->assignments()->create([
        'user_id' => $teacher->id,
        'title' => 'DnC HW',
        'model_answer' => '2+2=4',
        'start_time' => now(),
        'due_time' => now()->addDay(),
        'total_points' => 10,
        'max_file_size_mb' => 10,
        'allowed_file_types' => 'txt,pdf',
    ]);

    $s1 = Student::create(['user_id' => $teacher->id, 'full_name' => 'A', 'phone' => '01040000001']);
    $s2 = Student::create(['user_id' => $teacher->id, 'full_name' => 'B', 'phone' => '01040000002']);
    Storage::disk('public')->put('a.txt', 'Answer A is 4');
    Storage::disk('public')->put('b.txt', 'Answer B is 4');

    $sub1 = AssignmentSubmission::create(['assignment_id' => $assignment->id, 'student_id' => $s1->id, 'file_path' => 'a.txt', 'file_type' => 'txt', 'status' => 'submitted']);
    $sub2 = AssignmentSubmission::create(['assignment_id' => $assignment->id, 'student_id' => $s2->id, 'file_path' => 'b.txt', 'file_type' => 'txt', 'status' => 'submitted']);

    $callCount = 0;
    \Illuminate\Support\Facades\Http::fake(function () use (&$callCount, $sub1, $sub2) {
        $callCount++;
        if ($callCount === 1) {
            // First batch call returns truncated/incomplete JSON (only first submission)
            return \Illuminate\Support\Facades\Http::response([
                'choices' => [['message' => ['content' => json_encode(['results' => [['id' => $sub1->id, 'score' => 8, 'feedback' => 'جيد']]])]]],
            ], 200);
        }
        // Retry call returns missing second submission
        return \Illuminate\Support\Facades\Http::response([
            'choices' => [['message' => ['content' => json_encode(['results' => [['id' => $sub2->id, 'score' => 9, 'feedback' => 'ممتاز']]])]]],
        ], 200);
    });
    config(['services.ai.api_key' => 'test-key']);

    (new \App\Jobs\BatchGradeAssignmentSubmissionsJob($assignment->id))
        ->handle(app(\App\Services\AssignmentAiGradingService::class));

    expect($callCount)->toBe(2);
    expect((float) $sub1->fresh()->score)->toBe(8.0);
    expect((float) $sub2->fresh()->score)->toBe(9.0);

    $status = Cache::get(\App\Jobs\BatchGradeAssignmentSubmissionsJob::statusKey($assignment->id));
    expect($status['state'])->toBe('completed');
    expect($status['graded'])->toBe(2);

    $this->actingAs($teacher)
        ->get(route('assignments.show', [$subject, $assignment]))
        ->assertOk()
        ->assertSee('آخر دفعة تصحيح اكتملت');
});

it('extracts text from FlateDecode compressed PDF streams safely', function () {
    Storage::fake('public');
    $pdfTextStream = "BT (Photosynthesis produces oxygen) Tj ET";
    $compressed = gzcompress($pdfTextStream);
    $fakePdf = "%PDF-1.4\n1 0 obj\n<< /Filter /FlateDecode >>\nstream\n{$compressed}\nendstream\nendobj\n%%EOF";

    Storage::disk('public')->put('compressed.pdf', $fakePdf);
    $service = app(\App\Services\AssignmentAiGradingService::class);
    $extracted = $service->extractTextFromFile(Storage::disk('public')->path('compressed.pdf'), 'pdf');

    expect($extracted)->toContain('Photosynthesis produces oxygen');
});

it('displays a group-scoped assignment show page without wherePivotIn SQL error', function () {
    $teacher = makeAssignmentTeacher('group-assign@example.com');
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'Biology', 'description' => 'Bio']);
    $groupA = $subject->groups()->create(['name' => 'Group A']);
    $groupB = $subject->groups()->create(['name' => 'Group B']);

    $sA = Student::create(['user_id' => $teacher->id, 'full_name' => 'Alice Group A', 'phone' => '01050000001']);
    $sB = Student::create(['user_id' => $teacher->id, 'full_name' => 'Bob Group B', 'phone' => '01050000002']);

    $subject->students()->attach([
        $sA->id => ['group_id' => $groupA->id, 'student_name' => 'Alice Group A'],
        $sB->id => ['group_id' => $groupB->id, 'student_name' => 'Bob Group B'],
    ]);

    $assignment = Assignment::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'Group A Homework',
        'start_time' => now()->subHour(),
        'due_time' => now()->addDay(),
        'total_points' => 10,
        'is_active' => true,
    ]);
    $assignment->groups()->sync([$groupA->id]);

    $response = $this->actingAs($teacher)
        ->get(route('assignments.show', [$subject, $assignment]));

    $response->assertOk();
    $response->assertSee('Alice Group A');
    $response->assertDontSee('Bob Group B');
});
