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
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Cache::flush();
    app()->setLocale('ar');
});

it('forbids non-admin users from accessing admin quizzes page', function () {
    $teacher = User::factory()->create(['role' => 'teacher']);

    $this->actingAs($teacher)
        ->get(route('admin.platform.quizzes'))
        ->assertForbidden();
});

it('validates search, teacher_id, status, and date_filter query parameters', function () {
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
        ->get(route('admin.platform.quizzes', ['teacher_id' => $admin->id]))
        ->assertRedirect(route('admin.platform.quizzes'))
        ->assertSessionHasErrors('teacher_id');
});

it('searches by title and instructor name/email, filters strictly, and avoids N+1 queries', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $teacherA = User::factory()->create(['role' => 'teacher', 'name' => 'أحمد علي', 'email' => 'alpha@example.com']);
    $teacherB = User::factory()->create(['role' => 'teacher', 'name' => 'سارة حسن', 'email' => 'beta@example.com']);

    $subjectA = Subject::create(['user_id' => $teacherA->id, 'name' => 'أحياء']);
    $subjectB = Subject::create(['user_id' => $teacherB->id, 'name' => 'كيمياء']);

    // Live active quiz for teacher A
    Quiz::create([
        'subject_id' => $subjectA->id,
        'user_id' => $teacherA->id,
        'title' => 'التكاثر في النباتات',
        'start_time' => now()->subHour(),
        'end_time' => now()->addHour(),
        'duration_minutes' => 30,
        'is_active' => true,
        'total_score' => 10,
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

    // Search by instructor email
    $this->actingAs($admin)
        ->get(route('admin.platform.quizzes', ['search' => 'beta@example.com']))
        ->assertOk()
        ->assertSee('الكيمياء العضوية')
        ->assertDontSee('التكاثر في النباتات');

    // Search by instructor name
    $this->actingAs($admin)
        ->get(route('admin.platform.quizzes', ['search' => 'أحمد علي']))
        ->assertOk()
        ->assertSee('التكاثر في النباتات')
        ->assertDontSee('الكيمياء العضوية');

    // Strict status filter
    $this->actingAs($admin)
        ->get(route('admin.platform.quizzes', ['status' => 'active']))
        ->assertOk()
        ->assertSee('التكاثر في النباتات')
        ->assertDontSee('الكيمياء العضوية');

    // Date filter: ended
    $this->actingAs($admin)
        ->get(route('admin.platform.quizzes', ['date_filter' => 'ended']))
        ->assertOk()
        ->assertSee('الكيمياء العضوية')
        ->assertDontSee('التكاثر في النباتات');

    // Verify bounded query count (no N+1) and clean RTL/i18n output
    for ($i = 0; $i < 8; $i++) {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $subject = Subject::create(['user_id' => $teacher->id, 'name' => "مادة {$i}"]);
        Quiz::create([
            'subject_id' => $subject->id,
            'user_id' => $teacher->id,
            'title' => "اختبار {$i}",
            'start_time' => now()->subHour(),
            'end_time' => now()->addHour(),
            'duration_minutes' => 30,
            'is_active' => true,
            'total_score' => 10,
        ]);
    }

    Cache::forget('admin:quizzes_overview_stats');
    Cache::forget('admin:teachers_filter_list');

    DB::flushQueryLog();
    DB::enableQueryLog();

    $response = $this->actingAs($admin)
        ->get(route('admin.platform.quizzes'));

    $queryCount = count(DB::getQueryLog());
    DB::disableQueryLog();

    $response->assertOk()
        ->assertSee('البحث في الاختبارات')
        ->assertSee('تصفية المواعيد')
        ->assertSee('إجمالي الاختبارات')
        ->assertDontSee('onsubmit="return confirm(');

    // Count + select + eager user + eager subject + teachers cache + overview agg (well under 15)
    expect($queryCount)->toBeLessThanOrEqual(12);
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

    Cache::put('admin:quizzes_overview_stats', ['total_count' => 1, 'active_count' => 1, 'live_now_count' => 1], 30);

    $this->actingAs($admin)
        ->patch(route('admin.platform.quizzes.toggle', $quiz))
        ->assertRedirect();

    expect($quiz->fresh()->is_active)->toBeFalse();
    expect($attempt->fresh()->is_completed)->toBeTrue();
    expect($attempt->fresh()->status)->toBe('timed_out');
    expect(Cache::has('admin:quizzes_overview_stats'))->toBeFalse();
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
    Cache::put('admin:quizzes_overview_stats', ['total_count' => 1, 'active_count' => 1, 'live_now_count' => 1], 30);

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
    expect(Cache::has('admin:quizzes_overview_stats'))->toBeFalse();
});

it('rolls back and re-applies the quizzes listing indexes migration cleanly', function () {
    $migration = require database_path('migrations/2026_12_30_150000_add_listing_indexes_to_quizzes_table.php');

    $migration->down();
    expect(Schema::hasIndex('quizzes', 'quizzes_created_at_index'))->toBeFalse();
    expect(Schema::hasIndex('quizzes', 'quizzes_active_created_index'))->toBeFalse();

    $migration->up();
    expect(Schema::hasIndex('quizzes', 'quizzes_created_at_index'))->toBeTrue();
    expect(Schema::hasIndex('quizzes', 'quizzes_active_created_index'))->toBeTrue();
});
