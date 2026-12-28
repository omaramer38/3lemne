<?php

namespace App\Providers;

use App\Models\Question;
use App\Models\Session;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Student;
use App\Models\Subject;
use App\Policies\QuestionBankPolicy;
use App\Policies\SessionPolicy;
use App\Policies\StudentPolicy;
use App\Policies\SubjectPolicy;
use App\Services\SystemLoadMonitor;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Subject::class, SubjectPolicy::class);
        Gate::policy(Session::class, SessionPolicy::class);
        Gate::policy(Student::class, StudentPolicy::class);
        Gate::policy(Question::class, QuestionBankPolicy::class);
        Gate::define('viewAdminDashboard', fn (User $user) => $user->isAdmin());

        View::composer('layouts.admin', function ($view): void {
            $pendingSubscriptionsCount = 0;
            try {
                $pendingSubscriptionsCount = Cache::remember(
                    'admin_pending_subscriptions_count',
                    60,
                    fn () => Subscription::where('status', 'pending')->count()
                );
            } catch (\Throwable $e) {
                Log::warning('Failed to load pending subscriptions count for admin layout.', [
                    'error' => $e->getMessage(),
                ]);
            }

            $viewData = $view->getData();
            $systemStatus = $viewData['systemStatus'] ?? $viewData['healthDto']->status ?? null;
            $quizzesPaused = $viewData['quizzesPaused'] ?? $viewData['isQuizPaused'] ?? null;

            if ($systemStatus === null || $quizzesPaused === null) {
                try {
                    $monitor = app(SystemLoadMonitor::class);
                    $systemStatus ??= $monitor->getSystemLoadStatus();
                    $quizzesPaused ??= $monitor->isQuizPaused();
                } catch (\Throwable $e) {
                    $systemStatus ??= SystemLoadMonitor::STATUS_NORMAL;
                    $quizzesPaused ??= false;
                    Log::warning('Failed to load system status for admin layout.', [
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            $view->with([
                'pendingSubscriptionsCount' => $pendingSubscriptionsCount,
                'adminSystemStatus' => $systemStatus,
                'adminQuizzesPaused' => $quizzesPaused,
            ]);
        });
    }
}

