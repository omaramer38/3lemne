<?php

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    Cache::flush();
    app()->setLocale('ar');
});

it('forbids non-admin users from accessing plans management', function () {
    $teacher = User::factory()->create(['role' => 'teacher']);

    $this->actingAs($teacher)->get(route('admin.plans.index'))->assertForbidden();
    $this->actingAs($teacher)->post(route('admin.plans.store'), [])->assertForbidden();
});

it('blocks deleting plans linked to teachers or subscriptions to preserve billing history', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $teacher = User::factory()->create(['role' => 'teacher']);

    $planWithSub = Plan::create([
        'name' => 'Legacy Pro',
        'price' => 1000,
        'duration_days' => 30,
        'max_students' => 300,
        'max_subjects' => 10,
        'max_storage_mb' => 8192,
        'status' => 'active',
    ]);

    Subscription::create([
        'user_id' => $teacher->id,
        'plan_id' => $planWithSub->id,
        'amount' => 1000,
        'method' => 'instapay',
        'status' => 'paid',
    ]);

    $this->actingAs($admin)
        ->delete(route('admin.plans.destroy', $planWithSub))
        ->assertRedirect(route('admin.plans.index'))
        ->assertSessionHas('error');

    expect(Plan::find($planWithSub->id))->not->toBeNull();
    expect(DB::table('subscriptions')->where('plan_id', $planWithSub->id)->count())->toBe(1);

    // Unused plan CAN be deleted safely
    $unusedPlan = Plan::create([
        'name' => 'Unused Draft',
        'price' => 500,
        'duration_days' => 30,
        'max_students' => 50,
        'max_subjects' => 5,
        'max_storage_mb' => 1024,
        'status' => 'inactive',
    ]);

    Cache::put('admin:plans_filter_list', 'stale', 300);

    $this->actingAs($admin)
        ->delete(route('admin.plans.destroy', $unusedPlan))
        ->assertRedirect(route('admin.plans.index'))
        ->assertSessionHas('success');

    expect(Plan::find($unusedPlan->id))->toBeNull();
    expect(Cache::has('admin:plans_filter_list'))->toBeFalse();
});

it('validates plan bounds and displays usage counts and discounts safely', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->from(route('admin.plans.create'))
        ->post(route('admin.plans.store'), [
            'name' => 'Overload',
            'max_students' => 999999999,
            'storage_limit_gb' => 5,
            'price' => 50000000,
            'duration_days' => 50000,
            'status' => 'active',
        ])
        ->assertSessionHasErrors(['max_students', 'price', 'duration_days']);

    Plan::create([
        'name' => 'Ultra',
        'price' => 4000,
        'discount_percentage' => 15,
        'duration_days' => 30,
        'max_students' => 1000,
        'max_subjects' => 20,
        'max_storage_mb' => 15360,
        'has_protected_video' => true,
        'status' => 'active',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.plans.index'))
        ->assertOk()
        ->assertSee('Ultra')
        ->assertSee('-15%')
        ->assertSee('فيديو محمي مفعّل')
        ->assertDontSee('onsubmit="return confirm(');
});

it('supports quick toggle, duplicate as draft, unified final_price, and invalidates linked teacher caches', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $plan = Plan::create([
        'name' => 'Pro Monthly',
        'price' => 1999,
        'discount_percentage' => 15,
        'duration_days' => 30,
        'max_students' => 300,
        'max_subjects' => 10,
        'max_storage_mb' => 8192,
        'status' => 'active',
    ]);
    $teacher = User::factory()->create(['role' => 'teacher', 'plan_id' => $plan->id]);

    expect($plan->final_price)->toBe(1699);

    $beforeVersion = (string) Cache::get("plan_cache_version:{$plan->id}", '0');
    Cache::put('admin:plans_filter_list', 'stale', 300);

    // Quick toggle -> inactive bumps O(1) plan_cache_version (no per-user Cache::forget loop!)
    $this->actingAs($admin)
        ->patch(route('admin.plans.toggle', $plan))
        ->assertRedirect();

    expect($plan->fresh()->status)->toBe('inactive');
    expect((string) Cache::get("plan_cache_version:{$plan->id}"))->not->toBe($beforeVersion);
    expect(Cache::has('admin:plans_filter_list'))->toBeFalse();

    // Quick duplicate -> inactive draft copy
    $this->actingAs($admin)
        ->post(route('admin.plans.duplicate', $plan))
        ->assertRedirect();

    $copy = Plan::where('id', '!=', $plan->id)->first();
    expect($copy)->not->toBeNull();
    expect($copy->status)->toBe('inactive');
    expect($copy->price)->toBe(1999);
});
