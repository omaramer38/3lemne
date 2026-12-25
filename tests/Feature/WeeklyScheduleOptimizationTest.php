<?php

use App\Models\Plan;
use App\Models\Quiz;
use App\Models\Session;
use App\Models\Subject;
use App\Models\Subscription;
use App\Models\TeacherScheduleSeenItem;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    Cache::flush();
});

function createSubscribedTeacherForSchedule(): array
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

it('clamps extreme week offsets safely without crashing Carbon', function () {
    [$teacher] = createSubscribedTeacherForSchedule();

    $this->actingAs($teacher)
        ->get(route('schedule.weekly', ['week' => 999999]))
        ->assertOk()
        ->assertViewHas('weekOffset', 52);

    $this->actingAs($teacher)
        ->get(route('schedule.weekly', ['week' => -999999]))
        ->assertOk()
        ->assertViewHas('weekOffset', -52);
});

it('renders RTL right-edge positioning and handles multi-day quizzes without negative width', function () {
    [$teacher, $subject] = createSubscribedTeacherForSchedule();
    app()->setLocale('ar');

    $sessionDate = now()->startOfWeek(\Carbon\Carbon::SATURDAY)->addDay();
    Session::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'Cell Division',
        'mode' => 'online',
        'date' => $sessionDate->toDateString(),
        'time' => '10:00',
        'duration' => 2,
        'status' => 'active',
    ]);

    // Multi-day quiz starting at 18:00 and ending next day at 08:00
    Quiz::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'Overnight Quiz',
        'start_time' => $sessionDate->copy()->setTime(18, 0),
        'end_time' => $sessionDate->copy()->addDay()->setTime(8, 0),
        'duration_minutes' => 60,
        'is_active' => true,
        'total_score' => 10,
    ]);

    $response = $this->actingAs($teacher)->get(route('schedule.weekly'));
    $response->assertOk();
    $response->assertSee('right: 0px;', false);
    $response->assertSee('Overnight Quiz');
    $response->assertDontSee('width: -', false);
});

it('marks ended quizzes as seen in a single batch upsert query', function () {
    [$teacher, $subject] = createSubscribedTeacherForSchedule();

    $weekStart = now()->startOfWeek(\Carbon\Carbon::SATURDAY);
    for ($i = 1; $i <= 3; $i++) {
        Quiz::create([
            'user_id' => $teacher->id,
            'subject_id' => $subject->id,
            'title' => "Ended Quiz {$i}",
            'start_time' => $weekStart->copy()->addHours($i),
            'end_time' => $weekStart->copy()->addHours($i + 1),
            'duration_minutes' => 30,
            'is_active' => true,
            'total_score' => 10,
        ]);
    }

    // Travel to end of week so all 3 quizzes are ended within the current week
    $this->travelTo($weekStart->copy()->addDays(5));

    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->actingAs($teacher)->get(route('schedule.weekly'))->assertOk();
    $seenWrites = collect(DB::getQueryLog())
        ->filter(fn ($q) => str_contains($q['query'], 'teacher_schedule_seen_items') && (str_starts_with(strtolower($q['query']), 'insert') || str_starts_with(strtolower($q['query']), 'update')))
        ->count();
    DB::disableQueryLog();

    expect($seenWrites)->toBe(1);
    expect(TeacherScheduleSeenItem::where('user_id', $teacher->id)->count())->toBe(3);
});
