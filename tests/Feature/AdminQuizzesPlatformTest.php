<?php

use App\Models\Group;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizOption;
use App\Models\QuizQuestion;
use App\Models\QuizResponse;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Cache::flush();
    app()->setLocale('ar');
});

it('forbids non-admin users from accessing admin quizzes page and teacher search endpoint', function () {
    $teacher = User::factory()->create(['role' => 'teacher']);

    $this->actingAs($teacher)
        ->get(route('admin.platform.quizzes'))
        ->assertForbidden();

    $this->actingAs($teacher)
        ->getJson(route('admin.platform.quizzes.teachers-search', ['q' => 'أحمد']))
        ->assertForbidden();
});

it('validates search, teacher_id, status, date_filter, and sort query parameters', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->from(route('admin.platform.quizzes'))
        ->get(route('admin.platform.quizzes', ['search' => str_repeat('a', 256)]))
        ->assertRedirect(route('admin.platform.quizzes'))
        ->assertSessionHasErrors('search');

    $this->actingAs($admin)
        ->from(route('admin.platform.quizzes'))
        ->get(route('admin.platform.quizzes', ['status' => 'random']))
        ->assertRedirect(route('admin.platform.quizzes'))
        ->assertSessionHasErrors('status');

    $this->actingAs($admin)
        ->from(route('admin.platform.quizzes'))
        ->get(route('admin.platform.quizzes', ['date_filter' => 'invalid']))
        ->assertRedirect(route('admin.platform.quizzes'))
        ->assertSessionHasErrors('date_filter');

    $this->actingAs($admin)
        ->from(route('admin.platform.quizzes'))
        ->get(route('admin.platform.quizzes', ['sort' => 'bad_sort']))
        ->assertRedirect(route('admin.platform.quizzes'))
        ->assertSessionHasErrors('sort');

    $this->actingAs($admin)
        ->from(route('admin.platform.quizzes'))
        ->get(route('admin.platform.quizzes', ['teacher_id' => $admin->id]))
        ->assertRedirect(route('admin.platform.quizzes'))
        ->assertSessionHasErrors('teacher_id');
});

it('provides scalable teacher search endpoint capped at 15 results without emails', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    for ($i = 1; $i <= 20; $i++) {
        User::factory()->create([
            'role' => 'teacher',
            'name' => sprintf('مدرس %02d', $i),
        ]);
    }

    $response = $this->actingAs($admin)
        ->getJson(route('admin.platform.quizzes.teachers-search', ['q' => 'مدرس']))
        ->assertOk();

    $data = $response->json('data');
    expect($data)->toBeArray()->toHaveCount(15);
    expect($data[0])->toHaveKeys(['id', 'name']);
    expect($data[0])->not->toHaveKey('email');

    $this->actingAs($admin)
        ->getJson(route('admin.platform.quizzes.teachers-search', ['q' => str_repeat('x', 101)]))
        ->assertUnprocessable();
});

it('excludes absent attempts from engagement, respects group_quiz schedule overrides, and avoids N+1', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $teacherA = User::factory()->create(['role' => 'teacher', 'name' => 'أحمد علي']);
    $teacherB = User::factory()->create(['role' => 'teacher', 'name' => 'سارة حسن']);

    $subjectA = Subject::create(['user_id' => $teacherA->id, 'name' => 'أحياء']);
    $subjectB = Subject::create(['user_id' => $teacherB->id, 'name' => 'كيمياء']);

    $student1 = Student::create(['user_id' => $teacherA->id, 'full_name' => 'طالب 1', 'phone' => '01000000001']);
    $student2 = Student::create(['user_id' => $teacherA->id, 'full_name' => 'طالب 2', 'phone' => '01000000002']);
    $student3 = Student::create(['user_id' => $teacherA->id, 'full_name' => 'طالب 3', 'phone' => '01000000003']);

    // Base schedule is ended, BUT group_quiz override makes it LIVE NOW!
    $groupOverrideQuiz = Quiz::create([
        'subject_id' => $subjectA->id,
        'user_id' => $teacherA->id,
        'title' => 'التكاثر في النباتات',
        'start_time' => now()->subDays(5),
        'end_time' => now()->subDays(4),
        'duration_minutes' => 30,
        'is_active' => true,
        'total_score' => 10,
    ]);

    $group = Group::create([
        'subject_id' => $subjectA->id,
        'name' => 'مجموعة السبت',
    ]);

    $groupOverrideQuiz->groups()->attach($group->id, [
        'start_time' => now()->subHour(),
        'end_time' => now()->addHour(),
    ]);

    // 1 submitted + 1 started (live) + 1 absent => Engagement MUST be 2, live_attempts_count MUST be 1
    QuizAttempt::create([
        'quiz_id' => $groupOverrideQuiz->id,
        'student_id' => $student1->id,
        'started_at' => now()->subMinutes(20),
        'is_completed' => true,
        'status' => 'submitted',
    ]);
    QuizAttempt::create([
        'quiz_id' => $groupOverrideQuiz->id,
        'student_id' => $student2->id,
        'started_at' => now()->subMinutes(5),
        'is_completed' => false,
        'status' => 'started',
    ]);
    QuizAttempt::create([
        'quiz_id' => $groupOverrideQuiz->id,
        'student_id' => $student3->id,
        'started_at' => now()->subDay(),
        'is_completed' => true,
        'status' => 'absent',
    ]);

    // Inactive ended quiz for teacher B
    Quiz::create([
        'subject_id' => $subjectB->id,
        'user_id' => $teacherB->id,
        'title' => 'الكيمياء العضوية',
        'start_time' => now()->subDays(2),
        'end_time' => now()->subDay(),
        'duration_minutes' => 30,
        'is_active' => false,
        'total_score' => 10,
    ]);

    // Expired started attempt MUST NOT count as live_attempts_count
    $student4 = Student::create(['user_id' => $teacherA->id, 'full_name' => 'طالب 4', 'phone' => '01000000004']);
    QuizAttempt::create([
        'quiz_id' => $groupOverrideQuiz->id,
        'student_id' => $student4->id,
        'started_at' => now()->subMinutes(60), // duration is 30 min => expired!
        'is_completed' => false,
        'status' => 'started',
    ]);

    // Quiz with LIVE base schedule BUT ENDED group_quiz override => MUST NOT count as Live Now!
    $baseLiveButGroupEndedQuiz = Quiz::create([
        'subject_id' => $subjectB->id,
        'user_id' => $teacherB->id,
        'title' => 'اختبار مجموعته منتهية',
        'start_time' => now()->subHour(),
        'end_time' => now()->addHour(),
        'duration_minutes' => 30,
        'is_active' => true,
        'total_score' => 10,
    ]);
    $endedGroup = Group::create([
        'subject_id' => $subjectB->id,
        'name' => 'مجموعة منتهية',
    ]);
    $baseLiveButGroupEndedQuiz->groups()->attach($endedGroup->id, [
        'start_time' => now()->subDays(3),
        'end_time' => now()->subDays(2),
    ]);

    // active_now MUST include ONLY the quiz that is live via group_quiz override
    $activeNowResponse = $this->actingAs($admin)
        ->get(route('admin.platform.quizzes', ['date_filter' => 'active_now']))
        ->assertOk()
        ->assertSee('التكاثر في النباتات')
        ->assertDontSee('الكيمياء العضوية')
        ->assertDontSee('اختبار مجموعته منتهية')
        ->assertSee('1 يمتحن الآن');

    $quizzesPaginator = $activeNowResponse->viewData('quizzes');
    $overview = $activeNowResponse->viewData('overview');
    $row = $quizzesPaginator->first();

    // 1 submitted + 1 active started + 1 expired started (non-absent) => 3; ONLY 1 is currently within duration!
    expect((int) $row->attempts_count)->toBe(3);
    expect((int) $row->live_attempts_count)->toBe(1);
    expect((bool) $row->is_live_now)->toBeTrue();
    expect($overview['live_now_count'])->toBe(1);

    // ended filter MUST include the quiz whose group override ended (even though base schedule is live)
    $this->actingAs($admin)
        ->get(route('admin.platform.quizzes', ['date_filter' => 'ended']))
        ->assertOk()
        ->assertSee('اختبار مجموعته منتهية')
        ->assertDontSee('التكاثر في النباتات');

    // Search by instructor name (no email needed)
    $this->actingAs($admin)
        ->get(route('admin.platform.quizzes', ['search' => 'أحمد علي']))
        ->assertOk()
        ->assertSee('التكاثر في النباتات')
        ->assertDontSee('الكيمياء العضوية');

    // KPI links preserve other active filters (search, teacher_id, sort)
    $this->actingAs($admin)
        ->get(route('admin.platform.quizzes', [
            'search' => 'التكاثر',
            'sort' => 'most_engaged',
        ]))
        ->assertOk()
        ->assertSee('search=%D8%A7%D9%84%D8%AA%D9%83%D8%A7%D8%AB%D8%B1', false)
        ->assertSee('sort=most_engaged', false)
        ->assertSee('تعطيل الاختبار')
        ->assertSee('تحليل الأسئلة');

    // Add 8 more quizzes to verify zero N+1 query count and no full teacher list loading
    for ($i = 0; $i < 8; $i++) {
        $t = User::factory()->create(['role' => 'teacher']);
        $s = Subject::create(['user_id' => $t->id, 'name' => "مادة {$i}"]);
        Quiz::create([
            'subject_id' => $s->id,
            'user_id' => $t->id,
            'title' => "اختبار {$i}",
            'start_time' => now()->subHour(),
            'end_time' => now()->addHour(),
            'duration_minutes' => 30,
            'is_active' => true,
            'total_score' => 10,
        ]);
    }

    Cache::forget('admin:quizzes_overview_stats:v3');
    DB::flushQueryLog();
    DB::enableQueryLog();

    $listResponse = $this->actingAs($admin)->get(route('admin.platform.quizzes'));
    $queryCount = count(DB::getQueryLog());
    DB::disableQueryLog();

    $listResponse->assertOk()->assertDontSee('onsubmit="return confirm(');
    expect($queryCount)->toBeLessThanOrEqual(8);
});

it('toggles quiz status, forces open attempts closed, and invalidates overview cache', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $teacher = User::factory()->create(['role' => 'teacher']);
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'فيزياء']);
    $student = Student::create([
        'user_id' => $teacher->id,
        'full_name' => 'طالب تجريبي',
        'phone' => '01000000099',
    ]);

    $quiz = Quiz::create([
        'subject_id' => $subject->id,
        'user_id' => $teacher->id,
        'title' => 'اختبار الديناميكا',
        'start_time' => now()->subHour(),
        'end_time' => now()->addHour(),
        'duration_minutes' => 30,
        'is_active' => true,
        'total_score' => 10,
    ]);

    $attempt = QuizAttempt::create([
        'quiz_id' => $quiz->id,
        'student_id' => $student->id,
        'started_at' => now()->subMinutes(10),
        'is_completed' => false,
        'status' => 'started',
    ]);

    Cache::put('admin:quizzes_overview_stats:v3', ['total_count' => 1, 'active_count' => 1, 'inactive_count' => 0, 'live_now_count' => 1], 30);

    $this->actingAs($admin)
        ->patch(route('admin.platform.quizzes.toggle', $quiz))
        ->assertRedirect();

    expect($quiz->fresh()->is_active)->toBeFalse();
    expect($attempt->fresh()->is_completed)->toBeTrue();
    expect($attempt->fresh()->status)->toBe('timed_out');
    expect(Cache::has('admin:quizzes_overview_stats:v3'))->toBeFalse();
});

it('destroys quiz, deletes orphan question images, child rows, and flushes cache', function () {
    Storage::fake('public');

    $admin = User::factory()->create(['role' => 'admin']);
    $teacher = User::factory()->create(['role' => 'teacher']);
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'علوم']);
    $student = Student::create([
        'user_id' => $teacher->id,
        'full_name' => 'طالب حذف',
        'phone' => '01000000088',
    ]);

    $quiz = Quiz::create([
        'subject_id' => $subject->id,
        'user_id' => $teacher->id,
        'title' => 'اختبار للحذف',
        'start_time' => now()->subHour(),
        'end_time' => now()->addHour(),
        'duration_minutes' => 30,
        'is_active' => true,
        'total_score' => 5,
    ]);

    Storage::disk('public')->put('quiz_questions/q1.png', 'fake-image');

    $question = QuizQuestion::create([
        'quiz_id' => $quiz->id,
        'question_text' => 'سؤال بصورة',
        'image_path' => 'quiz_questions/q1.png',
        'question_order' => 1,
        'points' => 5,
    ]);

    $option = QuizOption::create([
        'quiz_question_id' => $question->id,
        'option_text' => 'إجابة 1',
        'is_correct' => true,
    ]);

    $attempt = QuizAttempt::create([
        'quiz_id' => $quiz->id,
        'student_id' => $student->id,
        'started_at' => now()->subMinutes(5),
        'is_completed' => true,
        'status' => 'submitted',
    ]);

    QuizResponse::create([
        'quiz_attempt_id' => $attempt->id,
        'quiz_question_id' => $question->id,
        'quiz_option_id' => $option->id,
    ]);

    Cache::put($quiz->public_cache_key, 'cached', 60);
    Cache::put('admin:quizzes_overview_stats:v3', ['total_count' => 1, 'active_count' => 1, 'inactive_count' => 0, 'live_now_count' => 1], 30);

    $this->actingAs($admin)
        ->delete(route('admin.platform.quizzes.destroy', $quiz))
        ->assertRedirect();

    expect(Quiz::withTrashed()->find($quiz->id))->toBeNull();
    expect(DB::table('quiz_questions')->where('quiz_id', $quiz->id)->count())->toBe(0);
    expect(DB::table('quiz_options')->where('quiz_question_id', $question->id)->count())->toBe(0);
    expect(DB::table('quiz_attempts')->where('quiz_id', $quiz->id)->count())->toBe(0);
    expect(DB::table('quiz_responses')->where('quiz_attempt_id', $attempt->id)->count())->toBe(0);
    Storage::disk('public')->assertMissing('quiz_questions/q1.png');
    expect(Cache::has($quiz->public_cache_key))->toBeFalse();
    expect(Cache::has('admin:quizzes_overview_stats:v3'))->toBeFalse();
});

it('rolls back and re-applies both quizzes and group_quiz index migrations cleanly', function () {
    $quizzesMigration = require database_path('migrations/2026_12_30_150000_add_listing_indexes_to_quizzes_table.php');
    $quizzesMigration->down();
    expect(Schema::hasIndex('quizzes', 'quizzes_created_at_index'))->toBeFalse();
    expect(Schema::hasIndex('quizzes', 'quizzes_active_created_index'))->toBeFalse();
    $quizzesMigration->up();
    expect(Schema::hasIndex('quizzes', 'quizzes_created_at_index'))->toBeTrue();
    expect(Schema::hasIndex('quizzes', 'quizzes_active_created_index'))->toBeTrue();

    $groupQuizMigration = require database_path('migrations/2026_12_30_153000_add_schedule_index_to_group_quiz_table.php');
    $groupQuizMigration->down();
    expect(Schema::hasIndex('group_quiz', 'group_quiz_quiz_window_index'))->toBeFalse();
    $groupQuizMigration->up();
    expect(Schema::hasIndex('group_quiz', 'group_quiz_quiz_window_index'))->toBeTrue();

    $counterMigration = require database_path('migrations/2026_12_30_160000_add_attempts_count_to_quizzes_table.php');
    $counterMigration->down();
    expect(Schema::hasColumn('quizzes', 'attempts_count'))->toBeFalse();
    $counterMigration->up();
    expect(Schema::hasColumn('quizzes', 'attempts_count'))->toBeTrue();
    expect(Schema::hasIndex('quizzes', 'quizzes_attempts_count_id_index'))->toBeTrue();
});

it('keeps denormalized attempts_count synced across attempt lifecycle and reset', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $teacher = User::factory()->create(['role' => 'teacher']);
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'جبر']);
    $student1 = Student::create(['user_id' => $teacher->id, 'full_name' => 'طالب أ', 'phone' => '01000000101']);
    $student2 = Student::create(['user_id' => $teacher->id, 'full_name' => 'طالب ب', 'phone' => '01000000102']);

    $quiz = Quiz::create([
        'subject_id' => $subject->id,
        'user_id' => $teacher->id,
        'title' => 'اختبار الجبر',
        'start_time' => now()->subHour(),
        'end_time' => now()->addHour(),
        'duration_minutes' => 30,
        'is_active' => true,
        'total_score' => 10,
    ]);

    expect((int) $quiz->fresh()->attempts_count)->toBe(0);

    $attempt1 = QuizAttempt::create([
        'quiz_id' => $quiz->id,
        'student_id' => $student1->id,
        'started_at' => now()->subMinutes(10),
        'is_completed' => false,
        'status' => 'started',
    ]);
    expect((int) $quiz->fresh()->attempts_count)->toBe(1);

    // Absent must NOT increment attempts_count
    $attempt2 = QuizAttempt::create([
        'quiz_id' => $quiz->id,
        'student_id' => $student2->id,
        'started_at' => now()->subMinutes(10),
        'is_completed' => true,
        'status' => 'absent',
    ]);
    expect((int) $quiz->fresh()->attempts_count)->toBe(1);

    // Transition absent -> submitted increments attempts_count
    $attempt2->update(['status' => 'submitted']);
    expect((int) $quiz->fresh()->attempts_count)->toBe(2);

    // Transition submitted -> absent decrements attempts_count
    $attempt2->update(['status' => 'absent']);
    expect((int) $quiz->fresh()->attempts_count)->toBe(1);

    // Deleting non-absent decrements attempts_count
    $attempt1->delete();
    expect((int) $quiz->fresh()->attempts_count)->toBe(0);

    // Resetting all attempts resets attempts_count to 0
    QuizAttempt::create([
        'quiz_id' => $quiz->id,
        'student_id' => $student1->id,
        'started_at' => now()->subMinutes(5),
        'is_completed' => true,
        'status' => 'submitted',
    ]);
    expect((int) $quiz->fresh()->attempts_count)->toBe(1);

    $this->actingAs($admin)
        ->post(route('admin.platform.quizzes.reset', $quiz))
        ->assertRedirect();

    expect((int) $quiz->fresh()->attempts_count)->toBe(0);
});
