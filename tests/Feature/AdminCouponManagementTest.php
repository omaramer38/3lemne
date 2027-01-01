<?php

use App\Models\Coupon;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function makeAdmin(): User
{
    return User::factory()->create([
        'role' => 'admin',
        'status' => 'active',
        'email_verified_at' => now(),
    ]);
}

function makeTeacher(array $overrides = []): User
{
    return User::factory()->create(array_merge([
        'role' => 'teacher',
        'status' => 'active',
        'email_verified_at' => now(),
    ], $overrides));
}

function makePlan(): Plan
{
    return Plan::create([
        'name' => 'Pro Plan',
        'price' => 500,
        'discount_percentage' => 0,
        'duration_days' => 30,
        'max_students' => 100,
        'max_storage_mb' => 1024,
        'max_quizzes' => 50,
        'status' => 'active',
    ]);
}

function makeSubscription(User $teacher, Plan $plan, ?Coupon $coupon, string $status = 'paid', int $discountAmount = 50): Subscription
{
    return Subscription::create([
        'user_id' => $teacher->id,
        'plan_id' => $plan->id,
        'coupon_id' => $coupon?->id,
        'reference' => (string) Str::uuid(),
        'method' => 'instapay',
        'gateway' => 'manual',
        'status' => $status,
        'original_amount' => (int) $plan->price,
        'discount_amount' => $discountAmount,
        'amount' => max(0, (int) $plan->price - $discountAmount),
        'duration_days_snapshot' => 30,
    ]);
}

test('non-admin users cannot access admin coupons page', function () {
    $teacher = makeTeacher();

    $this->actingAs($teacher)
        ->get(route('admin.coupons.index'))
        ->assertForbidden();
});

test('coupon code is normalized to uppercase and rejects case-colliding duplicates', function () {
    $admin = makeAdmin();

    $this->actingAs($admin)
        ->post(route('admin.coupons.store'), [
            'name' => 'Launch Offer',
            'code' => '  save20  ',
            'description' => 'Special discount',
            'discount_percentage' => 20,
            'max_redemptions' => 10,
            'expires_at' => Carbon::now()->addDays(10)->format('Y-m-d\TH:i'),
            'status' => 'active',
        ])
        ->assertRedirect(route('admin.coupons.index'));

    $this->assertDatabaseHas('coupons', [
        'code' => 'SAVE20',
        'name' => 'Launch Offer',
    ]);

    $this->actingAs($admin)
        ->post(route('admin.coupons.store'), [
            'name' => 'Duplicate Offer',
            'code' => 'Save20',
            'discount_percentage' => 15,
            'max_redemptions' => 5,
            'status' => 'active',
        ])
        ->assertSessionHasErrors('code');
});

test('validation rejects invalid coupon inputs and past expiry on create', function () {
    $admin = makeAdmin();

    $this->actingAs($admin)
        ->post(route('admin.coupons.store'), [
            'name' => 'Bad Coupon',
            'code' => 'BAD CODE!!',
            'description' => str_repeat('a', 1001),
            'discount_percentage' => 150,
            'max_redemptions' => 0,
            'expires_at' => Carbon::now()->subDay()->format('Y-m-d\TH:i'),
            'status' => 'active',
        ])
        ->assertSessionHasErrors(['code', 'description', 'discount_percentage', 'max_redemptions', 'expires_at']);
});

test('admin coupons index avoids N+1 queries with multiple coupons', function () {
    $admin = makeAdmin();
    $plan = makePlan();
    $teacher = makeTeacher();

    for ($i = 1; $i <= 10; $i++) {
        $coupon = Coupon::create([
            'name' => "Coupon {$i}",
            'code' => "CODE{$i}",
            'discount_percentage' => 10,
            'max_redemptions' => 5,
            'status' => 'active',
        ]);
        makeSubscription($teacher, $plan, $coupon, 'paid', 50);
    }

    // Warm stats cache once so we measure per-row query scaling cleanly.
    $this->actingAs($admin)->get(route('admin.coupons.index'))->assertOk();

    DB::flushQueryLog();
    DB::enableQueryLog();

    $response = $this->actingAs($admin)->get(route('admin.coupons.index'));
    $response->assertOk();

    $queryCount = count(DB::getQueryLog());
    DB::disableQueryLog();

    // Without N+1, 10 coupons should take well under 10 queries (before fix it took 30+ extra).
    expect($queryCount)->toBeLessThan(10);
});

test('admin coupons index filters by search and computed status', function () {
    $admin = makeAdmin();
    $plan = makePlan();
    $teacher = makeTeacher();

    Coupon::create([
        'name' => 'Active Spring',
        'code' => 'SPRING10',
        'discount_percentage' => 10,
        'max_redemptions' => 5,
        'status' => 'active',
    ]);

    Coupon::create([
        'name' => 'Paused Deal',
        'code' => 'PAUSED10',
        'discount_percentage' => 10,
        'max_redemptions' => 5,
        'status' => 'inactive',
    ]);

    Coupon::create([
        'name' => 'Expired Deal',
        'code' => 'EXPIRED10',
        'discount_percentage' => 10,
        'max_redemptions' => 5,
        'expires_at' => Carbon::now()->subDay(),
        'status' => 'active',
    ]);

    $exhausted = Coupon::create([
        'name' => 'Exhausted Deal',
        'code' => 'FULL10',
        'discount_percentage' => 10,
        'max_redemptions' => 1,
        'status' => 'active',
    ]);
    makeSubscription($teacher, $plan, $exhausted, 'paid', 50);

    $this->actingAs($admin)
        ->get(route('admin.coupons.index', ['q' => 'SPRING']))
        ->assertOk()
        ->assertSee('SPRING10')
        ->assertDontSee('PAUSED10');

    $this->actingAs($admin)
        ->get(route('admin.coupons.index', ['status' => 'active']))
        ->assertOk()
        ->assertSee('SPRING10')
        ->assertDontSee('PAUSED10')
        ->assertDontSee('EXPIRED10')
        ->assertDontSee('FULL10');

    $this->actingAs($admin)
        ->get(route('admin.coupons.index', ['status' => 'expired']))
        ->assertOk()
        ->assertSee('EXPIRED10')
        ->assertDontSee('SPRING10');

    $this->actingAs($admin)
        ->get(route('admin.coupons.index', ['status' => 'exhausted']))
        ->assertOk()
        ->assertSee('FULL10')
        ->assertDontSee('SPRING10');
});

test('updating max_redemptions below used count is rejected', function () {
    $admin = makeAdmin();
    $plan = makePlan();
    $t1 = makeTeacher();
    $t2 = makeTeacher();

    $coupon = Coupon::create([
        'name' => 'Used Twice',
        'code' => 'USED2',
        'discount_percentage' => 10,
        'max_redemptions' => 5,
        'status' => 'active',
    ]);

    makeSubscription($t1, $plan, $coupon, 'paid', 50);
    makeSubscription($t2, $plan, $coupon, 'paid', 50);

    $this->actingAs($admin)
        ->put(route('admin.coupons.update', $coupon), [
            'name' => 'Used Twice',
            'code' => 'USED2',
            'discount_percentage' => 10,
            'max_redemptions' => 1,
            'status' => 'active',
        ])
        ->assertSessionHasErrors('max_redemptions');
});

test('toggle status flips active and inactive', function () {
    $admin = makeAdmin();
    $coupon = Coupon::create([
        'name' => 'Toggle Me',
        'code' => 'TOGGLE1',
        'discount_percentage' => 10,
        'max_redemptions' => 5,
        'status' => 'active',
    ]);

    $this->actingAs($admin)
        ->patch(route('admin.coupons.toggle', $coupon))
        ->assertRedirect(route('admin.coupons.index'));

    expect($coupon->fresh()->status)->toBe('inactive');

    $this->actingAs($admin)
        ->patch(route('admin.coupons.toggle', $coupon))
        ->assertRedirect(route('admin.coupons.index'));

    expect($coupon->fresh()->status)->toBe('active');
});

test('soft deleting coupon preserves historical subscription coupon_id link', function () {
    $admin = makeAdmin();
    $plan = makePlan();
    $teacher = makeTeacher();

    $coupon = Coupon::create([
        'name' => 'Historic Coupon',
        'code' => 'HIST10',
        'discount_percentage' => 10,
        'max_redemptions' => 5,
        'status' => 'active',
    ]);

    $sub = makeSubscription($teacher, $plan, $coupon, 'paid', 50);

    $this->actingAs($admin)
        ->delete(route('admin.coupons.destroy', $coupon))
        ->assertRedirect(route('admin.coupons.index'));

    $this->assertSoftDeleted('coupons', ['id' => $coupon->id]);
    $freshSub = $sub->fresh(['coupon']);
    expect($freshSub->coupon_id)->toBe($coupon->id);
    expect($freshSub->coupon)->not->toBeNull();
    expect($freshSub->coupon->code)->toBe('HIST10');
});

test('approving second pending subscription cannot exceed coupon max_redemptions', function () {
    $admin = makeAdmin();
    $plan = makePlan();
    $t1 = makeTeacher();
    $t2 = makeTeacher();

    $coupon = Coupon::create([
        'name' => 'One Slot Only',
        'code' => 'ONEONLY',
        'discount_percentage' => 25,
        'max_redemptions' => 1,
        'status' => 'active',
    ]);

    $sub1 = makeSubscription($t1, $plan, $coupon, 'pending', 125);
    $sub2 = makeSubscription($t2, $plan, $coupon, 'pending', 125);

    $this->actingAs($admin)
        ->post(route('admin.platform.subscriptions.approve', $sub1))
        ->assertSessionHas('success');

    expect($sub1->fresh()->status)->toBe('paid');

    $this->actingAs($admin)
        ->post(route('admin.platform.subscriptions.approve', $sub2))
        ->assertSessionHas('error');

    expect($sub2->fresh()->status)->toBe('pending');
});

test('coupon normalization migration handles lowercase before uppercase without collision', function () {
    $lowerId = DB::table('coupons')->insertGetId([
        'name' => 'Lowercase Legacy',
        'code' => 'legacy10',
        'discount_percentage' => 10,
        'max_redemptions' => 5,
        'status' => 'active',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $upperId = DB::table('coupons')->insertGetId([
        'name' => 'Uppercase Legacy',
        'code' => 'LEGACY10',
        'discount_percentage' => 10,
        'max_redemptions' => 5,
        'status' => 'active',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $okLowerId = DB::table('coupons')->insertGetId([
        'name' => 'Normalizable Legacy',
        'code' => '  fresh20  ',
        'discount_percentage' => 20,
        'max_redemptions' => 5,
        'status' => 'active',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $migration = require database_path('migrations/2027_01_01_151600_harden_coupons_and_add_indexes.php');
    $migration->up();

    expect(DB::table('coupons')->where('id', $lowerId)->value('code'))->toBe('legacy10');
    expect(DB::table('coupons')->where('id', $upperId)->value('code'))->toBe('LEGACY10');
    expect(DB::table('coupons')->where('id', $okLowerId)->value('code'))->toBe('FRESH20');
});

test('admin coupon create and edit pages render cleanly', function () {
    $admin = makeAdmin();
    $plan = makePlan();
    $teacher = makeTeacher();

    $coupon = Coupon::create([
        'name' => 'Edit Me',
        'code' => 'EDIT10',
        'discount_percentage' => 15,
        'max_redemptions' => 5,
        'status' => 'active',
    ]);
    makeSubscription($teacher, $plan, $coupon, 'paid', 75);

    $this->actingAs($admin)
        ->get(route('admin.coupons.create'))
        ->assertOk()
        ->assertSee('js-generate-code');

    $this->actingAs($admin)
        ->get(route('admin.coupons.edit', $coupon))
        ->assertOk()
        ->assertSee('EDIT10')
        ->assertSee('1 / 5');
});
