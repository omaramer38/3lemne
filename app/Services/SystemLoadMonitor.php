<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class SystemLoadMonitor
{
    public const STATUS_NORMAL = 'normal';
    public const STATUS_HIGH = 'high';
    public const STATUS_CRITICAL = 'critical';

    public function getSystemLoadStatus(?array $redisMetrics = null, ?int $queueLength = null, ?float $cpuLoad = null): string
    {
        $cached = Cache::get('cached_system_load_status');
        if ($cached !== null) {
            return $cached;
        }

        $cpuLoad ??= $this->getCpuLoad();
        $requestLatency = $this->getAverageLatency();
        $redisMetrics ??= $this->getRedisMetrics();
        $queueLength ??= \Illuminate\Support\Facades\Queue::size();

        $redisEnabled = (bool) ($redisMetrics['enabled'] ?? false);
        $redisMem = $redisEnabled ? (float) ($redisMetrics['memory_usage_percent'] ?? 0) : 0.0;

        // Evaluate CRITICAL thresholds FIRST so we never log both HIGH and CRITICAL for the same event
        $criticalReasons = [];
        if ($cpuLoad > 85) {
            $criticalReasons[] = 'CPU: ' . round($cpuLoad, 2) . '% (>85%)';
        }
        if ($requestLatency > 2000) {
            $criticalReasons[] = 'Avg Latency: ' . round($requestLatency, 2) . 'ms (>2000ms)';
        }
        if ($redisEnabled && $redisMem > 90) {
            $criticalReasons[] = 'Redis Mem: ' . round($redisMem, 2) . '% (>90%)';
        }
        if ($queueLength > 1000) {
            $criticalReasons[] = "Queue: {$queueLength} (>1000)";
        }

        $highReasons = [];
        if (empty($criticalReasons)) {
            if ($cpuLoad > 65) {
                $highReasons[] = 'CPU: ' . round($cpuLoad, 2) . '% (>65%)';
            }
            if ($requestLatency > 800) {
                $highReasons[] = 'Avg Latency: ' . round($requestLatency, 2) . 'ms (>800ms)';
            }
            if ($redisEnabled && $redisMem > 80) {
                $highReasons[] = 'Redis Mem: ' . round($redisMem, 2) . '% (>80%)';
            }
        }

        $status = self::STATUS_NORMAL;

        if (!empty($criticalReasons)) {
            $status = self::STATUS_CRITICAL;
            $cause = implode(', ', $criticalReasons);
            if ($redisEnabled) {
                $cause .= ' | Redis Latency: ' . round((float) ($redisMetrics['latency_ms'] ?? 0), 2) . 'ms';
            }

            if (Cache::add('system_critical_load_reported', true, 120)) {
                \Illuminate\Support\Facades\Log::critical('System Load CRITICAL', [
                    'reasons' => $criticalReasons,
                    'cpu' => round($cpuLoad, 2),
                    'latency' => round($requestLatency, 2),
                    'queue' => $queueLength,
                    'redis_enabled' => $redisEnabled,
                    'redis_memory' => round($redisMem, 2),
                ]);

                Cache::put(
                    'system_last_warning',
                    __('Critical system load detected at :time', ['time' => now()->toDateTimeString()]),
                    3600
                );

                app(\App\Services\IncidentSummaryService::class)->reportIncident(
                    'Critical System Overload',
                    'critical',
                    $cause,
                    'System is dangerously overloaded. Risk of DB locks and request timeouts.',
                    'Status set to CRITICAL. New heavy jobs delayed. TTL massively scaled.'
                );
            }
        } elseif (!empty($highReasons)) {
            $status = self::STATUS_HIGH;
            $cause = implode(', ', $highReasons);

            if (Cache::add('system_high_load_reported', true, 300)) {
                \Illuminate\Support\Facades\Log::warning('System Load HIGH', [
                    'reasons' => $highReasons,
                    'cpu' => round($cpuLoad, 2),
                    'latency' => round($requestLatency, 2),
                    'redis_enabled' => $redisEnabled,
                    'redis_memory' => round($redisMem, 2),
                ]);

                Cache::put(
                    'system_last_warning',
                    __('High system load detected at :time', ['time' => now()->toDateTimeString()]),
                    3600
                );

                app(\App\Services\IncidentSummaryService::class)->reportIncident(
                    'High System Load Detected',
                    'high',
                    $cause,
                    'System is experiencing stress. Dynamic TTL increased to reduce DB load.',
                    'Status set to HIGH. Caching durations extended.'
                );
            }
        }

        // Apply self-healing rules based on thresholds
        $this->applySelfHealing($redisMetrics, $queueLength);

        Cache::put('cached_system_load_status', $status, 5);

        return $status;
    }

    private function applySelfHealing($redisMetrics, $queueLength): void
    {
        $redisEnabled = (bool) ($redisMetrics['enabled'] ?? false);

        // Memory > 90%: EMERGENCY -> reduce non-critical cache writes
        if ($redisEnabled && ($redisMetrics['memory_usage_percent'] ?? 0) > 90) {
            Cache::put('emergency_cache_mode', true, 60);

            // Self-heal: flush low-priority analytics and dashboard caches to save memory
            Cache::forget('admin_dashboard_stats');
            Cache::forget('teacher_performance_analytics');
        } elseif (Cache::has('emergency_cache_mode')) {
            Cache::forget('emergency_cache_mode');
        }

        // Latency > 50ms: Degraded Caching Mode -> Fallback to DB for critical reads
        if ($redisEnabled && ($redisMetrics['latency_ms'] ?? 0) > 50) {
            Cache::put('degraded_cache_mode', true, 30);
        } elseif (Cache::has('degraded_cache_mode')) {
            Cache::forget('degraded_cache_mode');
        }

        // Queue > 1000: Move new heavy jobs to delayed, alert admin (atomic cooldown lock)
        if ($queueLength > 1000) {
            Cache::put('heavy_jobs_delayed', true, 120);

            if (Cache::add('alert_sent_queue_length', true, 600)) {
                $this->notifyAdmins('Queue length exceeded safe limit (1000 jobs). Delaying new heavy jobs.', 'Queue Length', (string) $queueLength);
            }
        } elseif (Cache::has('heavy_jobs_delayed')) {
            Cache::forget('heavy_jobs_delayed');
        }
    }

    public function getDynamicTTL(int $baseTTLSeconds): int
    {
        $status = $this->getSystemLoadStatus();
        
        if ($status === self::STATUS_CRITICAL) {
            // In critical mode, heavily increase cache TTLs to avoid DB querying
            return $baseTTLSeconds * 5; 
        }

        if ($status === self::STATUS_HIGH) {
            // Increase TTL by 2x under high load
            return $baseTTLSeconds * 2;
        }

        return $baseTTLSeconds;
    }

    public function isEmergencyCacheMode(): bool
    {
        return (bool) Cache::get('emergency_cache_mode', false);
    }

    public function isDegradedCacheMode(): bool
    {
        return (bool) Cache::get('degraded_cache_mode', false);
    }

    public function shouldDelayHeavyJobs(): bool
    {
        return (bool) Cache::get('heavy_jobs_delayed', false);
    }

    public function isQuizPaused(): bool
    {
        // 1. Config Check (Highest Priority — safe with php artisan config:cache)
        $envMode = config('app.quiz_mode');
        if ($envMode === 'paused') {
            return true;
        }
        if ($envMode === 'normal') {
            return false;
        }

        // 2. File Lock Check
        $lockFile = storage_path('framework/quiz.lock');
        if (file_exists($lockFile)) {
            return true;
        }

        // 3. Cache/Redis Check with FAIL-SAFE default
        try {
            // Default to 'normal' if key not found (Fail-Open for small/medium installs)
            $cachedMode = Cache::get('system_quiz_mode', 'normal');
            return $cachedMode === 'paused';
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::critical('Quiz Pause System Error: ' . $e->getMessage());

            try {
                $driver = (string) config('cache.default', 'unknown');
                app(\App\Services\IncidentSummaryService::class)->reportIncident(
                    'Fail-Safe Mode Activated (Cache Failure)',
                    'fail-safe',
                    "Cache Driver ({$driver}) Exception: " . $e->getMessage(),
                    'System could not verify quiz_mode state from cache.',
                    'Failed open to normal mode (unless manual lock file exists) to avoid blocking students unnecessarily.'
                );
            } catch (\Throwable $e2) {
                // Ignore if DB is also down to prevent crash loop
            }

            // If Redis/Cache fails completely, FAIL-SAFE to normal unless manually locked
            return false;
        }
    }

    public function setQuizMode(string $mode): void
    {
        if (in_array($mode, ['normal', 'paused'])) {
            try {
                Cache::forever('system_quiz_mode', $mode);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('Failed to set quiz_mode cache: ' . $e->getMessage());
            }

            // Sync with file lock for persistency
            $lockFile = storage_path('framework/quiz.lock');
            if ($mode === 'paused') {
                if (file_put_contents($lockFile, 'paused') === false) {
                    \Illuminate\Support\Facades\Log::warning('Failed to write quiz lock file.', [
                        'path' => $lockFile,
                    ]);
                }
            } else {
                if (file_exists($lockFile) && !unlink($lockFile)) {
                    \Illuminate\Support\Facades\Log::warning('Failed to remove quiz lock file.', [
                        'path' => $lockFile,
                    ]);
                }
            }

            Cache::forget('cached_system_load_status');
            Cache::forget('admin_system_health');
        }
    }

    private function getRedisMetrics(): array
    {
        // Default metrics when Redis isn't configured or reachable
        $metrics = [
            'enabled' => false,
            'memory_usage_percent' => 0,
            'hit_ratio' => 0,
            'latency_ms' => 0,
        ];

        try {
            $usesRedis = config('cache.default') === 'redis' || config('queue.default') === 'redis';
            if (!$usesRedis || (!class_exists('Redis') && !interface_exists('Redis'))) {
                return $metrics;
            }

            $redis = \Illuminate\Support\Facades\Redis::connection();
            
            // Measure latency
            $start = microtime(true);
            $redis->ping();
            $metrics['enabled'] = true;
            $metrics['latency_ms'] = (microtime(true) - $start) * 1000;

            // Memory usage (approximate maxmemory vs used_memory)
            $memoryInfo = $redis->info('memory');
            $usedMemory = $memoryInfo['used_memory'] ?? 0;
            $maxMemory = $memoryInfo['maxmemory'] ?? 0;

            if ($maxMemory > 0) {
                $metrics['memory_usage_percent'] = ($usedMemory / $maxMemory) * 100;
            } else {
                // If maxmemory is 0 (no limit), we can't easily calculate %, so we assume safe unless OS says otherwise
                $metrics['memory_usage_percent'] = 0; 
            }

            // Hit/Miss ratio
            $statsInfo = $redis->info('stats');
            $hits = $statsInfo['keyspace_hits'] ?? 0;
            $misses = $statsInfo['keyspace_misses'] ?? 0;
            $total = $hits + $misses;

            if ($total > 0) {
                $metrics['hit_ratio'] = ($hits / $total) * 100;
            }

        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Redis Monitoring Error: ' . $e->getMessage());
        }

        return $metrics;
    }

    private function notifyAdmins(string $message, string $metric, string $value): void
    {
        // Defer alert dispatch until after HTTP response so slow SMTP never stalls live requests
        app()->terminating(function () use ($message, $metric, $value): void {
            try {
                $admins = \App\Models\User::where('role', 'admin')->get();
                $notification = new \App\Notifications\SystemAlertNotification($message, $metric, $value);

                // Send to Database for dashboard
                \Illuminate\Support\Facades\Notification::send($admins, clone $notification);

                // Send to Dynamic Admin Email
                if ($email = \App\Services\AdminConfig::getAlertEmail()) {
                    \Illuminate\Support\Facades\Notification::route('mail', $email)->notify($notification);
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Failed to dispatch system overload admin notification.', [
                    'metric' => $metric,
                    'error' => $e->getMessage(),
                ]);
            }
        });
    }

    public function getCurrentMetrics(): array
    {
        $cpuLoad = $this->getCpuLoad();
        $redisMetrics = $this->getRedisMetrics();
        $queueSize = \Illuminate\Support\Facades\Queue::size();

        return [
            'status' => $this->getSystemLoadStatus($redisMetrics, $queueSize, $cpuLoad),
            'cpu_load' => $cpuLoad,
            'redis_enabled' => (bool) ($redisMetrics['enabled'] ?? false),
            'redis_memory_percent' => $redisMetrics['memory_usage_percent'],
            'redis_latency_ms' => $redisMetrics['latency_ms'],
            'redis_hit_ratio' => $redisMetrics['hit_ratio'],
            'queue_size' => $queueSize,
        ];
    }

    private function getCpuLoad(): float
    {
        if (function_exists('sys_getloadavg')) {
            $load = sys_getloadavg();
            if (is_array($load) && count($load) > 0) {
                $cores = $this->getCpuCoreCount();
                return ($load[0] / $cores) * 100;
            }
        }
        return 0;
    }

    private function getCpuCoreCount(): int
    {
        $windowsCores = (int) ($_SERVER['NUMBER_OF_PROCESSORS'] ?? $_ENV['NUMBER_OF_PROCESSORS'] ?? 0);
        if ($windowsCores > 0) {
            return $windowsCores;
        }

        $cpuInfoPath = '/proc/cpuinfo';
        if (is_readable($cpuInfoPath)) {
            $cpuInfo = file_get_contents($cpuInfoPath);
            $coreCount = substr_count((string) $cpuInfo, 'processor');

            if ($coreCount > 0) {
                return $coreCount;
            }
        }

        return 4;
    }

    private function getAverageLatency(): float
    {
        return (float) Cache::get('system_avg_latency_ms', 0);
    }

    public function recordLatency(float $milliseconds): void
    {
        $current = (float) Cache::get('system_avg_latency_ms', 0);
        
        if ($current === 0.0) {
            // Prevent a single slow wake-up request from causing an instant 503 lockout
            // Cap the first request's impact to a safe baseline (e.g., 500ms)
            $newAvg = min($milliseconds, 500);
        } else {
            $newAvg = ($current * 0.9) + ($milliseconds * 0.1);
        }
        
        Cache::put('system_avg_latency_ms', $newAvg, 60);
    }
}
