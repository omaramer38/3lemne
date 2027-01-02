<?php

use App\Models\Announcement;
use App\Models\Coupon;
use App\Models\Plan;
use App\Models\SystemTutorial;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

test('system tutorial can be created without target_user_id and handles array video_url safely', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->post(route('admin.tutorials.store'), [
            'title' => 'Intro Tutorial',
            'description' => 'Getting started',
            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'order' => 1,
            'is_active' => '1',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.tutorials.index'));

    expect(SystemTutorial::where('title', 'Intro Tutorial')->whereNull('target_user_id')->exists())->toBeTrue();

    // Array video_url must return validation error instead of HTTP 500
    $this->actingAs($admin)
        ->from(route('admin.tutorials.create'))
        ->post(route('admin.tutorials.store'), [
            'title' => 'Bad Tutorial',
            'video_url' => ['https://www.youtube.com/watch?v=dQw4w9WgXcQ'],
        ])
        ->assertSessionHasErrors('video_url');
});

test('admin search endpoints handle array query parameters without 500 errors', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->get('/admin/coupons?q[]=abc')->assertOk();
    $this->actingAs($admin)->get('/admin/announcements?search[]=abc')->assertOk();
    $this->actingAs($admin)->get('/admin/announcements/teachers-search?q[]=abc')->assertOk();
    $this->actingAs($admin)->get('/admin/tutorials?q[]=abc')->assertOk();
    $this->actingAs($admin)->get('/admin/tutorials/teachers-search?q[]=abc')->assertOk();
    $this->actingAs($admin)->get('/admin/subjects?search[]=abc')->assertSessionHasErrors('search');
});

test('coupon update handles array code without 500 and soft deletes inside transaction', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->from(route('admin.coupons.create'))
        ->post(route('admin.coupons.store'), [
            'code' => ['BAD'],
            'name' => 'Bad Coupon',
        ])
        ->assertSessionHasErrors('code');

    $coupon = Coupon::create([
        'code' => 'TESTFIX10',
        'name' => 'Test Coupon',
        'discount_percentage' => 10,
        'max_redemptions' => 5,
        'status' => 'active',
    ]);

    $this->actingAs($admin)
        ->delete(route('admin.coupons.destroy', $coupon))
        ->assertRedirect(route('admin.coupons.index'));

    $trashed = Coupon::withTrashed()->find($coupon->id);
    expect($trashed->status)->toBe('inactive')
        ->and($trashed->trashed())->toBeTrue();
});

test('plans index sorts active plans before inactive plans', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    Cache::forget('admin:plans_overview_stats');

    Plan::create([
        'name' => 'Inactive Older',
        'price' => 100,
        'max_students' => 10,
        'status' => 'inactive',
    ]);

    Plan::create([
        'name' => 'Active Plan',
        'price' => 200,
        'max_students' => 50,
        'status' => 'active',
    ]);

    $plans = $this->actingAs($admin)
        ->get(route('admin.plans.index'))
        ->assertOk()
        ->viewData('plans');

    expect($plans->first()->status)->toBe('active');
});

test('announcement update clears legacy target_user_id when updating targeting', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $teacher = User::factory()->create(['role' => 'teacher']);

    $announcement = Announcement::create([
        'message' => 'Targeted message',
        'type' => 'info',
        'is_active' => true,
        'target_type' => 'all',
        'target_user_id' => $teacher->id,
    ]);

    $this->actingAs($admin)
        ->put(route('admin.announcements.update', $announcement), [
            'message' => 'Updated global message',
            'type' => 'info',
            'is_active' => '1',
            'target_type' => 'all',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.announcements.index'));

    expect($announcement->fresh()->target_user_id)->toBeNull();
});

test('teacher update rejects array plan_id and expires previous active subscription on plan change', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $planA = Plan::create(['name' => 'Plan A', 'price' => 100, 'max_students' => 50, 'status' => 'active']);
    $planB = Plan::create(['name' => 'Plan B', 'price' => 200, 'max_students' => 100, 'status' => 'active']);

    $teacher = User::factory()->create([
        'role' => 'teacher',
        'status' => 'active',
        'plan_id' => $planA->id,
    ]);

    $oldSub = $teacher->subscriptions()->create([
        'plan_id' => $planA->id,
        'status' => 'paid',
        'started_at' => now()->subDays(5),
        'ended_at' => now()->addDays(25),
        'method' => 'manual',
        'gateway' => 'admin',
        'amount' => 100,
        'original_amount' => 100,
        'reference' => 'OLD-SUB-1',
    ]);

    $this->actingAs($admin)
        ->from(route('admin.teachers.edit', $teacher))
        ->put(route('admin.teachers.update', $teacher), [
            'name' => $teacher->name,
            'email' => $teacher->email,
            'status' => 'active',
            'plan_id' => [$planB->id],
        ])
        ->assertSessionHasErrors('plan_id');

    $this->actingAs($admin)
        ->put(route('admin.teachers.update', $teacher), [
            'name' => $teacher->name,
            'email' => $teacher->email,
            'status' => 'active',
            'plan_id' => $planB->id,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.teachers.index'));

    expect($oldSub->fresh()->status)->toBe('expired')
        ->and($teacher->subscriptions()->where('status', 'paid')->count())->toBe(1)
        ->and($teacher->subscriptions()->where('status', 'paid')->first()->plan_id)->toBe($planB->id);
});

test('system health resume quizzes reports error when QUIZ_MODE env forces paused', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    config(['app.quiz_mode' => 'paused']);

    $this->actingAs($admin)
        ->post(route('admin.system-health.resume'))
        ->assertSessionHas('error');
});

test('system incidents all filter pill is active when no severity is selected', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $html = $this->actingAs($admin)
        ->get(route('admin.system-incidents.index'))
        ->assertOk()
        ->getContent();

    expect($html)->toContain('border-indigo-600 bg-indigo-600 text-white');
});
