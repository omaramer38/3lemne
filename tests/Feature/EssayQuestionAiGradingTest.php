<?php

use App\Jobs\GradeEssayQuestionsJob;
use App\Models\Plan;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Models\QuizResponse;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Subscription;
use App\Models\User;
use App\Services\LlmGradingService;
use Illuminate\Support\Facades\Queue;

function createTeacherWithSubject(): array
{
    $plan = Plan::create([
        'name' => 'Pro Plan',
        'price' => 200,
        'max_students' => 100,
        'storage_limit_mb' => 100,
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
        'reference' => (string) \Illuminate\Support\Str::uuid(),
        'amount' => 200,
        'status' => 'paid',
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addMonth(),
    ]);

    $subject = Subject::create([
        'user_id' => $teacher->id,
        'name' => 'Physics Subject',
    ]);

    return [$teacher, $subject];
}

test('teacher can create quiz with essay question and model answer', function () {
    [$teacher, $subject] = createTeacherWithSubject();

    $this->actingAs($teacher);

    $payload = [
        'title' => 'Physics Midterm Quiz',
        'description' => 'Test Quiz',
        'start_time' => now()->addHour()->format('Y-m-d\TH:i'),
        'end_time' => now()->addHours(2)->format('Y-m-d\TH:i'),
        'duration_minutes' => 60,
        'questions' => [
            [
                'type' => 'multiple_choice',
                'text' => 'ما هي وحدة قياس القوة؟',
                'points' => 5,
                'options' => [
                    ['text' => 'نيوتن'],
                    ['text' => 'جول'],
                ],
                'correct_option' => 0,
            ],
            [
                'type' => 'essay',
                'text' => 'اشرح قانون نيوتن الأول في الحركة باختصار؟',
                'points' => 10,
                'model_answer' => 'ينص قانون نيوتن الأول على أن الجسم الساكن يظل ساكناً، والجسم المتحرك يستمر في حركته بسرعة ثابتة في خط مستقيم ما لم تؤثر عليه قوة خارجية محصلة تغير من حالته.',
            ],
        ],
    ];

    $response = $this->post(route('quizzes.store', $subject), $payload);
    $response->assertSessionHasNoErrors();

    $quiz = Quiz::where('title', 'Physics Midterm Quiz')->first();
    expect($quiz)->not->toBeNull();
    expect($quiz->questions()->count())->toBe(2);

    $mcq = $quiz->questions()->where('type', 'multiple_choice')->first();
    expect($mcq)->not->toBeNull();
    expect($mcq->options()->count())->toBe(2);

    $essay = $quiz->questions()->where('type', 'essay')->first();
    expect($essay)->not->toBeNull();
    expect($essay->model_answer)->toContain('ينص قانون نيوتن الأول');
    expect((float) $quiz->total_score)->toBe(15.0);
});

test('student submits essay response and job grades it asynchronously', function () {
    Queue::fake([GradeEssayQuestionsJob::class]);

    [$teacher, $subject] = createTeacherWithSubject();

    $student = Student::create([
        'user_id' => $teacher->id,
        'full_name' => 'Ahmed Ali',
        'phone' => '01011112222',
    ]);

    $quiz = Quiz::create([
        'subject_id' => $subject->id,
        'user_id' => $teacher->id,
        'title' => 'Essay Quiz',
        'start_time' => now()->subMinutes(10),
        'end_time' => now()->addHour(),
        'duration_minutes' => 45,
        'is_active' => true,
        'total_score' => 15,
        'public_token' => (string) \Illuminate\Support\Str::random(32),
    ]);

    $mcq = QuizQuestion::create([
        'quiz_id' => $quiz->id,
        'question_text' => '1 + 1 = ?',
        'type' => 'multiple_choice',
        'points' => 5,
        'question_order' => 0,
    ]);
    $optCorrect = $mcq->options()->create(['option_text' => '2', 'is_correct' => true, 'option_order' => 0]);
    $mcq->options()->create(['option_text' => '3', 'is_correct' => false, 'option_order' => 1]);

    $essay = QuizQuestion::create([
        'quiz_id' => $quiz->id,
        'question_text' => 'عرف ظاهرة الاحتباس الحراري وما هي أسبابها؟',
        'type' => 'essay',
        'model_answer' => 'الاحتباس الحراري هو زيادة درجة حرارة الغلاف الجوي للأرض نتيجة تراكم الغازات الدفيئة مثل ثاني أكسيد الكربون بسبب النشاط الصناعي وحرق الوقود الأحفوري.',
        'points' => 10,
        'question_order' => 1,
    ]);

    $attempt = QuizAttempt::create([
        'quiz_id' => $quiz->id,
        'student_id' => $student->id,
        'started_at' => now()->subMinutes(5),
        'status' => 'started',
        'access_token' => (string) \Illuminate\Support\Str::random(32),
    ]);

    // Submit via public quiz submit endpoint
    $submitPayload = [
        'responses' => [
            $mcq->id => $optCorrect->id,
        ],
        'text_responses' => [
            $essay->id => 'ظاهرة الاحتباس الحراري هي ارتفاع درجة حرارة كوكب الأرض بسبب انبعاثات الغازات الدفيئة والوقود الأحفوري وثاني أكسيد الكربون من المصانع.',
        ],
    ];

    $response = $this->post(route('public.quizzes.submit', [
        'token' => $quiz->public_token,
        'attemptToken' => $attempt->access_token,
    ]), $submitPayload);

    $response->assertRedirect();

    // Verify job was queued
    Queue::assertPushed(GradeEssayQuestionsJob::class);

    $attempt->refresh();
    expect($attempt->is_completed)->toBeTrue();
    expect($attempt->essay_grading_status)->toBe('pending');

    // Run the job synchronously to grade
    $job = new GradeEssayQuestionsJob($attempt);
    $job->handle(app(LlmGradingService::class));

    $attempt->refresh();
    expect($attempt->essay_grading_status)->toBe('completed');

    $essayResp = $attempt->responses()->where('quiz_question_id', $essay->id)->first();
    expect($essayResp)->not->toBeNull();
    expect((float) $essayResp->score)->toBeGreaterThan(5.0); // Got high semantic match
    expect($essayResp->ai_feedback)->not->toBeEmpty();
    expect((float) $attempt->score)->toBe((float) (5.0 + $essayResp->score));
});

test('teacher can manually override essay question grade and feedback', function () {
    [$teacher, $subject] = createTeacherWithSubject();

    $student = Student::create([
        'user_id' => $teacher->id,
        'full_name' => 'Mariam',
        'phone' => '01022223333',
    ]);

    $quiz = Quiz::create([
        'subject_id' => $subject->id,
        'user_id' => $teacher->id,
        'title' => 'Override Quiz',
        'start_time' => now()->subMinutes(10),
        'end_time' => now()->addHour(),
        'duration_minutes' => 30,
        'total_score' => 10,
    ]);

    $essayQuestion = QuizQuestion::create([
        'quiz_id' => $quiz->id,
        'question_text' => 'ما هي عاصمة مصر؟',
        'type' => 'essay',
        'model_answer' => 'القاهرة',
        'points' => 10,
        'question_order' => 0,
    ]);

    $attempt = QuizAttempt::create([
        'quiz_id' => $quiz->id,
        'student_id' => $student->id,
        'started_at' => now()->subMinutes(10),
        'submitted_at' => now()->subMinutes(2),
        'is_completed' => true,
        'status' => 'submitted',
        'score' => 8,
        'essay_grading_status' => 'completed',
    ]);

    $response = QuizResponse::create([
        'quiz_attempt_id' => $attempt->id,
        'quiz_question_id' => $essayQuestion->id,
        'text_response' => 'مدينة القاهرة',
        'score' => 8,
        'ai_feedback' => 'إجابة ممتازة لكن لم يتم ذكر تفاصيل إضافية.',
        'is_manually_graded' => false,
    ]);

    $this->actingAs($teacher);

    $overridePayload = [
        'score' => 10,
        'ai_feedback' => 'تم منح الدرجة كاملة بناء على مراجعة المعلم الشخصية.',
    ];

    $res = $this->post(route('quizzes.attempts.responses.override', [
        'subject' => $subject->id,
        'quiz' => $quiz->id,
        'attempt' => $attempt->id,
        'response' => $response->id,
    ]), $overridePayload);

    $res->assertSessionHas('success');

    $response->refresh();
    expect((float) $response->score)->toBe(10.0);
    expect($response->is_manually_graded)->toBeTrue();
    expect($response->ai_feedback)->toBe('تم منح الدرجة كاملة بناء على مراجعة المعلم الشخصية.');

    $attempt->refresh();
    expect((float) $attempt->score)->toBe(10.0);
});

test('free semantic grading engine provides accurate scoring and constructive feedback', function () {
    $service = new LlmGradingService();

    $questionText = 'اشرح آلية حدوث الدورة الدموية الكبرى في جسم الإنسان؟';
    $modelAnswer = 'تحدث الدورة الدموية الكبرى عن طريق ضخ الدم المؤكسج من البطين الأيسر عبر الشريان الأورطي إلى جميع أجزاء الجسم، ثم يعود الدم غير المؤكسج عبر الوريدين الأجوفين إلى الأذين الأيمن.';
    
    // Test strong answer
    $goodStudentAnswer = 'يتم ضخ الدم المؤكسج من البطين الأيسر إلى جميع أنحاء الجسم عبر الشريان الأبهر أو الأورطي، ويعود الدم المحمل بثاني أكسيد الكربون عبر الأوردة الجوفاء إلى الأذين الأيمن.';
    $resultGood = $service->gradeWithFreeSemanticEngine($questionText, $modelAnswer, $goodStudentAnswer, 10);

    expect((float) $resultGood['score'])->toBeGreaterThanOrEqual(7.0);
    expect($resultGood['feedback'])->not->toBeEmpty();

    // Test irrelevant/empty answer
    $badStudentAnswer = 'أنا لا أعرف الإجابة وسأحاول في المرة القادمة إن شاء الله';
    $resultBad = $service->gradeWithFreeSemanticEngine($questionText, $modelAnswer, $badStudentAnswer, 10);

    expect((float) $resultBad['score'])->toBeLessThan(4.0);

    // Test conceptual match without requiring question repetition or verbatim text
    $historyQuestion = 'من هو قائد الحمله الفرنسيه علي مصر و ما اسباب الحمله الفرنسيه';
    $historyModel = "القائد هو نابليون\nالاسباب ضعف الحكام\nو قلة الوعي المصري";
    $historyStudent = 'نابليون ضعف الحكام و قلة الوعي';
    $resultHistory = $service->gradeWithFreeSemanticEngine($historyQuestion, $historyModel, $historyStudent, 1.0);

    expect((float) $resultHistory['score'])->toBe(1.0);
    expect($resultHistory['feedback'])->toContain('إجابة ممتازة');
});

test('quiz creation returns validation errors and preserves old input when required fields are missing', function () {
    [$teacher, $subject] = createTeacherWithSubject();

    $this->actingAs($teacher);

    // Send empty payload
    $response = $this->post(route('quizzes.store', $subject), [
        'title' => '',
        'start_time' => '',
        'end_time' => '',
        'duration_minutes' => '',
    ]);

    $response->assertSessionHasErrors(['title', 'start_time', 'end_time', 'duration_minutes', 'questions']);
});

test('quiz creation succeeds with mixed essay and mcq questions', function () {
    [$teacher, $subject] = createTeacherWithSubject();

    $this->actingAs($teacher);

    $payload = [
        'title' => 'Biology Midterm',
        'start_time' => now()->addHour()->format('Y-m-d\TH:i'),
        'end_time' => now()->addHours(2)->format('Y-m-d\TH:i'),
        'duration_minutes' => 60,
        'questions' => [
            [
                'type' => 'essay',
                'text' => 'ما هي وظيفة الميتوكوندريا في الخلية؟',
                'points' => 5,
                'model_answer' => 'إنتاج الطاقة في صورة ATP عبر التنفس الخلوي.',
            ],
            [
                'type' => 'multiple_choice',
                'text' => 'أي مما يلي يعتبر عضية إنتاج البروتين؟',
                'points' => 5,
                'correct_option' => '0',
                'options' => [
                    ['text' => 'الريبوسوم'],
                    ['text' => 'جهاز جولجي'],
                ],
            ],
        ],
    ];

    $response = $this->post(route('quizzes.store', $subject), $payload);
    $response->assertSessionHasNoErrors();
    $response->assertRedirect();

    $this->assertDatabaseHas('quizzes', [
        'title' => 'Biology Midterm',
        'subject_id' => $subject->id,
        'user_id' => $teacher->id,
    ]);

    $this->assertDatabaseHas('quiz_questions', [
        'type' => 'essay',
        'question_text' => 'ما هي وظيفة الميتوكوندريا في الخلية؟',
        'model_answer' => 'إنتاج الطاقة في صورة ATP عبر التنفس الخلوي.',
    ]);

    $this->assertDatabaseHas('quiz_questions', [
        'type' => 'multiple_choice',
        'question_text' => 'أي مما يلي يعتبر عضية إنتاج البروتين؟',
    ]);
});
