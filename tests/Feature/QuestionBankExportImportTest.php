<?php

use App\Models\Plan;
use App\Models\Question;
use App\Models\Subject;
use App\Models\Subscription;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;

uses(RefreshDatabase::class);

function makeSubscribedTeacher(string $email = 'teacher@example.com'): User
{
    $plan = Plan::create([
        'name' => 'Pro Plan',
        'description' => 'Pro plan',
        'max_students' => 100,
        'max_files' => 100,
        'storage_limit_mb' => 1024,
        'price' => 200,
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
        'amount' => 200,
        'started_at' => now()->subDay(),
        'ended_at' => now()->addMonth(),
    ]);

    return $teacher;
}

it('exports question bank PDF for teacher and student copies with unit filtering', function () {
    $teacher = makeSubscribedTeacher();
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'الرياضيات']);
    $unit = Unit::create(['subject_id' => $subject->id, 'name' => 'الوحدة الأولى', 'created_by' => $teacher->id]);

    $q1 = Question::create([
        'subject_id' => $subject->id,
        'unit_id' => $unit->id,
        'question_hash' => hash('sha256', 'q1'),
        'question_text' => 'ما هو ناتج 2 + 2؟',
        'points' => 2,
        'created_by' => $teacher->id,
    ]);
    $q1->answers()->createMany([
        ['answer_text' => '3', 'is_correct' => false],
        ['answer_text' => '4', 'is_correct' => true],
    ]);

    $teacherResponse = $this->actingAs($teacher)->get(route('question-bank.export-pdf', [
        'subject' => $subject->id,
        'unit_id' => $unit->id,
        'include_answers' => 1,
    ]));

    $teacherResponse->assertOk();
    expect($teacherResponse->headers->get('content-type'))->toContain('application/pdf');
    expect($teacherResponse->headers->get('content-disposition'))->toContain('_teacher_');

    $studentResponse = $this->actingAs($teacher)->get(route('question-bank.export-pdf', [
        'subject' => $subject->id,
        'include_answers' => 0,
    ]));

    $studentResponse->assertOk();
    expect($studentResponse->headers->get('content-type'))->toContain('application/pdf');
    expect($studentResponse->headers->get('content-disposition'))->toContain('_student_');
});

it('blocks another teacher from exporting a question bank PDF', function () {
    $owner = makeSubscribedTeacher('owner@example.com');
    $other = makeSubscribedTeacher('other@example.com');
    $subject = Subject::create(['user_id' => $owner->id, 'name' => 'Physics']);

    $this->actingAs($other)
        ->get(route('question-bank.export-pdf', $subject))
        ->assertForbidden();
});

it('downloads a ready-to-fill Word (.docx) template', function () {
    $teacher = makeSubscribedTeacher();
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'الأحياء']);

    $response = $this->actingAs($teacher)->get(route('question-bank.word-template', $subject));

    $response->assertOk();
    expect($response->headers->get('content-type'))
        ->toContain('application/vnd.openxmlformats-officedocument.wordprocessingml.document');
});

it('imports Word (.docx) questions accurately with mixed TextRun, unit, default points, and duplicate handling', function () {
    $teacher = makeSubscribedTeacher();
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'العلوم']);
    $unit = Unit::create(['subject_id' => $subject->id, 'name' => 'الطاقة', 'created_by' => $teacher->id]);

    $phpWord = new PhpWord();
    $section = $phpWord->addSection();

    // Mixed bold + normal TextRun (must remain ONE question!)
    $run = $section->addTextRun();
    $run->addText('س1: ما هو ', ['bold' => true]);
    $run->addText('رمز الماء الكيميائي؟');
    $section->addText('- CO2');
    $section->addText('- H2O (صح)');
    $section->addText('- O2');

    // Letter options with (correct)
    $section->addText('س2: ما هي وحدة قياس القوة؟');
    $section->addText('أ) الجول');
    $section->addText('ب) النيوتن (correct)');
    $section->addText('ج) الواط');

    // Incomplete question (only 1 answer) -> must be skipped
    $section->addText('س3: سؤال غير مكتمل؟');
    $section->addText('- اختيار واحد فقط');

    // Question with trailing * marker
    $section->addText('Q4: What is 3 x 3?');
    $section->addText('a) 6');
    $section->addText('b) 9 *');

    $tmpPath = tempnam(sys_get_temp_dir(), 'test_import_') . '.docx';
    IOFactory::createWriter($phpWord, 'Word2007')->save($tmpPath);

    $upload = new UploadedFile(
        $tmpPath,
        'questions.docx',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        null,
        true
    );

    $response = $this->actingAs($teacher)->post(route('question-bank.import-word', $subject), [
        'word_file' => $upload,
        'unit_id' => $unit->id,
        'default_points' => 2.5,
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    $questions = Question::where('subject_id', $subject->id)->with('answers')->orderBy('id')->get();
    expect($questions)->toHaveCount(3);

    expect($questions[0]->question_text)->toBe('ما هو رمز الماء الكيميائي؟');
    expect($questions[0]->unit_id)->toBe($unit->id);
    expect((float) $questions[0]->points)->toBe(2.5);
    expect($questions[0]->answers)->toHaveCount(3);
    expect($questions[0]->answers->firstWhere('answer_text', 'H2O')->is_correct)->toBeTrue();

    expect($questions[1]->question_text)->toBe('ما هي وحدة قياس القوة؟');
    expect($questions[1]->answers->firstWhere('answer_text', 'النيوتن')->is_correct)->toBeTrue();

    expect($questions[2]->question_text)->toBe('What is 3 x 3?');
    expect($questions[2]->answers->firstWhere('answer_text', '9')->is_correct)->toBeTrue();

    // Importing same file again should skip duplicates cleanly
    $upload2 = new UploadedFile(
        $tmpPath,
        'questions.docx',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        null,
        true
    );

    $this->actingAs($teacher)->post(route('question-bank.import-word', $subject), [
        'word_file' => $upload2,
        'unit_id' => $unit->id,
    ])->assertRedirect()->assertSessionHas('error');

    expect(Question::where('subject_id', $subject->id)->count())->toBe(3);

    @unlink($tmpPath);
});

it('prevents assigning imported questions to another teacher unit (IDOR)', function () {
    $owner = makeSubscribedTeacher('t1@example.com');
    $other = makeSubscribedTeacher('t2@example.com');
    $subject = Subject::create(['user_id' => $owner->id, 'name' => 'Math']);
    $otherSubject = Subject::create(['user_id' => $other->id, 'name' => 'History']);
    $foreignUnit = Unit::create(['subject_id' => $otherSubject->id, 'name' => 'Foreign Unit', 'created_by' => $other->id]);

    $phpWord = new PhpWord();
    $section = $phpWord->addSection();
    $section->addText('Question 1?');
    $section->addText('- A (correct)');
    $section->addText('- B');
    $tmpPath = tempnam(sys_get_temp_dir(), 'test_idor_') . '.docx';
    IOFactory::createWriter($phpWord, 'Word2007')->save($tmpPath);

    $upload = new UploadedFile(
        $tmpPath,
        'questions.docx',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        null,
        true
    );

    $this->actingAs($owner)->post(route('question-bank.import-word', $subject), [
        'word_file' => $upload,
        'unit_id' => $foreignUnit->id,
    ])->assertSessionHasErrors('unit_id');

    @unlink($tmpPath);
});
