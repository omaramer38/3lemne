<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Services\SystemLoadMonitor;

class SystemLoadControl
{
    public function handle(Request $request, Closure $next)
    {
        // Admin and active quiz emergency paths get top priority with zero latency-logging overhead
        if ($this->isCriticalRoute($request)) {
            return $next($request);
        }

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
        // Never add cache-write overhead to admin emergency controls or active quiz routes
        return $request->is('admin') ||
               $request->is('admin/*') ||
               $request->is('q/*') ||
               $request->routeIs('public.quizzes.*');
    }
}
