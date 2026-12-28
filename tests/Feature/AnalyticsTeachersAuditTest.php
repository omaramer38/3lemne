<?php

use App\Models\Playlist;
use App\Models\PlaylistPayment;
use App\Models\Student;
use App\Models\StudentPayment;
use App\Models\Subject;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('teacher analytics requires admin role', function () {
    $teacher = User::factory()->create(['role' => 'teacher']);

    $this->actingAs($teacher)
        ->get(route('admin.analytics.teachers'))
        ->assertForbidden();
});

test('teacher analytics eliminates N+1 queries, counts shared students, and shows honest New and neutral 0% states', function () {
    Carbon::setTestNow(Carbon::create(2026, 3, 31, 12, 0, 0));

    $admin = User::factory()->create(['role' => 'admin', 'locale' => 'ar']);

    // Teacher A: 0 last month, 600 this month (should show "جديد", NOT "100% ارتفاع")
    $teacherA = User::factory()->create(['role' => 'teacher', 'name' => 'أحمد علي']);
    $subjectA = Subject::create(['user_id' => $teacherA->id, 'name' => 'Physics']);

    // Teacher B: 0 last month, 0 this month (should show neutral 0%, NOT "0% ارتفاع")
    $teacherB = User::factory()->create(['role' => 'teacher', 'name' => 'محمد حسن']);
    $subjectB = Subject::create(['user_id' => $teacherB->id, 'name' => 'Math']);

    // Shared student owned by Teacher A, enrolled with BOTH A and B
    $sharedStudent = Student::create([
        'user_id' => $teacherA->id,
        'full_name' => 'Shared Student',
        'phone' => '01011111111',
        'parents_phone' => '01011111112',
    ]);
    $subjectA->students()->attach($sharedStudent->id);
    $subjectB->students()->attach($sharedStudent->id);

    // Current month payment for Teacher A (student_payment + playlist_payment = 600)
    StudentPayment::create([
        'student_id' => $sharedStudent->id,
        'subject_id' => $subjectA->id,
        'amount' => 400,
        'paid_at' => Carbon::create(2026, 3, 15, 10, 0, 0),
        'method' => 'cash',
    ]);

    $playlistA = Playlist::create([
        'subject_id' => $subjectA->id,
        'name' => 'Course 1',
        'price' => 200,
    ]);
    PlaylistPayment::create([
        'student_id' => $sharedStudent->id,
        'subject_id' => $subjectA->id,
        'playlist_id' => $playlistA->id,
        'amount' => 200,
        'paid_at' => Carbon::create(2026, 3, 20, 10, 0, 0),
        'method' => 'cash',
    ]);

    // Free 0 EGP playlist payment for Teacher B MUST NOT count Teacher B in teachers_with_revenue!
    $playlistB = Playlist::create([
        'subject_id' => $subjectB->id,
        'name' => 'Free Course',
        'price' => 0,
    ]);
    PlaylistPayment::create([
        'student_id' => $sharedStudent->id,
        'subject_id' => $subjectB->id,
        'playlist_id' => $playlistB->id,
        'amount' => 0,
        'paid_at' => Carbon::create(2026, 3, 22, 10, 0, 0),
        'method' => 'cash',
    ]);

    // Add 8 more teachers so N+1 would explode to 70+ queries if present
    for ($i = 0; $i < 8; $i++) {
        $t = User::factory()->create(['role' => 'teacher', 'name' => "Teacher {$i}"]);
        Subject::create(['user_id' => $t->id, 'name' => "Subject {$i}"]);
    }

    DB::enableQueryLog();
    DB::flushQueryLog();

    $response = $this->actingAs($admin)->get(route('admin.analytics.teachers'));
    $queryCount = count(DB::getQueryLog());

    $response->assertOk()
        ->assertSee('جديد')
        ->assertSee('إجمالي الطلاب')
        ->assertDontSee('0% ارتفاع')
        ->assertSee('أ') // Arabic mb_substr safe
        ->assertSee('م');

    // Warm overview cache check + constant small query count even with 10 teachers (previously 71+ queries!)
    expect($queryCount)->toBeLessThanOrEqual(20);
    expect($response->viewData('overview')['total_current_revenue'])->toBe(600.0);
    expect($response->viewData('overview')['teachers_with_revenue'])->toBe(1);

    $teachers = $response->viewData('teachers');
    $a = $teachers->firstWhere('id', $teacherA->id);
    $b = $teachers->firstWhere('id', $teacherB->id);

    expect($a->students_count)->toBe(1);
    expect($b->students_count)->toBe(1); // Shared student counted for Teacher B too!
    expect($a->new_students_current)->toBe(1);
    expect($b->new_students_current)->toBe(1); // Newly enrolled shared student counts in Teacher B's monthly growth too!
    expect($teachers->first()->id)->toBe($teacherA->id); // Sorted by highest current revenue DESC
    expect($a->current_revenue)->toBe(600.0);
    expect($a->revenue_change)->toBeNull(); // Undefined growth from 0 -> "New"
    expect($b->revenue_change)->toBe(0.0);  // Neutral flat 0%

    // Filter: with_revenue returns only Teacher A
    $withRev = $this->actingAs($admin)->get(route('admin.analytics.teachers', ['filter' => 'with_revenue']));
    $withRev->assertOk();
    expect($withRev->viewData('teachers')->total())->toBe(1);
    expect($withRev->viewData('teachers')->first()->id)->toBe($teacherA->id);

    // Filter: no_revenue excludes Teacher A
    $noRev = $this->actingAs($admin)->get(route('admin.analytics.teachers', ['filter' => 'no_revenue']));
    $noRev->assertOk();
    expect($noRev->viewData('teachers')->total())->toBe(9);

    // Multi-month trend (3m) renders 3 monthly trend buckets
    $threeMonth = $this->actingAs($admin)->get(route('admin.analytics.teachers', ['period' => '3m']));
    $threeMonth->assertOk()->assertSee('اتجاه الإيراد والطلاب الجدد شهرياً');
    expect(count($threeMonth->viewData('trendSeries')))->toBe(3);

    Carbon::setTestNow();
});

test('teacher analytics validates search, period, sort, and filter inputs', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->from(route('admin.analytics.teachers'))
        ->get(route('admin.analytics.teachers', ['search' => str_repeat('a', 101)]))
        ->assertSessionHasErrors('search');

    $this->actingAs($admin)
        ->from(route('admin.analytics.teachers'))
        ->get(route('admin.analytics.teachers', ['period' => '99m']))
        ->assertSessionHasErrors('period');

    $this->actingAs($admin)
        ->from(route('admin.analytics.teachers'))
        ->get(route('admin.analytics.teachers', ['sort' => 'hacked']))
        ->assertSessionHasErrors('sort');

    $this->actingAs($admin)
        ->from(route('admin.analytics.teachers'))
        ->get(route('admin.analytics.teachers', ['filter' => 'invalid']))
        ->assertSessionHasErrors('filter');
});
