<?php

namespace App\Services;

use App\Models\SystemIncidentReport;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class IncidentSummaryService
{
    /**
     * Report an incident, avoiding database spam by using an atomic cooldown lock.
     *
     * @param string $title Short human-readable title
     * @param string $severity 'high', 'critical', 'fail-safe'
     * @param string $cause Root technical reasons
     * @param string $impact What the user/system experienced
     * @param string $systemResponse What SystemLoadMonitor did
     */
    public function reportIncident(string $title, string $severity, string $cause, string $impact, string $systemResponse): void
    {
        $cacheKey = 'incident_cooldown_' . md5($title . $severity);

        // Atomic cooldown lock: 10 minutes for similar incidents to avoid duplicate DB writes under load
        if (!Cache::add($cacheKey, true, 600)) {
            return;
        }

        try {
            SystemIncidentReport::create([
                'title'           => $title,
                'severity'        => $severity,
                'cause'           => $cause,
                'impact'          => $impact,
                'system_response' => $systemResponse,
                'final_outcome'   => 'System applied self-healing thresholds.',
                'resolved_at'     => null,
            ]);
        } catch (\Throwable $e) {
            Cache::forget($cacheKey);
            Log::warning('Failed to persist system incident report.', [
                'title' => $title,
                'severity' => $severity,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
