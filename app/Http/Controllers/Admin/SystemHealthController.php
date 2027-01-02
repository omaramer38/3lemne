<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminObservabilityService;
use App\Services\SystemLoadMonitor;
use Illuminate\Http\Request;

class SystemHealthController extends Controller
{
    public function __construct(
        private AdminObservabilityService $observabilityService,
        private SystemLoadMonitor $monitor
    ) {}

    public function index(Request $request)
    {
        $healthDto = $this->observabilityService->getSystemHealth();

        if ($request->expectsJson()) {
            return response()->json($healthDto->toArray());
        }

        $isQuizPaused = $this->monitor->isQuizPaused();

        return view('admin.system-health.index', compact('healthDto', 'isQuizPaused'));
    }

    public function pauseQuizzes()
    {
        $this->monitor->setQuizMode('paused');

        return redirect()->back()->with('success', __('Quiz entry has been paused.'));
    }

    public function resumeQuizzes()
    {
        if (config('app.quiz_mode') === 'paused') {
            return redirect()->back()->with('error', __('Quiz entry is forced to paused by QUIZ_MODE environment configuration.'));
        }

        $this->monitor->setQuizMode('normal');

        return redirect()->back()->with('success', __('Quiz entry has been resumed.'));
    }
}
