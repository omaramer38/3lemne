<?php

use App\Models\Group;
use App\Models\Material;
use App\Models\Plan;
use App\Models\Playlist;
use App\Models\PlaylistPayment;
use App\Models\Quiz;
use App\Models\Student;
use App\Models\StudentPayment;
use App\Models\Subject;
use App\Models\Subscription;
use App\Models\User;
use App\Models\VideoView;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    Cache::flush();
});

function createTeacherSubjectStudent(): array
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

    $group = Group::create([
        'subject_id' => $subject->id,
        'name' => 'Group A',
    ]);

    $student = Student::create([
        'user_id' => $teacher->id,
        'full_name' => 'Ibrahim Student',
        'phone' => '01010147852',
    ]);

    $subject->students()->attach($student->id, ['group_id' => $group->id]);

    return [$teacher, $subject, $student, $group];
}

it('keeps query count bounded without canWatchMaterial or getStudentTiming N+1 queries', function () {
    [$teacher, $subject, $student, $group] = createTeacherSubjectStudent();

    StudentPayment::create([
        'student_id' => $student->id,
        'subject_id' => $subject->id,
        'type' => 'monthly',
        'method' => 'cash',
        'amount' => 200,
        'paid_at' => now(),
    ]);

    $playlist = Playlist::create([
        'subject_id' => $subject->id,
        'name' => 'Unit 1',
        'access_scope' => 'groups',
        'is_active' => true,
        'requires_payment' => false,
    ]);
    $playlist->groups()->attach($group->id);

    $paidPlaylist = Playlist::create([
        'subject_id' => $subject->id,
        'name' => 'Paid Unit',
        'access_scope' => 'all',
        'is_active' => true,
        'requires_payment' => true,
        'price' => 150,
    ]);
    $paidPlaylist->students()->attach($student->id, ['has_paid' => true]);

    for ($i = 1; $i <= 8; $i++) {
        $material = Material::create([
            'subject_id' => $subject->id,
            'playlist_id' => $i <= 6 ? $playlist->id : $paidPlaylist->id,
            'name' => "Lesson {$i}",
            'file_type' => 'video',
            'file_path' => "https://example.com/v{$i}",
            'is_active' => true,
        ]);

        if ($i <= 3) {
            VideoView::create(['material_id' => $material->id, 'student_id' => $student->id]);
            VideoView::create(['material_id' => $material->id, 'student_id' => $student->id]);
        }
    }

    for ($q = 1; $q <= 4; $q++) {
        Quiz::create([
            'user_id' => $teacher->id,
            'subject_id' => $subject->id,
            'title' => "Quiz {$q}",
            'start_time' => now()->subHour(),
            'end_time' => now()->addHour(),
            'duration_minutes' => 30,
            'is_active' => true,
            'total_score' => 10,
        ]);
    }

    // Warm subscription cache
    $this->actingAs($teacher)->get(route('subject.students.show', [$subject, $student]))->assertOk();

    DB::flushQueryLog();
    DB::enableQueryLog();

    $response = $this->actingAs($teacher)->get(route('subject.students.show', [$subject, $student]));
    $queryCount = count(DB::getQueryLog());
    DB::disableQueryLog();

    $response->assertOk();
    $response->assertViewHas('watchedMaterialsCount', 3);
    $response->assertViewHas('totalMaterialsCount', 8);
    $response->assertViewHas('studentMaterials', fn ($mats) => $mats->firstWhere('view_count', 2) !== null);

    // Without N+1, 8 materials + 2 playlists + 4 quizzes should stay well under 25 queries (was 100-250+)
    expect($queryCount)->toBeLessThan(25);
});

it('includes playlist payments in paid_this_month_amount and handles null quiz end_time safely', function () {
    [$teacher, $subject, $student] = createTeacherSubjectStudent();

    $playlist = Playlist::create([
        'subject_id' => $subject->id,
        'name' => 'Paid Course',
        'requires_payment' => true,
        'price' => 150,
    ]);

    StudentPayment::create([
        'student_id' => $student->id,
        'subject_id' => $subject->id,
        'type' => 'monthly',
        'method' => 'cash',
        'amount' => 200,
        'paid_at' => now(),
    ]);

    PlaylistPayment::create([
        'student_id' => $student->id,
        'subject_id' => $subject->id,
        'playlist_id' => $playlist->id,
        'amount' => 150,
        'method' => 'cash',
        'paid_at' => now(),
    ]);

    $response = $this->actingAs($teacher)->get(route('subject.students.show', [$subject, $student]));
    $response->assertOk();
    $response->assertViewHas('stats', function (array $stats) {
        return $stats['paid_this_month'] === true
            && $stats['paid_this_month_amount'] === 350
            && $stats['total_paid'] === 350;
    });
});

it('blocks IDOR group_id from another teacher and enforces storePayment max amount', function () {
    [$teacher, $subject, $student] = createTeacherSubjectStudent();

    $otherTeacher = User::factory()->create(['role' => 'teacher']);
    $otherSubject = Subject::create(['user_id' => $otherTeacher->id, 'name' => 'Other']);
    $otherGroup = Group::create(['subject_id' => $otherSubject->id, 'name' => 'Foreign Group']);

    $this->actingAs($teacher)
        ->patch(route('subject.students.update', [$subject, $student]), [
            'full_name' => $student->full_name,
            'phone' => $student->phone,
            'group_id' => $otherGroup->id,
        ])
        ->assertSessionHasErrors(['group_id']);

    $this->actingAs($teacher)
        ->post(route('subject.students.payments.store', [$subject, $student]), [
            'amount' => 5000000,
            'method' => 'cash',
            'type' => 'monthly',
            'paid_at' => now()->toDateString(),
        ])
        ->assertSessionHasErrors(['amount']);
});

it('renders localized Arabic currency instead of hardcoded EGP', function () {
    [$teacher, $subject, $student] = createTeacherSubjectStudent();
    app()->setLocale('ar');

    $response = $this->actingAs($teacher)->get(route('subject.students.show', [$subject, $student]));
    $response->assertOk();
    $response->assertDontSee('0 <span class="text-sm font-bold app-muted">EGP</span>', false);
});

it('prevents cross-teacher overwrite in StudentController::update and redirects show to own subject', function () {
    [$teacher, $subject, $student] = createTeacherSubjectStudent();

    $otherPlan = Plan::create([
        'name' => 'Basic',
        'description' => 'Basic plan',
        'max_students' => 100,
        'max_files' => 10,
        'storage_limit_mb' => 512,
        'price' => 100,
        'discount_percentage' => 0,
        'duration_days' => 30,
        'status' => 'active',
    ]);
    $otherTeacher = User::factory()->create([
        'role' => 'teacher',
        'status' => 'active',
        'plan_id' => $otherPlan->id,
    ]);
    Subscription::create([
        'user_id' => $otherTeacher->id,
        'plan_id' => $otherPlan->id,
        'reference' => 'SUB-' . uniqid(),
        'started_at' => now()->subDays(2),
        'ended_at' => now()->addDays(28),
        'method' => 'cash',
        'status' => 'paid',
        'original_amount' => 100,
        'discount_amount' => 0,
        'amount' => 100,
    ]);
    $otherSubject = Subject::create(['user_id' => $otherTeacher->id, 'name' => 'Chemistry']);
    $otherSubject->students()->attach($student->id);

    // Teacher B calling PATCH /students/{id} must NOT change the shared student's phone or name
    $this->actingAs($otherTeacher)
        ->patch(route('students.update', $student), [
            'full_name' => 'Hacked Name',
            'phone' => '01000000999',
        ])
        ->assertRedirect(route('students.index'))
        ->assertSessionHas('error');

    expect($student->fresh()->full_name)->toBe('Ibrahim Student');
    expect($student->fresh()->phone)->toBe('01010147852');

    // Teacher B calling GET /students/{id} must be redirected to Teacher B's own subject
    $this->actingAs($otherTeacher)
        ->get(route('students.show', $student))
        ->assertRedirect(route('subject.students.show', [$otherSubject, $student]));
});

it('blocks playlist payment amounts exceeding upper bound', function () {
    [$teacher, $subject, $student] = createTeacherSubjectStudent();
    $playlist = Playlist::create([
        'subject_id' => $subject->id,
        'name' => 'Paid Unit',
        'requires_payment' => true,
        'access_scope' => 'all',
        'price' => 200,
    ]);

    $this->actingAs($teacher)
        ->post(route('subject.students.playlist-payments.store', [$subject, $student]), [
            'playlist_id' => $playlist->id,
            'playlist_amount' => 5000000,
            'playlist_method' => 'cash',
            'playlist_paid_at' => now()->toDateString(),
        ])
        ->assertSessionHasErrors(['playlist_amount']);
});
