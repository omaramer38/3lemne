<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SystemIncidentReport;
use Illuminate\Http\Request;

class IncidentController extends Controller
{
    public function index(Request $request)
    {
        $allowedSeverities = ['high', 'critical', 'fail-safe'];
        $severity = $request->query('severity');

        $query = SystemIncidentReport::query()
            ->select(['id', 'title', 'severity', 'cause', 'impact', 'system_response', 'final_outcome', 'resolved_at', 'created_at']);

        if (is_string($severity) && in_array($severity, $allowedSeverities, true)) {
            $query->where('severity', $severity);
        } else {
            $severity = null;
        }

        $incidents = $query->orderByDesc('created_at')
            ->orderByDesc('id')
            ->simplePaginate(10)
            ->withQueryString();

        return view('admin.system-incidents.index', compact('incidents', 'severity'));
    }
}
