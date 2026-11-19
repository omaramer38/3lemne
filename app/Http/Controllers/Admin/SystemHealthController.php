<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminObservabilityService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class SystemHealthController extends Controller
{
    private $observabilityService;

    public function __construct(AdminObservabilityService $observabilityService)
    {
        $this->observabilityService = $observabilityService;
        $this->middleware('role:admin'); // Assuming role:admin middleware exists
    }

    public function index(Request $request)
    {
        $healthDto = $this->observabilityService->getSystemHealth();

        if ($request->expectsJson()) {
            return response()->json($healthDto->toArray());
        }

        return view('admin.system-health.index', compact('healthDto'));
    }

    public function pauseQuizzes()
    {
        app(\App\Services\SystemLoadMonitor::class)->setQuizMode('paused');
        return redirect()->back()->with('success', __('Quiz entry has been paused.'));
    }

    public function resumeQuizzes()
    {
        app(\App\Services\SystemLoadMonitor::class)->setQuizMode('normal');
        return redirect()->back()->with('success', __('Quiz entry has been resumed.'));
    }
}
