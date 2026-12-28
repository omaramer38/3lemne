<?php

use App\DTOs\SystemHealthDTO;
use App\Models\User;
use App\Services\SystemLoadMonitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

test('system health requires admin role', function () {
    $teacher = User::factory()->create(['role' => 'teacher']);

    $this->actingAs($teacher)
        ->get(route('admin.system-health'))
        ->assertForbidden();
});

test('SystemHealthDTO rounds float metrics on construction and toArray', function () {
    $dto = new SystemHealthDTO('normal', 63.859375, 12.3456, 4.5678, 5, 99.9876, 3, null, true, true);

    expect($dto->cpu)->toBe(63.86);
    expect($dto->redis_memory)->toBe(12.35);
    expect($dto->redis_latency)->toBe(4.57);
    expect($dto->cache_hit_ratio)->toBe(99.99);
    expect($dto->redis_enabled)->toBeTrue();
    expect($dto->sessions_tracked)->toBeTrue();
    expect($dto->toArray())->toMatchArray([
        'cpu' => 63.86,
        'redis_memory' => 12.35,
        'redis_latency' => 4.57,
        'cache_hit_ratio' => 99.99,
        'redis_enabled' => true,
        'sessions_tracked' => true,
    ]);
});

test('system health page renders rounded values, Arabic status, honest disabled states, and safe JS', function () {
    Cache::flush();

    $admin = User::factory()->create([
        'role' => 'admin',
        'locale' => 'ar',
    ]);

    // Pre-seed cached DTO with unrounded source values
    Cache::put('admin_system_health', new SystemHealthDTO(
        'normal',
        63.859375,
        0,
        0,
        0,
        0,
        0,
        null,
        false,
        false
    ), 60);

    $response = $this->actingAs($admin)->get(route('admin.system-health'));

    $response->assertOk()
        ->assertSee('63.86%')
        ->assertDontSee('63.859375%')
        ->assertSee('عادي')
        ->assertDontSee('NORMAL')
        ->assertSee('موقوف')
        ->assertSee('غير متاح')
        ->assertSee("querySelector('svg, i')", false)
        ->assertSee('data-confirm=', false)
        ->assertDontSee('onsubmit="return confirm(', false);

    // JSON endpoint returns exact rounded payload and flags
    $this->actingAs($admin)
        ->getJson(route('admin.system-health'))
        ->assertOk()
        ->assertJson([
            'status' => 'normal',
            'cpu' => 63.86,
            'redis_enabled' => false,
            'sessions_tracked' => false,
        ]);
});

test('pause and resume quiz endpoints invalidate system health caches', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $monitor = app(SystemLoadMonitor::class);

    // Ensure clean starting state
    $monitor->setQuizMode('normal');

    Cache::put('admin_system_health', new SystemHealthDTO('normal', 10, 0, 0, 0, 0, 0, null), 60);
    Cache::put('cached_system_load_status', 'normal', 60);

    $this->actingAs($admin)
        ->from(route('admin.system-health'))
        ->post(route('admin.system-health.pause'))
        ->assertRedirect(route('admin.system-health'));

    expect(Cache::has('admin_system_health'))->toBeFalse();
    expect(Cache::has('cached_system_load_status'))->toBeFalse();
    expect($monitor->isQuizPaused())->toBeTrue();

    // Restore normal state so lock file doesn't linger
    $this->actingAs($admin)
        ->from(route('admin.system-health'))
        ->post(route('admin.system-health.resume'))
        ->assertRedirect(route('admin.system-health'));

    expect($monitor->isQuizPaused())->toBeFalse();
});
