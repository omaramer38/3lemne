<?php

use App\Models\Plan;
use App\Models\Subscription;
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

function createBillingPlan(string $name = 'Pro', int $durationDays = 30, float $price = 500): Plan
{
    return Plan::create([
        'name' => $name,
        'price' => $price,
        'duration_days' => $durationDays,
        'max_students' => 1000,
        'max_subjects' => 10,
        'max_storage_mb' => 1000,
        'is_active' => true,
    ]);
}

it('forbids non-admin users from accessing subscriptions billing endpoints', function () {
    $teacher = User::factory()->create(['role' => 'teacher']);
    $plan = createBillingPlan();
    $sub = Subscription::create([
        'user_id' => $teacher->id,
        'plan_id' => $plan->id,
        'amount' => 500,
        'method' => 'instapay',
        'status' => 'pending',
    ]);

    $this->actingAs($teacher)->get(route('admin.platform.subscriptions'))->assertForbidden();
    $this->actingAs($teacher)->get(route('admin.platform.subscriptions.receipt', $sub))->assertForbidden();
    $this->actingAs($teacher)->post(route('admin.platform.subscriptions.approve', $sub))->assertForbidden();
    $this->actingAs($teacher)->post(route('admin.platform.subscriptions.reject', $sub))->assertForbidden();
});

it('validates filter query parameters strictly', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->from(route('admin.platform.subscriptions'))
        ->get(route('admin.platform.subscriptions', ['status' => 'refunded']))
        ->assertSessionHasErrors('status');

    $this->actingAs($admin)
        ->from(route('admin.platform.subscriptions'))
        ->get(route('admin.platform.subscriptions', ['method' => 'crypto']))
        ->assertSessionHasErrors('method');

    $this->actingAs($admin)
        ->from(route('admin.platform.subscriptions'))
        ->get(route('admin.platform.subscriptions', [
            'date_from' => '2026-12-20',
            'date_to' => '2026-12-10',
        ]))
        ->assertSessionHasErrors('date_to');
});

it('blocks approving failed subscriptions and blocks rejecting paid subscriptions', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $teacher = User::factory()->create(['role' => 'teacher']);
    $plan = createBillingPlan();

    $failedSub = Subscription::create([
        'user_id' => $teacher->id,
        'plan_id' => $plan->id,
        'amount' => 500,
        'method' => 'card',
        'status' => 'failed',
    ]);

    $paidSub = Subscription::create([
        'user_id' => $teacher->id,
        'plan_id' => $plan->id,
        'amount' => 500,
        'method' => 'instapay',
        'status' => 'paid',
        'started_at' => now()->subDay(),
        'ended_at' => now()->addDays(29),
    ]);

    // Approving a FAILED subscription MUST NOT activate it!
    $this->actingAs($admin)
        ->post(route('admin.platform.subscriptions.approve', $failedSub))
        ->assertSessionHas('error');
    expect($failedSub->fresh()->status)->toBe('failed');

    // Rejecting a PAID subscription MUST NOT revoke or erase revenue!
    $this->actingAs($admin)
        ->post(route('admin.platform.subscriptions.reject', $paidSub), ['admin_note' => 'خطأ'])
        ->assertSessionHas('error');
    expect($paidSub->fresh()->status)->toBe('paid');
});

it('extends active teacher subscription without losing remaining paid days and flushes caches', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $plan = createBillingPlan('Pro', 30, 500);
    $teacher = User::factory()->create(['role' => 'teacher', 'status' => 'active', 'plan_id' => $plan->id]);

    $currentEnd = now()->addDays(15)->startOfSecond();

    Subscription::create([
        'user_id' => $teacher->id,
        'plan_id' => $plan->id,
        'amount' => 500,
        'method' => 'instapay',
        'status' => 'paid',
        'started_at' => now()->subDays(15),
        'ended_at' => $currentEnd,
    ]);

    $renewal = Subscription::create([
        'user_id' => $teacher->id,
        'plan_id' => $plan->id,
        'amount' => 500,
        'method' => 'instapay',
        'status' => 'pending',
    ]);

    Cache::put("user_subscription:{$teacher->id}", 'cached', 60);
    Cache::put('admin:subscriptions_overview_stats:v2', ['total_revenue' => 500], 30);

    $otherPlan = createBillingPlan('Ultra', 30, 1500);
    $renewal->update(['plan_id' => $otherPlan->id]);

    $this->actingAs($admin)
        ->post(route('admin.platform.subscriptions.approve', $renewal))
        ->assertSessionHas('success');

    $freshRenewal = $renewal->fresh();
    expect($freshRenewal->status)->toBe('paid');
    expect($freshRenewal->started_at->toDateString())->toBe($currentEnd->toDateString());
    expect($freshRenewal->ended_at->toDateString())->toBe($currentEnd->copy()->addDays(30)->toDateString());
    // Queued future renewal MUST NOT overwrite currently active plan_id immediately!
    expect((int) $teacher->fresh()->plan_id)->toBe((int) $plan->id);
    expect(Cache::has("user_subscription:{$teacher->id}"))->toBeFalse();
    expect(Cache::has('admin:subscriptions_overview_stats:v2'))->toBeFalse();
});

it('rejects pending subscription with note and blocks receipt path traversal', function () {
    Storage::fake('local');

    $admin = User::factory()->create(['role' => 'admin']);
    $teacher = User::factory()->create(['role' => 'teacher']);
    $plan = createBillingPlan();

    $traversalSub = Subscription::create([
        'user_id' => $teacher->id,
        'plan_id' => $plan->id,
        'amount' => 500,
        'method' => 'instapay',
        'receipt_path' => '../.env',
        'status' => 'pending',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.platform.subscriptions.receipt', $traversalSub))
        ->assertStatus(400);

    Storage::disk('local')->put('receipts/valid.png', 'fake-png');
    $validSub = Subscription::create([
        'user_id' => $teacher->id,
        'plan_id' => $plan->id,
        'amount' => 500,
        'method' => 'instapay',
        'receipt_path' => 'receipts/valid.png',
        'status' => 'pending',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.platform.subscriptions.receipt', $validSub))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    $this->actingAs($admin)
        ->post(route('admin.platform.subscriptions.reject', $validSub), ['admin_note' => 'إيصال غير واضح'])
        ->assertSessionHas('success');

    $fresh = $validSub->fresh();
    expect($fresh->status)->toBe('failed');
    expect($fresh->admin_note)->toBe('إيصال غير واضح');
    expect($fresh->reviewed_by)->toBe($admin->id);
});

it('computes accurate filtered revenue, avoids N+1, and rolls back migration cleanly', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $planA = createBillingPlan('Classic', 30, 900);
    $planB = createBillingPlan('Ultra', 30, 2000);
    $t1 = User::factory()->create(['role' => 'teacher', 'name' => 'أحمد']);
    $t2 = User::factory()->create(['role' => 'teacher', 'name' => 'محمد']);

    Subscription::create(['user_id' => $t1->id, 'plan_id' => $planA->id, 'amount' => 900, 'method' => 'instapay', 'status' => 'paid']);
    Subscription::create(['user_id' => $t2->id, 'plan_id' => $planB->id, 'amount' => 2000, 'method' => 'card', 'status' => 'paid']);
    Subscription::create(['user_id' => $t2->id, 'plan_id' => $planB->id, 'amount' => 2000, 'method' => 'card', 'status' => 'failed']);

    $deletedPaid = Subscription::create(['user_id' => $t1->id, 'plan_id' => $planA->id, 'amount' => 5000, 'method' => 'cash', 'status' => 'paid']);
    $deletedPaid->delete(); // Soft-deleted MUST NOT pollute totalRevenue or overview!

    $filtered = $this->actingAs($admin)
        ->get(route('admin.platform.subscriptions', ['plan_id' => $planA->id]))
        ->assertOk()
        ->assertDontSee('onsubmit="return confirm(');

    expect($filtered->viewData('filteredRevenue'))->toBe(900.0);
    expect($filtered->viewData('totalRevenue'))->toBe(2900.0);

    Cache::forget('admin:subscriptions_overview_stats:v2');
    Cache::forget('admin:plans_filter_list');
    DB::flushQueryLog();
    DB::enableQueryLog();

    $this->actingAs($admin)->get(route('admin.platform.subscriptions'))->assertOk();
    $queryCount = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($queryCount)->toBeLessThanOrEqual(10);

    $migration = require database_path('migrations/2026_12_30_170000_add_listing_indexes_to_subscriptions_table.php');
    $migration->down();
    expect(Schema::hasIndex('subscriptions', 'subscriptions_created_at_id_index'))->toBeFalse();
    expect(Schema::hasIndex('subscriptions', 'subscriptions_status_created_index'))->toBeFalse();
    $migration->up();
    expect(Schema::hasIndex('subscriptions', 'subscriptions_created_at_id_index'))->toBeTrue();
    expect(Schema::hasIndex('subscriptions', 'subscriptions_status_created_index'))->toBeTrue();
});

it('auto-syncs user.plan_id in CheckSubscription when a queued renewal becomes active', function () {
    $oldPlan = createBillingPlan('Classic', 30, 500);
    $newPlan = createBillingPlan('Ultra', 30, 1500);
    $teacher = User::factory()->create(['role' => 'teacher', 'status' => 'active', 'plan_id' => $oldPlan->id]);

    // Old subscription just expired
    Subscription::create([
        'user_id' => $teacher->id,
        'plan_id' => $oldPlan->id,
        'amount' => 500,
        'method' => 'instapay',
        'status' => 'paid',
        'started_at' => now()->subDays(31),
        'ended_at' => now()->subHour(),
    ]);

    // Queued renewal is now active!
    Subscription::create([
        'user_id' => $teacher->id,
        'plan_id' => $newPlan->id,
        'amount' => 1500,
        'method' => 'instapay',
        'status' => 'paid',
        'started_at' => now()->subMinutes(30),
        'ended_at' => now()->addDays(29),
    ]);

    Cache::forget("user_subscription:{$teacher->id}");

    $this->actingAs($teacher)
        ->get(route('subjects.index'))
        ->assertOk();

    expect((int) $teacher->fresh()->plan_id)->toBe((int) $newPlan->id);
});

it('never returns or caches a future paid subscription before started_at', function () {
    $plan = createBillingPlan('Future Plan', 30, 1000);
    $teacher = User::factory()->create(['role' => 'teacher', 'status' => 'active', 'plan_id' => $plan->id]);

    Subscription::create([
        'user_id' => $teacher->id,
        'plan_id' => $plan->id,
        'amount' => 1000,
        'method' => 'instapay',
        'status' => 'paid',
        'started_at' => now()->addDays(5),
        'ended_at' => now()->addDays(35),
    ]);

    expect(Subscription::resolveActiveForUser($teacher))->toBeNull();
    expect(Cache::has("user_subscription:{$teacher->id}"))->toBeFalse();
});

it('honors duration_days_snapshot even when plan duration changes before approval', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $plan = createBillingPlan('Snapshot Plan', 30, 500);
    $teacher = User::factory()->create(['role' => 'teacher']);

    $sub = Subscription::create([
        'user_id' => $teacher->id,
        'plan_id' => $plan->id,
        'amount' => 500,
        'method' => 'instapay',
        'status' => 'pending',
    ]);
    expect((int) $sub->duration_days_snapshot)->toBe(30);

    // Admin changes plan duration to 90 days BEFORE approving the pending 30-day purchase!
    $plan->update(['duration_days' => 90]);

    $this->actingAs($admin)
        ->post(route('admin.platform.subscriptions.approve', $sub))
        ->assertSessionHas('success');

    $fresh = $sub->fresh();
    expect((int) $fresh->started_at->diffInDays($fresh->ended_at))->toBe(30);
});
