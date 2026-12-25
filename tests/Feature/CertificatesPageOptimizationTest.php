<?php

use App\Models\CertificateTemplate;
use App\Models\Plan;
use App\Models\Student;
use App\Models\StudentCertificate;
use App\Models\Subject;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Cache::flush();
    Storage::fake('local');
});

function createSubscribedTeacherForCerts(): array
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
        'name' => 'Biology',
    ]);

    return [$teacher, $subject];
}

it('shows per-teacher student name override and lazy-loads template previews on index', function () {
    [$teacher, $subject] = createSubscribedTeacherForCerts();

    $student = Student::create([
        'user_id' => $teacher->id,
        'full_name' => 'Wrong Global Name',
        'phone' => '01012345678',
    ]);
    $subject->students()->attach($student->id, ['student_name' => 'Custom Teacher Name']);

    $bgPath = "certificate-templates/{$teacher->id}/bg.png";
    Storage::disk('local')->put($bgPath, 'fake-image');

    $template = CertificateTemplate::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'Top Achiever',
        'background_path' => $bgPath,
        'orientation' => 'landscape',
    ]);

    StudentCertificate::create([
        'certificate_template_id' => $template->id,
        'teacher_id' => $teacher->id,
        'student_id' => $student->id,
        'subject_id' => $subject->id,
        'title' => 'Top Achiever',
        'issued_code' => 'CERT-OVERRIDE1',
        'issued_at' => now(),
    ]);

    $response = $this->actingAs($teacher)->get(route('certificates.index'));
    $response->assertOk();
    $response->assertSee('Custom Teacher Name');
    $response->assertDontSee('Wrong Global Name');
    $response->assertSee('loading="lazy"', false);
});

it('serves background with private cache headers and enforces ownership', function () {
    [$teacher, $subject] = createSubscribedTeacherForCerts();
    [$otherTeacher] = createSubscribedTeacherForCerts();

    $bgPath = "certificate-templates/{$teacher->id}/bg.png";
    Storage::disk('local')->put($bgPath, 'fake-image');

    $template = CertificateTemplate::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'Honor Roll',
        'background_path' => $bgPath,
        'orientation' => 'landscape',
    ]);

    $response = $this->actingAs($teacher)->get(route('certificates.background', $template));
    $response->assertOk();
    expect($response->headers->get('Cache-Control'))->toContain('max-age=86400');

    $this->actingAs($otherTeacher)->get(route('certificates.background', $template))->assertForbidden();
});

it('batch-cleans generated PDFs on update and removes orphaned PDFs on template destroy', function () {
    [$teacher, $subject] = createSubscribedTeacherForCerts();

    $student = Student::create([
        'user_id' => $teacher->id,
        'full_name' => 'Student One',
        'phone' => '01099998888',
    ]);

    $bgPath = "certificate-templates/{$teacher->id}/bg.png";
    $pdfPath1 = "certificates/issued/{$teacher->id}/c1.pdf";
    $pdfPath2 = "certificates/issued/{$teacher->id}/c2.pdf";
    Storage::disk('local')->put($bgPath, 'fake-image');
    Storage::disk('local')->put($pdfPath1, 'pdf-1');
    Storage::disk('local')->put($pdfPath2, 'pdf-2');

    $template = CertificateTemplate::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'Merit',
        'background_path' => $bgPath,
        'orientation' => 'landscape',
    ]);

    $cert1 = StudentCertificate::create([
        'certificate_template_id' => $template->id,
        'teacher_id' => $teacher->id,
        'student_id' => $student->id,
        'subject_id' => $subject->id,
        'title' => 'Merit',
        'issued_code' => 'CERT-BATCH1',
        'pdf_path' => $pdfPath1,
        'issued_at' => now(),
    ]);

    // Update clears old cached PDF
    $this->actingAs($teacher)->put(route('certificates.update', $template), [
        'title' => 'Merit Updated',
        'subject_id' => $subject->id,
        'orientation' => 'landscape',
        'font_family' => 'Cairo',
        'name_x' => 50,
        'name_y' => 50,
        'name_font_size' => 32,
        'name_color' => '#14375c',
        'score_x' => 50,
        'score_y' => 65,
        'score_font_size' => 22,
        'score_color' => '#c9a24b',
        'date_x' => 50,
        'date_y' => 80,
        'date_font_size' => 16,
        'date_color' => '#334155',
        'date_format' => 'd / m / Y',
        'teacher_x' => 50,
        'teacher_y' => 85,
        'teacher_font_size' => 18,
        'teacher_color' => '#14375c',
    ])->assertRedirect();

    expect($cert1->fresh()->pdf_path)->toBeNull();
    Storage::disk('local')->assertMissing($pdfPath1);

    // Attach another PDF and delete the template -> must remove both background and orphan PDF
    $cert1->update(['pdf_path' => $pdfPath2]);
    $this->actingAs($teacher)->delete(route('certificates.destroy', $template))->assertRedirect();
    Storage::disk('local')->assertMissing($bgPath);
    Storage::disk('local')->assertMissing($pdfPath2);
});

it('hardens certificate edit page against CSS injection, shows per-teacher student name, and limits issue array', function () {
    [$teacher, $subject] = createSubscribedTeacherForCerts();

    $student = Student::create([
        'user_id' => $teacher->id,
        'full_name' => 'Global Student Name',
        'phone' => '01077776666',
    ]);
    $subject->students()->attach($student->id, ['student_name' => 'Subject Specific Name']);

    $bgPath = "certificate-templates/{$teacher->id}/bg.png";
    Storage::disk('local')->put($bgPath, 'fake-image');

    $template = CertificateTemplate::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'Edit Test',
        'background_path' => $bgPath,
        'orientation' => 'landscape',
    ]);

    $editResponse = $this->actingAs($teacher)->get(route('certificates.edit', $template));
    $editResponse->assertOk();
    $editResponse->assertSee('Subject Specific Name');
    $editResponse->assertDontSee('Global Student Name');
    $editResponse->assertSee('id="cert-stage" dir="ltr"', false);
    $editResponse->assertSee('lg:sticky', false);
    $editResponse->assertSee('id="cert-student-filter"', false);

    // Malicious font_family CSS injection must be rejected
    $this->actingAs($teacher)->put(route('certificates.update', $template), [
        'title' => 'Edit Test',
        'subject_id' => $subject->id,
        'orientation' => 'landscape',
        'font_family' => "Cairo'; background:url(https://evil.test/x)",
        'name_x' => 50,
        'name_y' => 50,
        'name_font_size' => 32,
        'name_color' => '#14375c',
        'score_x' => 50,
        'score_y' => 65,
        'score_font_size' => 22,
        'score_color' => '#c9a24b',
        'date_x' => 50,
        'date_y' => 80,
        'date_font_size' => 16,
        'date_color' => '#334155',
        'date_format' => 'd / m / Y',
        'teacher_x' => 50,
        'teacher_y' => 85,
        'teacher_font_size' => 18,
        'teacher_color' => '#14375c',
    ])->assertSessionHasErrors(['font_family']);

    // issue() rejects > 500 student_ids
    $this->actingAs($teacher)->post(route('certificates.issue', $template), [
        'student_ids' => range(1, 501),
    ])->assertSessionHasErrors(['student_ids']);
});
