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
        $status = $monitor->getSystemLoadStatus();

        if ($status === SystemLoadMonitor::STATUS_CRITICAL && !$this->isCriticalRoute($request)) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'System is currently under heavy load. Read-only mode active.'], 503);
            }
            abort(503, 'النظام تحت ضغط عالٍ حالياً. يرجى المحاولة بعد قليل.');
        }

        $response = $next($request);

        // Record latency (sampled or when unusually high to avoid cache write thrashing)
        if ($response->getStatusCode() < 400) {
            $latencyMs = (microtime(true) - $start) * 1000;
            if ($latencyMs > 200 || mt_rand(1, 10) === 1) {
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
