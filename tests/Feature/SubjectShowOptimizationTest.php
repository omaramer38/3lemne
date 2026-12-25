<?php

use App\Models\Group;
use App\Models\Material;
use App\Models\Plan;
use App\Models\Playlist;
use App\Models\PlaylistPayment;
use App\Models\Student;
use App\Models\StudentPayment;
use App\Models\Subject;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    Cache::flush();
});

function createTeacherWithSubject(): array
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
        'description' => 'Biology grade 11',
    ]);

    return [$teacher, $subject, $plan];
}

it('never eager-loads materials.views and keeps query count bounded across many playlists', function () {
    [$teacher, $subject] = createTeacherWithSubject();

    $groupA = Group::create(['subject_id' => $subject->id, 'name' => 'Group A']);
    $student = Student::create(['user_id' => $teacher->id, 'full_name' => 'Ali', 'phone' => '01011111111']);
    $subject->students()->attach($student->id, ['group_id' => $groupA->id]);

    for ($i = 1; $i <= 5; $i++) {
        $playlist = Playlist::create([
            'subject_id' => $subject->id,
            'name' => "Playlist {$i}",
            'access_scope' => $i % 2 === 0 ? 'groups' : 'all',
        ]);
        if ($i % 2 === 0) {
            $playlist->groups()->attach($groupA->id);
        }
        Material::create([
            'subject_id' => $subject->id,
            'playlist_id' => $playlist->id,
            'name' => "Video {$i}",
            'file_type' => 'video',
            'file_path' => "https://example.com/v{$i}",
        ]);
    }

    // Warm subscription cache before measuring show() queries
    $this->actingAs($teacher)->get(route('subjects.show', $subject))->assertOk();

    DB::flushQueryLog();
    DB::enableQueryLog();

    $response = $this->actingAs($teacher)->get(route('subjects.show', $subject));
    $queryCount = count(DB::getQueryLog());
    DB::disableQueryLog();

    $response->assertOk();
    $response->assertViewHas('subject', function (Subject $loadedSubject) {
        $firstMaterial = $loadedSubject->playlists->first()?->materials->first();
        return $firstMaterial !== null && ! $firstMaterial->relationLoaded('views');
    });

    // No 3xN playlist N+1 queries; query count should stay comfortably under 22 even with 5 playlists
    expect($queryCount)->toBeLessThan(22);
});

it('filters student payments strictly by subject and checks year for paid status', function () {
    [$teacher, $subject] = createTeacherWithSubject();
    $otherSubject = Subject::create(['user_id' => $teacher->id, 'name' => 'Other Subject']);

    $student = Student::create(['user_id' => $teacher->id, 'full_name' => 'Mona', 'phone' => '01022222222']);
    $subject->students()->attach($student->id);
    $otherSubject->students()->attach($student->id);

    // Payment in a DIFFERENT subject this month (must NOT leak!)
    StudentPayment::create([
        'student_id' => $student->id,
        'subject_id' => $otherSubject->id,
        'amount' => 500,
        'paid_at' => now(),
    ]);

    // Payment in THIS subject same month LAST YEAR (must NOT count as paid this month!)
    StudentPayment::create([
        'student_id' => $student->id,
        'subject_id' => $subject->id,
        'amount' => 200,
        'paid_at' => now()->subYear(),
    ]);

    $response = $this->actingAs($teacher)->get(route('subjects.show', $subject));
    $response->assertOk();
    $response->assertViewHas('subject', function (Subject $loadedSubject) {
        return $loadedSubject->students->first()->payments->isEmpty();
    });
    $response->assertSee('data-payment-status="unpaid"', false);
});

it('computes accurate group profits via SQL aggregates for monthly and playlist payments', function () {
    [$teacher, $subject] = createTeacherWithSubject();

    $group = Group::create(['subject_id' => $subject->id, 'name' => 'Morning']);
    $student = Student::create(['user_id' => $teacher->id, 'full_name' => 'Omar', 'phone' => '01033333333']);
    $subject->students()->attach($student->id, ['group_id' => $group->id]);

    $playlist = Playlist::create(['subject_id' => $subject->id, 'name' => 'Unit 1']);

    StudentPayment::create([
        'student_id' => $student->id,
        'subject_id' => $subject->id,
        'amount' => 250,
        'paid_at' => now(),
    ]);
    PlaylistPayment::create([
        'student_id' => $student->id,
        'subject_id' => $subject->id,
        'playlist_id' => $playlist->id,
        'amount' => 150,
        'paid_at' => now(),
    ]);
    StudentPayment::create([
        'student_id' => $student->id,
        'subject_id' => $subject->id,
        'amount' => 100,
        'paid_at' => now()->subMonthNoOverflow()->startOfMonth()->addDay(),
    ]);

    $response = $this->actingAs($teacher)->get(route('subjects.show', $subject));
    $response->assertOk();
    $response->assertViewHas('subject', function (Subject $loadedSubject) use ($group) {
        $loadedGroup = $loadedSubject->groups->firstWhere('id', $group->id);
        return (float) $loadedGroup->current_month_profit === 400.0
            && (float) $loadedGroup->last_month_profit === 100.0;
    });
});

it('computes eligible students accurately in memory for all, groups, and students scopes', function () {
    [$teacher, $subject] = createTeacherWithSubject();

    $groupA = Group::create(['subject_id' => $subject->id, 'name' => 'A']);
    $groupB = Group::create(['subject_id' => $subject->id, 'name' => 'B']);

    $s1 = Student::create(['user_id' => $teacher->id, 'full_name' => 'S1', 'phone' => '01044444441']);
    $s2 = Student::create(['user_id' => $teacher->id, 'full_name' => 'S2', 'phone' => '01044444442']);
    $subject->students()->attach($s1->id, ['group_id' => $groupA->id]);
    $subject->students()->attach($s2->id, ['group_id' => $groupB->id]);

    $pAll = Playlist::create(['subject_id' => $subject->id, 'name' => 'All', 'access_scope' => 'all']);
    $pGroup = Playlist::create(['subject_id' => $subject->id, 'name' => 'Only A', 'access_scope' => 'groups']);
    $pGroup->groups()->attach($groupA->id);
    $pSpecific = Playlist::create(['subject_id' => $subject->id, 'name' => 'Only S2', 'access_scope' => 'students']);
    $pSpecific->students()->attach($s2->id);

    $response = $this->actingAs($teacher)->get(route('subjects.show', $subject));
    $response->assertOk();
    $response->assertViewHas('playlistEligibleStudents', function (array $map) use ($pAll, $pGroup, $pSpecific, $s1, $s2) {
        return count($map[$pAll->id]) === 2
            && $map[$pGroup->id] === [$s1->id]
            && $map[$pSpecific->id] === [$s2->id];
    });
});

it('enforces update validation, cross-teacher student protection, and safe removeStudent', function () {
    [$teacher, $subject] = createTeacherWithSubject();
    $otherTeacher = User::factory()->create(['role' => 'teacher']);

    // update() enforces max:2000 on description
    $this->actingAs($teacher)
        ->patch(route('subjects.update', $subject), [
            'name' => 'Updated Biology',
            'description' => str_repeat('x', 2001),
        ])
        ->assertSessionHasErrors(['description']);

    // addStudent() must NOT restore a soft-deleted student belonging to another teacher
    $deletedOtherStudent = Student::create([
        'user_id' => $otherTeacher->id,
        'full_name' => 'Deleted Other',
        'phone' => '01099999999',
    ]);
    $deletedOtherStudent->delete();

    $this->actingAs($teacher)
        ->post(route('subjects.addStudent', $subject), [
            'full_name' => 'Hijack',
            'phone' => '01099999999',
        ])
        ->assertSessionHas('error');

    expect($deletedOtherStudent->fresh()->trashed())->toBeTrue();

    // removeStudent() handles non-enrolled student cleanly
    $this->actingAs($teacher)
        ->delete(route('subjects.removeStudent', [$subject, 999999]))
        ->assertSessionHas('error');
});

it('escapes XSS in analytics scripts and renders Arabic localization cleanly', function () {
    [$teacher, $subject] = createTeacherWithSubject();
    app()->setLocale('ar');

    $response = $this->actingAs($teacher)->get(route('subjects.show', $subject));
    $response->assertOk();
    $response->assertSee('function escapeHtml(', false);
    $response->assertDontSee('materialSelect.innerHTML = options.join', false);
    $response->assertSee('الواجبات');
    $response->assertSee('data-lucide="arrow-right"', false);
});
