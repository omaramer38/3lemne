<?php

use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizOption;
use App\Models\QuizQuestion;
use App\Models\QuizResponse;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    app()->setLocale('ar');
});

it('forbids non-admin users from accessing quiz details and analysis', function () {
    $teacher = User::factory()->create(['role' => 'teacher']);
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'أحياء']);
    $quiz = Quiz::create([
        'subject_id' => $subject->id,
        'user_id' => $teacher->id,
        'title' => 'اختبار محمي',
        'start_time' => now()->subHour(),
        'end_time' => now()->addHour(),
        'duration_minutes' => 30,
        'is_active' => true,
        'total_score' => 10,
    ]);

    $this->actingAs($teacher)
        ->get(route('admin.platform.quizzes.show', $quiz))
        ->assertForbidden();

    $this->actingAs($teacher)
        ->get(route('admin.platform.quizzes.analysis', $quiz))
        ->assertForbidden();
});

it('uses total_score instead of question count, excludes absent from stats, filters properly, and avoids loading responses into RAM', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $teacher = User::factory()->create(['role' => 'teacher', 'name' => 'أستاذ أحياء']);
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'أحياء']);

    $quiz = Quiz::create([
        'subject_id' => $subject->id,
        'user_id' => $teacher->id,
        'title' => 'التكاثر في النباتات',
        'start_time' => now()->subHour(),
        'end_time' => now()->addHour(),
        'duration_minutes' => 30,
        'is_active' => true,
        'total_score' => 10,
    ]);

    // Only 5 questions worth 2 points each => total_score = 10 (must display / 10, NOT / 5!)
    for ($i = 1; $i <= 5; $i++) {
        QuizQuestion::create([
            'quiz_id' => $quiz->id,
            'question_text' => "سؤال {$i}",
            'question_order' => $i,
            'points' => 2,
        ]);
    }

    $student1 = Student::create(['user_id' => $teacher->id, 'full_name' => 'إبراهيم خالد', 'phone' => '01010147852']);
    $student2 = Student::create(['user_id' => $teacher->id, 'full_name' => 'محمود أحمد', 'phone' => '01012345678']);
    $student3 = Student::create(['user_id' => $teacher->id, 'full_name' => 'طالب غائب', 'phone' => '01099999999']);

    // Submitted attempt: 9 / 10
    QuizAttempt::create([
        'quiz_id' => $quiz->id,
        'student_id' => $student1->id,
        'started_at' => now()->subMinutes(20),
        'is_completed' => true,
        'status' => 'submitted',
        'score' => 9,
    ]);

    // Submitted attempt: 6 / 10
    QuizAttempt::create([
        'quiz_id' => $quiz->id,
        'student_id' => $student2->id,
        'started_at' => now()->subMinutes(15),
        'is_completed' => true,
        'status' => 'submitted',
        'score' => 6,
    ]);

    // Absent attempt (must NOT pollute total, completed, unique_students, or avg_score!)
    QuizAttempt::create([
        'quiz_id' => $quiz->id,
        'student_id' => $student3->id,
        'started_at' => now()->subMinutes(30),
        'is_completed' => true,
        'status' => 'absent',
        'score' => 0,
    ]);

    // Live attempt within duration
    QuizAttempt::create([
        'quiz_id' => $quiz->id,
        'student_id' => $student1->id,
        'started_at' => now()->subMinutes(5),
        'is_completed' => false,
        'status' => 'started',
    ]);

    DB::flushQueryLog();
    DB::enableQueryLog();

    $response = $this->actingAs($admin)
        ->get(route('admin.platform.quizzes.show', $quiz));

    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    $response->assertOk()
        ->assertSee('/ 10')
        ->assertDontSee('/ 5')
        ->assertSee('7.5')
        ->assertSee('تم التسليم')
        ->assertSee('قيد الحل')
        ->assertSee('محاولة')
        ->assertDontSee('onsubmit="return confirm(');

    $stats = $response->viewData('stats');
    expect($stats['total'])->toBe(3); // 2 submitted + 1 live (absent excluded)
    expect($stats['unique_students'])->toBe(2); // student1 took 2 attempts, student2 took 1
    expect($stats['completed'])->toBe(2);
    expect($stats['absent_count'])->toBe(1);
    expect($stats['live_now'])->toBe(1);
    expect($stats['avg_score'])->toBe(7.5); // (9 + 6) / 2, absent NOT included!

    // Ensure quiz_responses table is NOT touched at all on quizDetails!
    $responsesQueries = collect($queries)->filter(fn ($q) => str_contains($q['query'], 'quiz_responses'));
    expect($responsesQueries)->toHaveCount(0);

    // Server-side search by phone
    $this->actingAs($admin)
        ->get(route('admin.platform.quizzes.show', ['quiz' => $quiz, 'search' => '01012345']))
        ->assertOk()
        ->assertSee('محمود أحمد')
        ->assertDontSee('إبراهيم خالد');

    // Status filter
    $this->actingAs($admin)
        ->get(route('admin.platform.quizzes.show', ['quiz' => $quiz, 'status' => 'absent']))
        ->assertOk()
        ->assertSee('طالب غائب')
        ->assertDontSee('محمود أحمد');
});

it('aggregates quizAnalysis counts in SQL without loading QuizResponse models into memory', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $teacher = User::factory()->create(['role' => 'teacher']);
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'كيمياء']);

    $quiz = Quiz::create([
        'subject_id' => $subject->id,
        'user_id' => $teacher->id,
        'title' => 'تحليل كيمياء',
        'start_time' => now()->subHour(),
        'end_time' => now()->addHour(),
        'duration_minutes' => 30,
        'is_active' => true,
        'total_score' => 5,
    ]);

    $question = QuizQuestion::create([
        'quiz_id' => $quiz->id,
        'question_text' => 'سؤال تجريبي',
        'question_order' => 1,
        'points' => 5,
    ]);

    $optCorrect = QuizOption::create(['quiz_question_id' => $question->id, 'option_text' => 'صح', 'is_correct' => true]);
    $optWrong = QuizOption::create(['quiz_question_id' => $question->id, 'option_text' => 'خطأ', 'is_correct' => false]);

    $student1 = Student::create(['user_id' => $teacher->id, 'full_name' => 'طالب 1', 'phone' => '01000001111']);
    $student2 = Student::create(['user_id' => $teacher->id, 'full_name' => 'طالب 2', 'phone' => '01000002222']);
    $student3 = Student::create(['user_id' => $teacher->id, 'full_name' => 'طالب غائب', 'phone' => '01000003333']);

    $attempt1 = QuizAttempt::create(['quiz_id' => $quiz->id, 'student_id' => $student1->id, 'started_at' => now()->subMinutes(10), 'is_completed' => true, 'status' => 'submitted']);
    $attempt2 = QuizAttempt::create(['quiz_id' => $quiz->id, 'student_id' => $student2->id, 'started_at' => now()->subMinutes(8), 'is_completed' => true, 'status' => 'submitted']);
    $absentAttempt = QuizAttempt::create(['quiz_id' => $quiz->id, 'student_id' => $student3->id, 'started_at' => now()->subMinutes(20), 'is_completed' => true, 'status' => 'absent']);

    QuizResponse::create(['quiz_attempt_id' => $attempt1->id, 'quiz_question_id' => $question->id, 'quiz_option_id' => $optCorrect->id]);
    QuizResponse::create(['quiz_attempt_id' => $attempt2->id, 'quiz_question_id' => $question->id, 'quiz_option_id' => $optWrong->id]);
    QuizResponse::create(['quiz_attempt_id' => $absentAttempt->id, 'quiz_question_id' => $question->id, 'quiz_option_id' => $optWrong->id]);

    $response = $this->actingAs($admin)
        ->get(route('admin.platform.quizzes.analysis', $quiz))
        ->assertOk();

    expect($response->viewData('totalParticipants'))->toBe(2);
    $qData = $response->viewData('questionsData')->first();
    expect($qData->total_responses)->toBe(2);
    expect($qData->correct_count)->toBe(1);
    expect($qData->incorrect_count)->toBe(1);
});

it('handles essay text responses, multi-select exact matching, and null pending score display', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $teacher = User::factory()->create(['role' => 'teacher']);
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'فيزياء']);

    $quiz = Quiz::create([
        'subject_id' => $subject->id,
        'user_id' => $teacher->id,
        'title' => 'اختبار شامل',
        'start_time' => now()->subHour(),
        'end_time' => now()->addHour(),
        'duration_minutes' => 30,
        'is_active' => true,
        'total_score' => 10,
    ]);

    // Multi-select question with 2 correct options
    $msQuestion = QuizQuestion::create([
        'quiz_id' => $quiz->id,
        'question_text' => 'اختر إجابتين صحيحتين',
        'question_order' => 1,
        'type' => 'multiple_choice',
        'points' => 5,
    ]);
    $opt1 = QuizOption::create(['quiz_question_id' => $msQuestion->id, 'option_text' => 'أ', 'is_correct' => true]);
    $opt2 = QuizOption::create(['quiz_question_id' => $msQuestion->id, 'option_text' => 'ب', 'is_correct' => true]);
    $opt3 = QuizOption::create(['quiz_question_id' => $msQuestion->id, 'option_text' => 'ج', 'is_correct' => false]);

    // Essay question
    $essayQuestion = QuizQuestion::create([
        'quiz_id' => $quiz->id,
        'question_text' => 'اشرح قانون نيوتن',
        'question_order' => 2,
        'type' => 'essay',
        'points' => 5,
    ]);

    $s1 = Student::create(['user_id' => $teacher->id, 'full_name' => 'طالب متفوق', 'phone' => '01000010001']);
    $s2 = Student::create(['user_id' => $teacher->id, 'full_name' => 'طالب جزئي', 'phone' => '01000010002']);
    $s3 = Student::create(['user_id' => $teacher->id, 'full_name' => 'طالب درجة جزئية', 'phone' => '01000010003']);
    $s4 = Student::create(['user_id' => $teacher->id, 'full_name' => 'طالب صفر', 'phone' => '01000010004']);

    $a1 = QuizAttempt::create(['quiz_id' => $quiz->id, 'student_id' => $s1->id, 'started_at' => now()->subMinutes(15), 'is_completed' => true, 'status' => 'submitted', 'score' => 9.5]);
    $a2 = QuizAttempt::create(['quiz_id' => $quiz->id, 'student_id' => $s2->id, 'started_at' => now()->subMinutes(10), 'is_completed' => true, 'status' => 'submitted', 'score' => null]);
    $a3 = QuizAttempt::create(['quiz_id' => $quiz->id, 'student_id' => $s3->id, 'started_at' => now()->subMinutes(9), 'is_completed' => true, 'status' => 'submitted', 'score' => null]);
    $a4 = QuizAttempt::create(['quiz_id' => $quiz->id, 'student_id' => $s4->id, 'started_at' => now()->subMinutes(8), 'is_completed' => true, 'status' => 'submitted', 'score' => null]);

    // Student 1: multi-select exact match (correct) + essay full score (correct)
    QuizResponse::create(['quiz_attempt_id' => $a1->id, 'quiz_question_id' => $msQuestion->id, 'quiz_option_id' => $opt1->id]);
    QuizResponse::create(['quiz_attempt_id' => $a1->id, 'quiz_question_id' => $msQuestion->id, 'quiz_option_id' => $opt2->id]);
    QuizResponse::create(['quiz_attempt_id' => $a1->id, 'quiz_question_id' => $essayQuestion->id, 'text_response' => 'إجابة كاملة', 'score' => 5]);

    // Student 2: multi-select wrong set (incorrect) + essay ungraded (pending)
    QuizResponse::create(['quiz_attempt_id' => $a2->id, 'quiz_question_id' => $msQuestion->id, 'quiz_option_id' => $opt1->id]);
    QuizResponse::create(['quiz_attempt_id' => $a2->id, 'quiz_question_id' => $msQuestion->id, 'quiz_option_id' => $opt3->id]);
    QuizResponse::create(['quiz_attempt_id' => $a2->id, 'quiz_question_id' => $essayQuestion->id, 'text_response' => 'إجابة غير مصححة', 'score' => null]);

    // Student 3: essay partial credit (0 < score < points)
    QuizResponse::create(['quiz_attempt_id' => $a3->id, 'quiz_question_id' => $essayQuestion->id, 'text_response' => 'إجابة جزئية', 'score' => 3]);

    // Student 4: essay graded zero (incorrect)
    QuizResponse::create(['quiz_attempt_id' => $a4->id, 'quiz_question_id' => $essayQuestion->id, 'text_response' => 'إجابة خاطئة', 'score' => 0]);

    // Details page must show قيد التصحيح for null score instead of 0.00
    $this->actingAs($admin)
        ->get(route('admin.platform.quizzes.show', $quiz))
        ->assertOk()
        ->assertSee('قيد التصحيح')
        ->assertDontSee('0.00');

    // Analysis page must accurately count multi-select (pure SQL) & all 4 essay buckets
    $analysisResponse = $this->actingAs($admin)
        ->get(route('admin.platform.quizzes.analysis', $quiz))
        ->assertOk();

    $questionsData = $analysisResponse->viewData('questionsData')->keyBy('id');

    expect($questionsData->get($msQuestion->id)->total_responses)->toBe(2);
    expect($questionsData->get($msQuestion->id)->correct_count)->toBe(1);
    expect($questionsData->get($msQuestion->id)->incorrect_count)->toBe(1);

    $essayData = $questionsData->get($essayQuestion->id);
    expect($essayData->total_responses)->toBe(4);
    expect($essayData->correct_count)->toBe(1);
    expect($essayData->partial_count)->toBe(1);
    expect($essayData->incorrect_count)->toBe(1);
    expect($essayData->pending_count)->toBe(1);
});

it('returns null avg_score and renders dash when all completed attempts have null score', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $teacher = User::factory()->create(['role' => 'teacher']);
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'تاريخ']);
    $student = Student::create(['user_id' => $teacher->id, 'full_name' => 'طالب مقالي', 'phone' => '01000099999']);

    $quiz = Quiz::create([
        'subject_id' => $subject->id,
        'user_id' => $teacher->id,
        'title' => 'مقال تاريخي',
        'start_time' => now()->subHour(),
        'end_time' => now()->addHour(),
        'duration_minutes' => 30,
        'is_active' => true,
        'total_score' => 10,
    ]);

    QuizAttempt::create([
        'quiz_id' => $quiz->id,
        'student_id' => $student->id,
        'started_at' => now()->subMinutes(10),
        'is_completed' => true,
        'status' => 'submitted',
        'score' => null,
    ]);

    $response = $this->actingAs($admin)
        ->get(route('admin.platform.quizzes.show', $quiz))
        ->assertOk()
        ->assertSee('قيد التصحيح');

    expect($response->viewData('stats')['avg_score'])->toBeNull();
});
