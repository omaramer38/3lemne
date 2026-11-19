<?php

namespace App\Services;

use App\DTOs\SystemHealthDTO;
use Illuminate\Support\Facades\Cache;

class AdminObservabilityService
{
    private $monitor;

    public function __construct(SystemLoadMonitor $monitor)
    {
        $this->monitor = $monitor;
    }

    public function getSystemHealth(): SystemHealthDTO
    {
        return Cache::remember('admin_system_health', 5, function () {
            $metrics = $this->monitor->getCurrentMetrics();
            
            // Try to approximate active users (e.g., active sessions in last 5 mins if tracked)
            // Fallback to a safe query or 0 if not tracking
            $activeUsers = \Illuminate\Support\Facades\DB::table('sessions')
                ->where('last_activity', '>=', now()->subMinutes(5)->timestamp)
                ->count();

            return new SystemHealthDTO(
                $metrics['status'],
                $metrics['cpu_load'],
                $metrics['redis_memory_percent'],
                $metrics['redis_latency_ms'],
                $metrics['queue_size'],
                $metrics['redis_hit_ratio'],
                $activeUsers,
                $this->getLastWarningMessage()
            );
        });
    }

    private function getLastWarningMessage(): ?string
    {
        return Cache::get('system_last_warning');
    }
}
