<?php

use App\Models\Announcement;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function makeAnnAdmin(): User
{
    return User::factory()->create([
        'role' => 'admin',
        'status' => 'active',
        'email_verified_at' => now(),
    ]);
}

function makeAnnTeacher(array $overrides = []): User
{
    return User::factory()->create(array_merge([
        'role' => 'teacher',
        'status' => 'active',
        'email_verified_at' => now(),
    ], $overrides));
}

function makeAnnPlan(string $name = 'Starter'): Plan
{
    return Plan::create([
        'name' => $name,
        'price' => 300,
        'discount_percentage' => 0,
        'duration_days' => 30,
        'max_students' => 50,
        'max_storage_mb' => 512,
        'max_quizzes' => 25,
        'status' => 'active',
    ]);
}

test('non-admin users cannot access announcements index or teacher search', function () {
    $teacher = makeAnnTeacher();

    $this->actingAs($teacher)
        ->get(route('admin.announcements.index'))
        ->assertForbidden();

    $this->actingAs($teacher)
        ->get(route('admin.announcements.teachers-search', ['q' => 'a']))
        ->assertForbidden();
});

test('announcements index handles missing plan gracefully and avoids N+1 queries', function () {
    $admin = makeAnnAdmin();
    $teacher = makeAnnTeacher();

    Announcement::create([
        'message' => 'Legacy orphan plan broadcast',
        'type' => 'info',
        'is_active' => true,
        'target_type' => 'plan',
        'target_plan_id' => null,
    ]);

    for ($i = 1; $i <= 5; $i++) {
        $ann = Announcement::create([
            'message' => "Manual {$i}",
            'type' => 'warning',
            'is_active' => true,
            'target_type' => 'manual',
        ]);
        $ann->users()->attach([$teacher->id]);
    }

    DB::flushQueryLog();
    DB::enableQueryLog();

    $response = $this->actingAs($admin)->get(route('admin.announcements.index'));
    $response->assertOk()->assertSee('Legacy orphan plan broadcast');

    $queryCount = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($queryCount)->toBeLessThan(10);
});

test('store validation enforces plan, manual teacher scoping and message bounds', function () {
    $admin = makeAnnAdmin();
    $otherAdmin = makeAnnAdmin();

    $this->actingAs($admin)
        ->post(route('admin.announcements.store'), [
            'message' => 'Plan broadcast without plan',
            'type' => 'info',
            'target_type' => 'plan',
            'is_active' => 1,
        ])
        ->assertSessionHasErrors('target_plan_id');

    $this->actingAs($admin)
        ->post(route('admin.announcements.store'), [
            'message' => 'Manual without users',
            'type' => 'info',
            'target_type' => 'manual',
            'is_active' => 1,
        ])
        ->assertSessionHasErrors('user_ids');

    $this->actingAs($admin)
        ->post(route('admin.announcements.store'), [
            'message' => 'Manual targeting admin should fail',
            'type' => 'info',
            'target_type' => 'manual',
            'user_ids' => [$otherAdmin->id],
            'is_active' => 1,
        ])
        ->assertSessionHasErrors('user_ids');

    $this->actingAs($admin)
        ->post(route('admin.announcements.store'), [
            'message' => str_repeat('x', 1001),
            'type' => 'info',
            'target_type' => 'all',
            'is_active' => 1,
        ])
        ->assertSessionHasErrors('message');
});

test('launching active global announcement deactivates previous global one', function () {
    $admin = makeAnnAdmin();

    $old = Announcement::create([
        'message' => 'Old Global',
        'type' => 'info',
        'is_active' => true,
        'target_type' => 'all',
    ]);

    $this->actingAs($admin)
        ->post(route('admin.announcements.store'), [
            'message' => 'New Global',
            'type' => 'success',
            'target_type' => 'all',
            'is_active' => 1,
        ])
        ->assertRedirect(route('admin.announcements.index'));

    expect($old->fresh()->is_active)->toBeFalse();
    $this->assertDatabaseHas('announcements', [
        'message' => 'New Global',
        'is_active' => 1,
        'target_type' => 'all',
    ]);
});

test('toggle status and update audience work cleanly', function () {
    $admin = makeAnnAdmin();
    $teacher = makeAnnTeacher();

    $ann = Announcement::create([
        'message' => 'Manual Note',
        'type' => 'info',
        'is_active' => true,
        'target_type' => 'manual',
    ]);
    $ann->users()->attach([$teacher->id]);

    $this->actingAs($admin)
        ->patch(route('admin.announcements.toggle', $ann))
        ->assertRedirect(route('admin.announcements.index'));

    expect($ann->fresh()->is_active)->toBeFalse();

    $this->actingAs($admin)
        ->put(route('admin.announcements.update', $ann), [
            'message' => 'Now Global',
            'type' => 'warning',
            'target_type' => 'all',
            'is_active' => 1,
        ])
        ->assertRedirect(route('admin.announcements.index'));

    $fresh = $ann->fresh();
    expect($fresh->message)->toBe('Now Global');
    expect($fresh->target_type)->toBe('all');
    expect($fresh->is_active)->toBeTrue();
    expect($fresh->users()->count())->toBe(0);
});

test('teacher search returns only matching teachers and excludes admins', function () {
    $admin = makeAnnAdmin();
    User::factory()->create(['name' => 'Alpha Admin', 'role' => 'admin', 'email' => 'alpha-admin@example.com']);
    $teacher = makeAnnTeacher(['name' => 'Alpha Teacher', 'email' => 'alpha-teacher@example.com']);

    $this->actingAs($admin)
        ->getJson(route('admin.announcements.teachers-search', ['q' => 'Alpha']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $teacher->id);
});

test('announcement priority favors manual over plan over global', function () {
    $plan = makeAnnPlan('Gold');
    $teacher = makeAnnTeacher(['plan_id' => $plan->id]);

    Announcement::create([
        'message' => 'Global Msg',
        'type' => 'info',
        'is_active' => true,
        'target_type' => 'all',
    ]);

    Announcement::create([
        'message' => 'Plan Msg',
        'type' => 'info',
        'is_active' => true,
        'target_type' => 'plan',
        'target_plan_id' => $plan->id,
    ]);

    $manual = Announcement::create([
        'message' => 'Manual Msg',
        'type' => 'warning',
        'is_active' => true,
        'target_type' => 'manual',
    ]);
    $manual->users()->attach([$teacher->id]);

    Announcement::forgetActiveCache();

    expect(Announcement::latestForUser($teacher)['message'])->toBe('Manual Msg');

    $manual->update(['is_active' => false]);
    expect(Announcement::latestForUser($teacher)['message'])->toBe('Plan Msg');
});

test('targeted users endpoint returns selected teachers for edit modal', function () {
    $admin = makeAnnAdmin();
    $t1 = makeAnnTeacher(['name' => 'Target One']);
    $t2 = makeAnnTeacher(['name' => 'Target Two']);

    $manual = Announcement::create([
        'message' => 'Targeted Msg',
        'type' => 'info',
        'is_active' => true,
        'target_type' => 'manual',
    ]);
    $manual->users()->attach([$t1->id, $t2->id]);

    $this->actingAs($t1)
        ->getJson(route('admin.announcements.users', $manual))
        ->assertForbidden();

    $this->actingAs($admin)
        ->getJson(route('admin.announcements.users', $manual))
        ->assertOk()
        ->assertJsonCount(2, 'data');
});

test('older active manual announcement is never dropped and cache excludes manual user id lists', function () {
    $teacher = makeAnnTeacher();

    $oldManual = Announcement::create([
        'message' => 'Oldest Manual',
        'type' => 'warning',
        'is_active' => true,
        'target_type' => 'manual',
    ]);
    $oldManual->users()->attach([$teacher->id]);

    for ($i = 1; $i <= 55; $i++) {
        Announcement::create([
            'message' => "Newer Plan {$i}",
            'type' => 'info',
            'is_active' => true,
            'target_type' => 'plan',
            'target_plan_id' => null,
        ]);
    }

    Announcement::forgetActiveCache();

    expect(Announcement::latestForUser($teacher)['message'])->toBe('Oldest Manual');

    $cached = Announcement::getActiveCachedList();
    expect(collect($cached)->where('target_type', 'manual'))->toHaveCount(0);
    expect(array_key_exists('manual_user_ids', $cached[0]))->toBeFalse();
});

test('update with preserve_existing_users keeps existing manual recipients intact', function () {
    $admin = makeAnnAdmin();
    $t1 = makeAnnTeacher();
    $t2 = makeAnnTeacher();

    $manual = Announcement::create([
        'message' => 'Original Manual',
        'type' => 'info',
        'is_active' => true,
        'target_type' => 'manual',
    ]);
    $manual->users()->attach([$t1->id, $t2->id]);

    $this->actingAs($admin)
        ->put(route('admin.announcements.update', $manual), [
            'message' => 'Edited Manual Text',
            'type' => 'warning',
            'target_type' => 'manual',
            'is_active' => 1,
            'preserve_existing_users' => 1,
        ])
        ->assertRedirect(route('admin.announcements.index'));

    $fresh = $manual->fresh();
    expect($fresh->message)->toBe('Edited Manual Text');
    expect($fresh->users()->count())->toBe(2);
});
