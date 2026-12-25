<?php

use App\Models\Assignment;
use App\Models\CertificateTemplate;
use App\Models\Material;
use App\Models\Plan;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Student;
use App\Models\StudentCertificate;
use App\Models\Subject;
use App\Models\Subscription;
use App\Models\User;
use App\Models\VideoView;
use Illuminate\Support\Facades\Cache;

beforeEach(function () {
    Cache::flush();
});

it('generates Arabic and English comprehensive PDF reports with real cached analytics', function () {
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
        'name' => 'Mr. Teacher User',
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

    $student1 = Student::create([
        'user_id' => $teacher->id,
        'full_name' => 'Global Name',
        'phone' => '01011111111',
        'parents_phone' => '01069486105',
    ]);

    $student2 = Student::create([
        'user_id' => $teacher->id,
        'full_name' => 'Top Student',
        'phone' => '01022222222',
    ]);

    $subject->students()->attach($student1->id, [
        'student_name' => 'Ibrahim Khaled Ahmed',
        'parents_phone' => '01069486105',
    ]);
    $subject->students()->attach($student2->id);

    $quiz = Quiz::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'Reproduction in Plants',
        'start_time' => now()->subDays(3),
        'end_time' => now()->subDay(),
        'duration_minutes' => 30,
        'is_active' => true,
        'total_score' => 15,
    ]);

    QuizAttempt::create([
        'quiz_id' => $quiz->id,
        'student_id' => $student1->id,
        'started_at' => now()->subDays(3),
        'submitted_at' => now()->subDays(3)->addMinutes(20),
        'score' => 9,
        'is_completed' => true,
        'status' => 'submitted',
    ]);

    QuizAttempt::create([
        'quiz_id' => $quiz->id,
        'student_id' => $student2->id,
        'started_at' => now()->subDays(3),
        'submitted_at' => now()->subDays(3)->addMinutes(15),
        'score' => 15,
        'is_completed' => true,
        'status' => 'submitted',
    ]);

    Assignment::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'Weekly Assignment 1',
        'start_time' => now()->subDays(3),
        'due_time' => now()->subDay(),
        'total_points' => 10,
        'is_active' => true,
    ]);

    $material = Material::create([
        'subject_id' => $subject->id,
        'name' => 'Lecture 1',
        'file_type' => 'video',
        'file_path' => 'https://example.com/l1',
        'is_active' => true,
    ]);

    VideoView::create([
        'material_id' => $material->id,
        'student_id' => $student1->id,
    ]);

    $template = CertificateTemplate::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'Unit Completion Certificate',
        'background_path' => 'certificates/bg.png',
    ]);

    StudentCertificate::create([
        'certificate_template_id' => $template->id,
        'teacher_id' => $teacher->id,
        'student_id' => $student1->id,
        'subject_id' => $subject->id,
        'title' => 'Plant Reproduction Test',
        'issued_code' => 'CERT-TEST1234',
        'issued_at' => now(),
    ]);

    // Test Arabic PDF
    $arResponse = $this->actingAs($teacher)
        ->get(route('subject.students.report-pdf', [$subject, $student1, 'lang' => 'ar']));
    $arResponse->assertOk();
    expect($arResponse->headers->get('content-type'))->toContain('application/pdf');
    expect(substr($arResponse->getContent(), 0, 4))->toBe('%PDF');

    // Benchmarks cached for 5 minutes
    expect(Cache::has("subject_report_benchmarks:{$subject->id}"))->toBeTrue();
    $cached = Cache::get("subject_report_benchmarks:{$subject->id}");
    expect($cached['class_avg_pct'])->toBe(80.0);
    expect($cached['highest_pct'])->toBe(100.0);
    expect($cached['per_quiz_avg'][$quiz->id])->toBe(12.0);

    // Test English PDF
    $enResponse = $this->actingAs($teacher)
        ->get(route('subject.students.report-pdf', [$subject, $student1, 'lang' => 'en']));
    $enResponse->assertOk();
    expect($enResponse->headers->get('content-type'))->toContain('application/pdf');
    expect(substr($enResponse->getContent(), 0, 4))->toBe('%PDF');

    // Check English rendered HTML contains dynamic values and warning banner
    $html = view('students.subject-report-pdf', [
        'subject' => $subject->load('teacher:id,name'),
        'student' => $student1,
        'displayName' => 'Ibrahim Khaled Ahmed',
        'displayParentsPhone' => '01069486105',
        'groupName' => null,
        'hasPaidThisMonth' => true,
        'quizzes' => collect([$quiz]),
        'attemptsByQuiz' => QuizAttempt::where('student_id', $student1->id)->get()->keyBy('quiz_id'),
        'submissions' => collect(),
        'allAssignments' => Assignment::where('subject_id', $subject->id)->get(),
        'submissionsByAssignment' => collect(),
        'unitEvaluations' => collect(),
        'certificates' => StudentCertificate::where('student_id', $student1->id)->get(),
        'avgQuizScore' => 9.0,
        'avgAssignmentScore' => null,
        'perQuizAvg' => [$quiz->id => 12.0],
        'classAvgPct' => 80,
        'highestPct' => 100,
        'studentRankPercentile' => 100,
        'studentRankPosition' => 2,
        'rankedCount' => 2,
        'totalActiveMaterials' => 1,
        'watchedMaterialsCount' => 1,
        'totalVideoViewsCount' => 1,
        'videoCoveragePct' => 100,
        'totalSessionsCount' => 0,
        'lang' => 'en',
    ])->render();

    expect($html)->toContain('Ibrahim Khaled Ahmed')
        ->toContain('01069486105')
        ->toContain('80%')
        ->toContain('100%')
        ->toContain('CERT-TEST1234')
        ->toContain('Failure to submit assignments');
});
