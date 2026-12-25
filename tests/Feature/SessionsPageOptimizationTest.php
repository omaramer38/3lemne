<?php

use App\Models\Group;
use App\Models\Plan;
use App\Models\Session;
use App\Models\Subject;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Cache::flush();
});

function createSubscribedTeacherForSessions(): array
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

    return [$teacher, $subject];
}

it('adds and rolls back the user_id + status composite index on user_sessions', function () {
    expect(Schema::hasIndex('user_sessions', 'us_user_status'))->toBeTrue();

    $migration = require database_path('migrations/2026_12_25_173000_add_user_status_index_to_user_sessions_table.php');
    $migration->down();

    expect(Schema::hasIndex('user_sessions', 'us_user_status'))->toBeFalse();

    $migration->up();
});

it('blocks DoS payloads on session creation (recurrence > 1 year, > 50 schedules, duration > 24, bad link)', function () {
    [$teacher, $subject] = createSubscribedTeacherForSessions();

    // Recurrence horizon > 1 year
    $this->actingAs($teacher)
        ->postJson(route('sessions.store'), [
            'subject_id' => $subject->id,
            'title' => 'DoS Recurring',
            'mode' => 'online',
            'duration' => 1,
            'is_recurring' => true,
            'recurrence_days' => [1],
            'recurrence_time' => '10:00',
            'recurrence_start_date' => '2026-01-01',
            'recurrence_end_date' => '2099-12-31',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['recurrence_end_date']);

    // > 50 schedule items
    $manySchedules = array_map(fn ($i) => [
        'date' => now()->addDays($i)->toDateString(),
        'time' => '10:00',
    ], range(1, 51));

    $this->actingAs($teacher)
        ->postJson(route('sessions.store'), [
            'subject_id' => $subject->id,
            'title' => 'Too Many Schedules',
            'mode' => 'in_person',
            'schedule' => $manySchedules,
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['schedule']);

    // Duration > 24h & description > 2000 & non-http(s) URL
    $this->actingAs($teacher)
        ->postJson(route('sessions.store'), [
            'subject_id' => $subject->id,
            'title' => 'Invalid Fields',
            'description' => str_repeat('a', 2001),
            'mode' => 'online',
            'duration' => 999,
            'session_link' => 'javascript:alert(1)',
            'schedule' => [['date' => now()->addDay()->toDateString(), 'time' => '12:00']],
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['description', 'duration', 'session_link']);
});

it('prevents cross-teacher subject_id and group_id assignment', function () {
    [$teacher, $subject] = createSubscribedTeacherForSessions();
    $otherTeacher = User::factory()->create(['role' => 'teacher']);
    $otherSubject = Subject::create(['user_id' => $otherTeacher->id, 'name' => 'Other']);
    $otherGroup = Group::create(['subject_id' => $otherSubject->id, 'name' => 'Foreign Group']);

    $this->actingAs($teacher)
        ->postJson(route('sessions.store'), [
            'subject_id' => $otherSubject->id,
            'title' => 'Hijack Subject',
            'mode' => 'in_person',
            'schedule' => [['date' => now()->addDay()->toDateString(), 'time' => '10:00']],
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['subject_id']);

    $this->actingAs($teacher)
        ->postJson(route('sessions.store'), [
            'subject_id' => $subject->id,
            'group_id' => $otherGroup->id,
            'title' => 'Hijack Group',
            'mode' => 'in_person',
            'schedule' => [['date' => now()->addDay()->toDateString(), 'time' => '10:00']],
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['group_id']);
});

it('supports server-side search across paginated sessions, avoids duplicate subjects query, and escapes copy link', function () {
    [$teacher, $subject] = createSubscribedTeacherForSessions();

    for ($i = 1; $i <= 14; $i++) {
        Session::create([
            'user_id' => $teacher->id,
            'subject_id' => $subject->id,
            'title' => $i === 1 ? 'Rare Genetics Session' : "Session {$i}",
            'mode' => 'online',
            'date' => now()->addDays($i)->toDateString(),
            'time' => '11:00',
            'duration' => 2,
            'session_link' => $i === 14 ? 'https://zoom.us/j/123456789' : null,
            'status' => 'active',
        ]);
    }

    // Warm subscription cache then count queries
    $this->actingAs($teacher)->get(route('sessions.index'))->assertOk();

    DB::flushQueryLog();
    DB::enableQueryLog();
    $response = $this->actingAs($teacher)->get(route('sessions.index'));
    $subjectQueries = collect(DB::getQueryLog())->filter(fn ($q) => str_contains($q['query'], 'from "subjects"'))->count();
    DB::disableQueryLog();

    $response->assertOk();
    $response->assertSee('data-link="https://zoom.us/j/123456789"', false);
    $response->assertDontSee("copySessionLink('https://zoom.us/j/123456789')", false);
    expect($subjectQueries)->toBe(2); // 1 for teacherSubjects dropdown + 1 eager load for sessions (NOT 3!)

    // Search finds session on page 2
    $this->actingAs($teacher)
        ->get(route('sessions.index', ['q' => 'Rare Genetics']))
        ->assertOk()
        ->assertSee('Rare Genetics Session')
        ->assertViewHas('sessions', fn ($s) => $s->total() === 1);
});
