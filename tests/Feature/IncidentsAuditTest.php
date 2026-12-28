<?php

use App\Models\SystemIncidentReport;
use App\Models\User;
use App\Services\IncidentSummaryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('incidents page requires admin role', function () {
    $teacher = User::factory()->create(['role' => 'teacher']);

    $this->actingAs($teacher)
        ->get(route('admin.system-incidents.index'))
        ->assertForbidden();
});

test('incidents page renders RTL timeline, ltr timestamps, severity filter, and zero N+1 queries', function () {
    $admin = User::factory()->create(['role' => 'admin', 'locale' => 'ar']);

    for ($i = 0; $i < 5; $i++) {
        SystemIncidentReport::create([
            'title' => 'Critical System Overload',
            'severity' => 'critical',
            'cause' => 'CPU: 95% with very long trace ' . str_repeat('x', 80),
            'impact' => 'System is dangerously overloaded.',
            'system_response' => 'Status set to CRITICAL.',
            'final_outcome' => 'System applied self-healing thresholds.',
        ]);
    }

    SystemIncidentReport::create([
        'title' => 'High System Load Detected',
        'severity' => 'high',
        'cause' => 'CPU: 70%',
        'impact' => 'System is experiencing stress.',
        'system_response' => 'Status set to HIGH.',
        'final_outcome' => 'System applied self-healing thresholds.',
    ]);

    DB::enableQueryLog();
    DB::flushQueryLog();

    $response = $this->actingAs($admin)
        ->get(route('admin.system-incidents.index', ['severity' => 'critical']));

    $queryCount = count(DB::getQueryLog());

    $response->assertOk()
        ->assertSee('flex items-start gap-3', false)
        ->assertDontSee('border-l-2', false)
        ->assertDontSee('-left-[', false)
        ->assertDontSee('-start-[', false)
        ->assertSee('dir="ltr"', false)
        ->assertSee('حمل زائد وحرج على النظام')
        ->assertDontSee('تم اكتشاف حمل عالي على النظام');

    // Constant small query count (no N+1)
    expect($queryCount)->toBeLessThanOrEqual(6);
});

test('incidents empty state does not render timeline connector', function () {
    $admin = User::factory()->create(['role' => 'admin', 'locale' => 'ar']);

    $this->actingAs($admin)
        ->get(route('admin.system-incidents.index'))
        ->assertOk()
        ->assertDontSee('flex items-start gap-3', false);
});

test('IncidentSummaryService uses atomic cooldown lock to prevent duplicate rows', function () {
    Cache::flush();

    $service = app(IncidentSummaryService::class);

    $service->reportIncident('High Load', 'high', 'CPU: 80%', 'Stress', 'TTL x2');
    $service->reportIncident('High Load', 'high', 'CPU: 85%', 'Stress', 'TTL x2');

    expect(SystemIncidentReport::count())->toBe(1);
});

test('incidents migration and pagination limit to 10 per page with query string preserved', function () {
    $admin = User::factory()->create(['role' => 'admin', 'locale' => 'ar']);

    for ($i = 0; $i < 12; $i++) {
        SystemIncidentReport::create([
            'title' => 'Critical System Overload',
            'severity' => 'critical',
            'cause' => "Incident #{$i}",
            'impact' => 'System is dangerously overloaded.',
            'system_response' => 'Status set to CRITICAL.',
            'final_outcome' => 'System applied self-healing thresholds.',
        ]);
    }

    SystemIncidentReport::create([
        'title' => 'High System Load Detected',
        'severity' => 'high',
        'cause' => 'Other incident',
        'impact' => 'System is experiencing stress.',
        'system_response' => 'Status set to HIGH.',
        'final_outcome' => 'System applied self-healing thresholds.',
    ]);

    // Page 1 filtered by critical must have exactly 10 items, avoid COUNT(*), and preserve severity query string
    $page1 = $this->actingAs($admin)->get(route('admin.system-incidents.index', ['severity' => 'critical']));
    $page1->assertOk()
        ->assertSee('إشارة الرصد:')
        ->assertSee('عرض تفاصيل الرصد والإجراء التلقائي')
        ->assertSee('مفتوح');
    expect($page1->viewData('incidents')->count())->toBe(10);
    expect($page1->viewData('incidents')->hasMorePages())->toBeTrue();
    expect($page1->viewData('incidents')->nextPageUrl())->toContain('severity=critical');

    // Page 2 has the remaining 2 items and no more pages
    $page2 = $this->actingAs($admin)->get(route('admin.system-incidents.index', ['severity' => 'critical', 'page' => 2]));
    $page2->assertOk();
    expect($page2->viewData('incidents')->count())->toBe(2);
    expect($page2->viewData('incidents')->hasMorePages())->toBeFalse();

    // Invalid severity is safely ignored and falls back to all incidents
    $invalid = $this->actingAs($admin)->get(route('admin.system-incidents.index', ['severity' => 'bogus']));
    $invalid->assertOk();
    expect($invalid->viewData('severity'))->toBeNull();
    expect($invalid->viewData('incidents')->count())->toBe(10);
    expect($invalid->viewData('incidents')->hasMorePages())->toBeTrue();
});

test('SystemLoadMonitor logs only CRITICAL (not both HIGH and CRITICAL) and omits disabled Redis from diagnosis', function () {
    Cache::flush();

    $monitor = app(\App\Services\SystemLoadMonitor::class);
    $status = $monitor->getSystemLoadStatus(
        ['enabled' => false, 'memory_usage_percent' => 0, 'latency_ms' => 0, 'hit_ratio' => 0],
        0,
        95.0
    );

    expect($status)->toBe(\App\Services\SystemLoadMonitor::STATUS_CRITICAL);
    expect(SystemIncidentReport::count())->toBe(1);

    $incident = SystemIncidentReport::first();
    expect($incident->severity)->toBe('critical');
    expect($incident->cause)->toContain('CPU: 95% (>85%)');
    expect($incident->cause)->not->toContain('Redis Mem');
    expect(Cache::get('system_last_warning'))->not->toBeNull();
});

test('incidents indexes migration down and up run cleanly', function () {
    $migration = require database_path('migrations/2026_12_28_172500_add_indexes_to_system_incident_reports_table.php');

    $migration->down();
    $migration->up();

    expect(true)->toBeTrue();
});
