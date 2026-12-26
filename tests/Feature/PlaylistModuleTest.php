<?php

use App\Models\Group;
use App\Models\Plan;
use App\Models\Playlist;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    Cache::flush();
});

function makePlaylistTeacherAndSubject(): array
{
    $plan = Plan::create([
        'name' => 'Pro ' . uniqid(),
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

    return [$teacher, $subject];
}

it('creates a playlist with trimmed name, zeroes price when free, and redirects to #playlists', function () {
    [$teacher, $subject] = makePlaylistTeacherAndSubject();

    $this->actingAs($teacher)
        ->post(route('playlists.store', $subject), [
            'name' => '  Unit 1  ',
            'description' => '   ',
            'price' => 250,
            'requires_payment' => 0,
            'access_scope' => 'all',
        ])
        ->assertRedirect(route('subjects.show', $subject) . '#playlists');

    $playlist = Playlist::firstOrFail();
    expect($playlist->name)->toBe('Unit 1');
    expect($playlist->description)->toBeNull();
    expect($playlist->price)->toBe(0);
    expect($playlist->requires_payment)->toBeFalse();
});

it('enforces max playlists per subject and bounds price/arrays', function () {
    config(['saas.max_playlists_per_subject' => 1]);
    [$teacher, $subject] = makePlaylistTeacherAndSubject();

    $subject->playlists()->create([
        'name' => 'Existing',
        'price' => 0,
        'access_scope' => 'all',
        'requires_payment' => false,
    ]);

    $this->actingAs($teacher)
        ->post(route('playlists.store', $subject), [
            'name' => 'Over Limit',
            'access_scope' => 'all',
        ])
        ->assertSessionHasErrors('name');

    $this->actingAs($teacher)
        ->post(route('playlists.store', $subject), [
            'name' => 'Too Expensive',
            'price' => 9999999,
            'requires_payment' => 1,
            'access_scope' => 'all',
        ])
        ->assertSessionHasErrors('price');

    expect($subject->playlists()->count())->toBe(1);
});

it('blocks cross-teacher access to editData, update, manageAccess, and destroy', function () {
    [$teacherA, $subjectA] = makePlaylistTeacherAndSubject();
    [$teacherB] = makePlaylistTeacherAndSubject();

    $playlist = $subjectA->playlists()->create([
        'name' => 'Private',
        'price' => 100,
        'access_scope' => 'all',
        'requires_payment' => true,
    ]);

    $this->actingAs($teacherB)->get(route('playlists.editData', $playlist))->assertForbidden();
    $this->actingAs($teacherB)->patch(route('playlists.update', $playlist), [
        'name' => 'Hacked',
        'access_scope' => 'all',
    ])->assertForbidden();
    $this->actingAs($teacherB)->patch(route('playlists.manageAccess', $playlist), [
        'paid_students' => [],
    ])->assertForbidden();
    $this->actingAs($teacherB)->delete(route('playlists.destroy', $playlist))->assertForbidden();

    expect($playlist->fresh()->name)->toBe('Private');
});

it('batch upserts paid students in manageAccess and uses subquery in eligibleStudentsQuery', function () {
    [$teacher, $subject] = makePlaylistTeacherAndSubject();
    $group = $subject->groups()->create(['name' => 'G1']);

    $s1 = Student::create(['user_id' => $teacher->id, 'full_name' => 'S1', 'phone' => '01011111111']);
    $s2 = Student::create(['user_id' => $teacher->id, 'full_name' => 'S2', 'phone' => '01022222222']);
    $subject->students()->attach([
        $s1->id => ['group_id' => $group->id, 'student_name' => 'S1'],
        $s2->id => ['group_id' => $group->id, 'student_name' => 'S2'],
    ]);

    $playlist = $subject->playlists()->create([
        'name' => 'Paid Unit',
        'price' => 150,
        'access_scope' => 'groups',
        'requires_payment' => true,
    ]);
    $playlist->groups()->sync([$group->id]);

    $this->actingAs($teacher)
        ->patch(route('playlists.manageAccess', $playlist), [
            'paid_students' => [$s1->id, $s2->id],
        ])
        ->assertRedirect(route('subjects.show', $subject) . '#playlists');

    expect($playlist->paidStudents()->count())->toBe(2);

    // eligibleStudentsQuery should count both students via subquery
    expect($playlist->eligibleStudentsCount())->toBe(2);

    // Updating to only s1 sets s2 has_paid=false
    $this->actingAs($teacher)
        ->patch(route('playlists.manageAccess', $playlist), [
            'paid_students' => [$s1->id],
        ])
        ->assertRedirect(route('subjects.show', $subject) . '#playlists');

    expect(DB::table('playlist_student')->where('playlist_id', $playlist->id)->where('student_id', $s1->id)->value('has_paid'))->toBe(1);
    expect(DB::table('playlist_student')->where('playlist_id', $playlist->id)->where('student_id', $s2->id)->value('has_paid'))->toBe(0);
});

it('prevents assigning cross-subject groups or students to a playlist', function () {
    [$teacherA, $subjectA] = makePlaylistTeacherAndSubject();
    [$teacherB, $subjectB] = makePlaylistTeacherAndSubject();

    $otherGroup = $subjectB->groups()->create(['name' => 'Other']);
    $otherStudent = Student::create(['user_id' => $teacherB->id, 'full_name' => 'Other S', 'phone' => '01033333333']);
    $subjectB->students()->attach($otherStudent->id, ['student_name' => 'Other S']);

    $this->actingAs($teacherA)
        ->post(route('playlists.store', $subjectA), [
            'name' => 'IDOR Group',
            'access_scope' => 'groups',
            'groups' => [$otherGroup->id],
        ])
        ->assertSessionHasErrors('groups.0');

    $this->actingAs($teacherA)
        ->post(route('playlists.store', $subjectA), [
            'name' => 'IDOR Student',
            'access_scope' => 'students',
            'students' => [$otherStudent->id],
        ])
        ->assertSessionHasErrors('students.0');
});
