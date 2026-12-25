<?php

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\CertificateTemplate;
use App\Models\Material;
use App\Models\Plan;
use App\Models\Student;
use App\Models\StudentCertificate;
use App\Models\Subject;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Cache::flush();
    Storage::fake('public');
    Storage::fake('local');
});

function createSubscribedTeacherForStorage(string $name): array
{
    $plan = Plan::create([
        'name' => "Plan {$name}",
        'description' => 'Plan',
        'max_students' => 1000,
        'max_files' => 100,
        'storage_limit_mb' => 1024,
        'has_protected_video' => true,
        'video_storage_gb' => 10,
        'video_bandwidth_gb' => 50,
        'price' => 300,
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
        'name' => "Subject {$name}",
    ]);

    return [$teacher, $subject];
}

it('excludes bunny_video from materials storage total and fixes clipped select height', function () {
    [$teacher, $subject] = createSubscribedTeacherForStorage('A');

    Material::create([
        'subject_id' => $subject->id,
        'name' => 'PDF Note',
        'file_type' => 'pdf',
        'file_path' => 'materials/note.pdf',
        'file_size_bytes' => 1048576, // 1 MB
    ]);

    Material::create([
        'subject_id' => $subject->id,
        'name' => 'Protected Video',
        'file_type' => 'bunny_video',
        'file_path' => 'bunny://123',
        'file_size_bytes' => 52428800, // 50 MB
    ]);

    $response = $this->actingAs($teacher)->get(route('storage.index'));
    $response->assertOk();
    $response->assertViewHas('totalMaterialsBytes', 1048576);
    $response->assertSee('min-h-[44px] py-2.5 leading-normal', false);
    $response->assertDontSee('w-full h-11 rounded-xl', false);
});

it('enforces tenant isolation on submission and certificate cache cleanup and preserves ungraded files', function () {
    [$teacherA, $subjectA] = createSubscribedTeacherForStorage('Teacher A');
    [$teacherB, $subjectB] = createSubscribedTeacherForStorage('Teacher B');

    $student = Student::create(['user_id' => $teacherA->id, 'full_name' => 'Ali', 'phone' => '01011112222']);
    $assignmentA = Assignment::create([
        'user_id' => $teacherA->id,
        'subject_id' => $subjectA->id,
        'title' => 'HW A',
        'start_time' => now()->subDays(5),
        'due_time' => now()->subDays(2),
        'total_points' => 10,
        'is_active' => true,
    ]);

    $gradedPath = 'submissions/graded.pdf';
    $pendingPath = 'submissions/pending.pdf';
    Storage::disk('public')->put($gradedPath, 'graded');
    Storage::disk('public')->put($pendingPath, 'pending');

    $gradedSub = AssignmentSubmission::create([
        'assignment_id' => $assignmentA->id,
        'student_id' => $student->id,
        'status' => 'graded',
        'file_path' => $gradedPath,
        'file_size_kb' => 500,
        'submitted_at' => now()->subDays(40),
        'graded_at' => now()->subDays(40),
    ]);

    $student2 = Student::create(['user_id' => $teacherA->id, 'full_name' => 'Mona', 'phone' => '01011113333']);
    $pendingSub = AssignmentSubmission::create([
        'assignment_id' => $assignmentA->id,
        'student_id' => $student2->id,
        'status' => 'submitted',
        'file_path' => $pendingPath,
        'file_size_kb' => 300,
        'submitted_at' => now()->subDays(40),
    ]);

    // Teacher A cannot clean Teacher B's subject
    $this->actingAs($teacherA)
        ->post(route('storage.clean-submissions'), [
            'subject_id' => $subjectB->id,
            'older_than_days' => 0,
        ])
        ->assertSessionHasErrors(['subject_id']);

    // Teacher A cleans own graded submissions (>30 days) -> deletes graded, keeps pending!
    $this->actingAs($teacherA)
        ->post(route('storage.clean-submissions'), [
            'subject_id' => $subjectA->id,
            'older_than_days' => 30,
        ])
        ->assertSessionHas('success');

    expect($gradedSub->fresh()->is_file_deleted)->toBeTrue();
    Storage::disk('public')->assertMissing($gradedPath);
    expect($pendingSub->fresh()->is_file_deleted)->toBeFalse();
    Storage::disk('public')->assertExists($pendingPath);

    // Certificate cache cleanup is strictly isolated per teacher
    $tplA = CertificateTemplate::create(['user_id' => $teacherA->id, 'subject_id' => $subjectA->id, 'title' => 'T1', 'background_path' => 'bg/a.png']);
    $tplB = CertificateTemplate::create(['user_id' => $teacherB->id, 'subject_id' => $subjectB->id, 'title' => 'T2', 'background_path' => 'bg/b.png']);
    Storage::disk('local')->put('certs/a.pdf', 'a');
    Storage::disk('local')->put('certs/b.pdf', 'b');

    $certA = StudentCertificate::create(['certificate_template_id' => $tplA->id, 'teacher_id' => $teacherA->id, 'student_id' => $student->id, 'subject_id' => $subjectA->id, 'title' => 'A', 'issued_code' => 'C-A1', 'pdf_path' => 'certs/a.pdf', 'issued_at' => now()]);
    $certB = StudentCertificate::create(['certificate_template_id' => $tplB->id, 'teacher_id' => $teacherB->id, 'student_id' => $student->id, 'subject_id' => $subjectB->id, 'title' => 'B', 'issued_code' => 'C-B1', 'pdf_path' => 'certs/b.pdf', 'issued_at' => now()]);

    $this->actingAs($teacherA)->post(route('storage.clean-certificates'))->assertSessionHas('success');
    expect($certA->fresh()->pdf_path)->toBeNull();
    Storage::disk('local')->assertMissing('certs/a.pdf');
    expect($certB->fresh()->pdf_path)->toBe('certs/b.pdf');
    Storage::disk('local')->assertExists('certs/b.pdf');
});

it('applies rate limiting middleware to storage cleanup and PDF report routes', function () {
    foreach (['storage.clean-submissions', 'storage.clean-certificates', 'assignments.clean-files', 'subject.students.report-pdf'] as $routeName) {
        $middleware = Route::getRoutes()->getByName($routeName)->gatherMiddleware();
        $hasThrottle = collect($middleware)->contains(fn ($m) => str_starts_with($m, 'throttle:'));
        expect($hasThrottle)->toBeTrue();
    }
});
