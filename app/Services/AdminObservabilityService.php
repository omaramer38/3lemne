<?php

namespace App\Services;

use App\DTOs\SystemHealthDTO;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AdminObservabilityService
{
    private $monitor;

    public function __construct(SystemLoadMonitor $monitor)
    {
        $this->monitor = $monitor;
    }

    public function getSystemHealth(): SystemHealthDTO
    {
        return Cache::remember('admin_system_health', 10, function () {
            $metrics = $this->monitor->getCurrentMetrics();

            $activeUsers = 0;
            $sessionsTracked = config('session.driver') === 'database';

            if ($sessionsTracked) {
                try {
                    $activeUsers = DB::table(config('session.table', 'sessions'))
                        ->where('last_activity', '>=', now()->subMinutes(5)->timestamp)
                        ->count();
                } catch (\Throwable $e) {
                    $sessionsTracked = false;
                    Log::warning('Failed to count active database sessions.', [
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            return new SystemHealthDTO(
                $metrics['status'],
                $metrics['cpu_load'],
                $metrics['redis_memory_percent'],
                $metrics['redis_latency_ms'],
                $metrics['queue_size'],
                $metrics['redis_hit_ratio'],
                $activeUsers,
                $this->getLastWarningMessage(),
                (bool) ($metrics['redis_enabled'] ?? false),
                $sessionsTracked
            );
        });
    }

    private function getLastWarningMessage(): ?string
    {
        return Cache::get('system_last_warning');
    }
}
