<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Services\SystemLoadMonitor;

class SystemLoadControl
{
    public function handle(Request $request, Closure $next)
    {
        $start = microtime(true);
        $monitor = app(SystemLoadMonitor::class);

        $response = $next($request);

        // Record latency (sampled to avoid DB/file cache write thrashing on shared hosting)
        if ($response->getStatusCode() < 400) {
            $latencyMs = (microtime(true) - $start) * 1000;
            $isRedis = config('cache.default') === 'redis';
            $shouldSample = $isRedis
                ? ($latencyMs > 200 || mt_rand(1, 10) === 1)
                : ($latencyMs > 500 || mt_rand(1, 20) === 1);

            if ($shouldSample) {
                $monitor->recordLatency($latencyMs);
            }
        }

        return $response;
    }

    private function isCriticalRoute(Request $request): bool
    {
        // Don't block active quiz takers or admin dashboard operations
        return $request->is('q/*') ||
               $request->is('admin/*') ||
               $request->routeIs('public.quizzes.*');
    }
}
