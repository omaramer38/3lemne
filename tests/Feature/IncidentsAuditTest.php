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

test('incidents indexes migration down and up run cleanly', function () {
    $migration = require database_path('migrations/2026_12_28_172500_add_indexes_to_system_incident_reports_table.php');

    $migration->down();
    $migration->up();

    expect(true)->toBeTrue();
});
