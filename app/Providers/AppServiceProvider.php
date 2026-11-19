<?php

namespace App\Providers;

use App\Models\Question;
use App\Models\Session;
use App\Models\User;
use App\Models\Student;
use App\Models\Subject;
use App\Policies\QuestionBankPolicy;
use App\Policies\SessionPolicy;
use App\Policies\StudentPolicy;
use App\Policies\SubjectPolicy;
use Illuminate\Support\Facades\Gate;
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
    }
}

