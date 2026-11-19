<?php

namespace App\Services;

use App\Models\SystemIncidentReport;
use Illuminate\Support\Facades\Cache;

class IncidentSummaryService
{
    /**
     * Report an incident, avoiding database spam by using a cooldown lock.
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
        
        // Cooldown period: 10 minutes for similar incidents to avoid spamming the DB
        if (Cache::has($cacheKey)) {
            return;
        }

        SystemIncidentReport::create([
            'title'           => $title,
            'severity'        => $severity,
            'cause'           => $cause,
            'impact'          => $impact,
            'system_response' => $systemResponse,
            'final_outcome'   => 'System applied self-healing thresholds.',
            'resolved_at'     => null,
        ]);

        Cache::put($cacheKey, true, 600); // 10 minutes cooldown
    }
}
