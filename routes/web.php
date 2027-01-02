<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\PlanController;
use App\Http\Controllers\Admin\TeacherController;
use App\Http\Controllers\LandingPageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SubjectController;
use App\Http\Controllers\SubscriptionCheckoutController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\TeacherScheduleController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\PlaylistController;
use App\Http\Controllers\QuestionBankController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\AssignmentController;
use App\Http\Controllers\StudentPlaylistController;
use App\Http\Controllers\StudentQuizController;
use App\Http\Controllers\StudentAssignmentController;
use App\Http\Controllers\StudentProfileController;
use App\Http\Controllers\Auth\StudentAuthController;
use App\Http\Controllers\PublicQuizController;
use App\Http\Controllers\PublicVideoController;
use App\Http\Controllers\ImageProxyController;
use Illuminate\Support\Facades\Route;

Route::get('/', LandingPageController::class)->name('landing');
Route::view('/about', 'pages.about')->name('about');
Route::view('/contact', 'pages.contact')->name('contact');
Route::view('/privacy-policy', 'pages.privacy')->name('privacy');
Route::view('/terms-of-service', 'pages.terms')->name('terms');

// ─── Student Auth (phone + password login directly on students table) ────────
Route::middleware('guest:student')->group(function () {
    Route::get('/student/login', [StudentAuthController::class, 'showLogin'])->name('student.login');
    Route::post('/student/login', [StudentAuthController::class, 'login'])->middleware('throttle:30,1');
});
Route::post('/student/logout', [StudentAuthController::class, 'logout'])->name('student.logout')->middleware('auth:student');

// ─── Student Portal (normalized auth:student guard — zero users duplication) ───
Route::middleware('auth:student')->group(function () {
    Route::get('/student/dashboard', [\App\Http\Controllers\StudentDashboardController::class, 'index'])->name('student.dashboard')->middleware('throttle:60,1');
    Route::get('/my-subjects/{subject}', [\App\Http\Controllers\StudentDashboardController::class, 'showSubject'])->name('student.subjects.show')->middleware('throttle:60,1');
    Route::get('/my-materials/{material}/download', [\App\Http\Controllers\StudentDashboardController::class, 'downloadMaterial'])->name('student.materials.download')->middleware('throttle:60,1');
    Route::get('/subjects/{subject}/my-quizzes', [StudentQuizController::class, 'list'])->name('student.quizzes.list')->middleware('throttle:60,1');
    Route::post('/subjects/{subject}/my-quizzes/{quiz}/start', [StudentQuizController::class, 'start'])->name('quizzes.start')->middleware('throttle:15,1');
    Route::get('/subjects/{subject}/my-quizzes/{quiz}/attempt/{attempt}', [StudentQuizController::class, 'take'])->name('quizzes.take')->middleware('throttle:60,1');
    Route::post('/subjects/{subject}/my-quizzes/{quiz}/attempt/{attempt}/submit', [StudentQuizController::class, 'submit'])->name('quizzes.submit')->middleware('throttle:20,1');
    Route::get('/subjects/{subject}/my-quizzes/{quiz}/attempt/{attempt}/result', [StudentQuizController::class, 'result'])->name('quizzes.result')->middleware('throttle:60,1');

    // Student assignments
    Route::get('/subjects/{subject}/my-assignments', [StudentAssignmentController::class, 'index'])->name('student.assignments.index')->middleware('throttle:60,1');
    Route::get('/subjects/{subject}/my-assignments/{assignment}', [StudentAssignmentController::class, 'show'])->name('student.assignments.show')->middleware('throttle:60,1');
    Route::post('/subjects/{subject}/my-assignments/{assignment}/submit', [StudentAssignmentController::class, 'submit'])->name('student.assignments.submit')->middleware('throttle:10,1');
    Route::get('/subjects/{subject}/my-assignments/{assignment}/attachment', [StudentAssignmentController::class, 'downloadAttachment'])->name('student.assignments.attachment')->middleware('throttle:30,1');
    Route::get('/subjects/{subject}/my-assignments/{assignment}/my-submission', [StudentAssignmentController::class, 'downloadMySubmission'])->name('student.assignments.my-submission')->middleware('throttle:30,1');

    // Student profile & analytics
    Route::get('/student/profile', [StudentProfileController::class, 'index'])->name('student.profile')->middleware('throttle:60,1');
    Route::put('/student/profile/password', [StudentProfileController::class, 'updatePassword'])->name('student.profile.password')->middleware('throttle:5,1');
    Route::get('/student/profile/export-pdf', [StudentProfileController::class, 'exportPdf'])->name('student.profile.export-pdf')->middleware('throttle:10,1');
});

// Shared authenticated certificate PDF download (teacher, student, or admin)
Route::get('/certificates/download/{certificate}', [\App\Http\Controllers\CertificateController::class, 'download'])
    ->middleware('auth:web,student')
    ->name('certificates.download');

Route::middleware('auth')->get('/dashboard', function () {
    $user = auth()->user();

    return match ($user->role) {
        'admin' => redirect()->route('admin.dashboard'),
        'student' => redirect()->route('student.dashboard'),
        default => redirect()->route('subjects.index'),
    };
})->name('dashboard');

Route::get('/plans/{plan}/subscribe', [SubscriptionCheckoutController::class, 'show'])->name('checkout.show');
Route::post('/plans/{plan}/subscribe', [SubscriptionCheckoutController::class, 'checkout'])->name('checkout.store')->middleware('throttle:5,1');
Route::get('/subscriptions/{subscription}/result', [SubscriptionCheckoutController::class, 'result'])->name('checkout.result');

Route::get('/q/{token}', [PublicQuizController::class, 'entry'])->name('public.quizzes.entry')->middleware('throttle:60,1');
Route::post('/q/{token}/verify', [PublicQuizController::class, 'verify'])->name('public.quizzes.verify')->middleware('throttle:10,1');
Route::get('/q/{token}/attempt/{attemptToken}', [PublicQuizController::class, 'take'])->name('public.quizzes.take')->middleware('throttle:60,1');
Route::post('/q/{token}/attempt/{attemptToken}/submit', [PublicQuizController::class, 'submit'])->name('public.quizzes.submit')->middleware('throttle:10,1');
Route::get('/q/{token}/attempt/{attemptToken}/result', [PublicQuizController::class, 'result'])->name('public.quizzes.result')->middleware('throttle:60,1');

Route::get('/v/{token}', [PublicVideoController::class, 'entry'])->name('public.videos.entry');
Route::post('/v/{token}/verify', [PublicVideoController::class, 'verify'])->name('public.videos.verify')->middleware('throttle:10,1');
Route::get('/v/{token}/watch', [PublicVideoController::class, 'watch'])->name('public.videos.watch');
Route::get('/student/playlists/{playlist}', [StudentPlaylistController::class, 'show'])->name('student.playlists.show')->middleware('throttle:60,1');
Route::post('/student/playlists/{playlist}/verify', [StudentPlaylistController::class, 'verify'])->name('student.playlists.verify')->middleware('throttle:10,1');
Route::get('/student/materials/{material}/watch', [StudentPlaylistController::class, 'watch'])->name('student.materials.watch')->middleware('throttle:30,1');

Route::post('/set-locale/{locale}', [\App\Http\Controllers\PreferenceController::class, 'setLocale'])
    ->middleware('throttle:20,1')
    ->name('set-locale');
Route::post('/set-theme/{theme}', [\App\Http\Controllers\PreferenceController::class, 'setTheme'])
    ->middleware('throttle:20,1')
    ->name('set-theme');

// Public image proxy — serves files from storage/app/public without needing a symlink.
// Security is enforced inside ImageProxyController (directory whitelist + MIME check).
Route::get('/img/{path}', [ImageProxyController::class, 'serve'])
    ->where('path', '.*')
    ->name('img.serve');

Route::middleware(['auth', 'verified'])->group(function () {
    // Admin routes
    Route::middleware(['role:admin', 'throttle:120,1'])
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
            Route::get('/system-health', [\App\Http\Controllers\Admin\SystemHealthController::class, 'index'])->name('system-health');
            Route::post('/system-health/pause-quizzes', [\App\Http\Controllers\Admin\SystemHealthController::class, 'pauseQuizzes'])->name('system-health.pause')->middleware('throttle:15,1');
            Route::post('/system-health/resume-quizzes', [\App\Http\Controllers\Admin\SystemHealthController::class, 'resumeQuizzes'])->name('system-health.resume')->middleware('throttle:15,1');
            
            Route::get('/system-incidents', [\App\Http\Controllers\Admin\IncidentController::class, 'index'])->name('system-incidents.index');
            Route::get('/analytics/teachers', [\App\Http\Controllers\Admin\AnalyticsController::class, 'teachers'])->name('analytics.teachers');
            Route::resource('teachers', TeacherController::class)->except(['store', 'update', 'destroy']);
            Route::post('teachers', [TeacherController::class, 'store'])->name('teachers.store')->middleware('throttle:30,1');
            Route::match(['put', 'patch'], 'teachers/{teacher}', [TeacherController::class, 'update'])->name('teachers.update')->middleware('throttle:30,1');
            Route::delete('teachers/{teacher}', [TeacherController::class, 'destroy'])->name('teachers.destroy')->middleware('throttle:20,1');
            Route::resource('plans', PlanController::class)->except(['show', 'store', 'update', 'destroy']);
            Route::post('plans', [PlanController::class, 'store'])->name('plans.store')->middleware('throttle:30,1');
            Route::match(['put', 'patch'], 'plans/{plan}', [PlanController::class, 'update'])->name('plans.update')->middleware('throttle:30,1');
            Route::delete('plans/{plan}', [PlanController::class, 'destroy'])->name('plans.destroy')->middleware('throttle:20,1');
            Route::patch('/plans/{plan}/toggle', [PlanController::class, 'toggleStatus'])->name('plans.toggle')->middleware('throttle:30,1');
            Route::post('/plans/{plan}/duplicate', [PlanController::class, 'duplicate'])->name('plans.duplicate')->middleware('throttle:20,1');
            Route::get('coupons', [CouponController::class, 'index'])->name('coupons.index');
            Route::get('coupons/create', [CouponController::class, 'create'])->name('coupons.create');
            Route::post('coupons', [CouponController::class, 'store'])->name('coupons.store')->middleware('throttle:30,1');
            Route::get('coupons/{coupon}/edit', [CouponController::class, 'edit'])->name('coupons.edit');
            Route::put('coupons/{coupon}', [CouponController::class, 'update'])->name('coupons.update')->middleware('throttle:30,1');
            Route::patch('coupons/{coupon}/toggle', [CouponController::class, 'toggleStatus'])->name('coupons.toggle')->middleware('throttle:30,1');
            Route::delete('coupons/{coupon}', [CouponController::class, 'destroy'])->name('coupons.destroy')->middleware('throttle:20,1');
            Route::get('announcements', [\App\Http\Controllers\Admin\AnnouncementController::class, 'index'])->name('announcements.index');
            Route::get('announcements/teachers-search', [\App\Http\Controllers\Admin\AnnouncementController::class, 'searchTeachers'])->name('announcements.teachers-search')->middleware('throttle:60,1');
            Route::get('announcements/{announcement}/users', [\App\Http\Controllers\Admin\AnnouncementController::class, 'targetedUsers'])->name('announcements.users')->middleware('throttle:60,1');
            Route::post('announcements', [\App\Http\Controllers\Admin\AnnouncementController::class, 'store'])->name('announcements.store')->middleware('throttle:30,1');
            Route::put('announcements/{announcement}', [\App\Http\Controllers\Admin\AnnouncementController::class, 'update'])->name('announcements.update')->middleware('throttle:30,1');
            Route::patch('announcements/{announcement}/toggle', [\App\Http\Controllers\Admin\AnnouncementController::class, 'toggleStatus'])->name('announcements.toggle')->middleware('throttle:30,1');
            Route::delete('announcements/{announcement}', [\App\Http\Controllers\Admin\AnnouncementController::class, 'destroy'])->name('announcements.destroy')->middleware('throttle:20,1');
            Route::get('tutorials', [\App\Http\Controllers\Admin\SystemTutorialController::class, 'index'])->name('tutorials.index');
            Route::get('tutorials/teachers-search', [\App\Http\Controllers\Admin\SystemTutorialController::class, 'searchTeachers'])->name('tutorials.teachers-search')->middleware('throttle:60,1');
            Route::get('tutorials/create', [\App\Http\Controllers\Admin\SystemTutorialController::class, 'create'])->name('tutorials.create');
            Route::post('tutorials', [\App\Http\Controllers\Admin\SystemTutorialController::class, 'store'])->name('tutorials.store')->middleware('throttle:30,1');
            Route::get('tutorials/{tutorial}/edit', [\App\Http\Controllers\Admin\SystemTutorialController::class, 'edit'])->name('tutorials.edit');
            Route::match(['put', 'patch'], 'tutorials/{tutorial}', [\App\Http\Controllers\Admin\SystemTutorialController::class, 'update'])->name('tutorials.update')->middleware('throttle:30,1');
            Route::patch('tutorials/{tutorial}/toggle', [\App\Http\Controllers\Admin\SystemTutorialController::class, 'toggleStatus'])->name('tutorials.toggle')->middleware('throttle:30,1');
            Route::delete('tutorials/{tutorial}', [\App\Http\Controllers\Admin\SystemTutorialController::class, 'destroy'])->name('tutorials.destroy')->middleware('throttle:20,1');
            
            // Platform management
            Route::get('/quizzes', [\App\Http\Controllers\Admin\PlatformController::class, 'quizzes'])->name('platform.quizzes');
            Route::get('/quizzes/teachers-search', [\App\Http\Controllers\Admin\PlatformController::class, 'searchQuizTeachers'])->name('platform.quizzes.teachers-search')->middleware('throttle:60,1');
            Route::get('/assignments', [\App\Http\Controllers\Admin\PlatformController::class, 'assignments'])->name('platform.assignments');
            Route::post('/assignments/access-settings', [\App\Http\Controllers\Admin\PlatformController::class, 'updateAssignmentsAccess'])->name('platform.assignments.access')->middleware('throttle:20,1');
            Route::get('/assignments/export-dataset', [\App\Http\Controllers\Admin\PlatformController::class, 'exportAssignmentsDataset'])->name('platform.assignments.export')->middleware('throttle:10,1');
            Route::get('/assignments/{assignment}', [\App\Http\Controllers\Admin\PlatformController::class, 'assignmentDetails'])->name('platform.assignments.show');
            Route::get('/assignments/{assignment}/submissions/{submission}/file', [\App\Http\Controllers\Admin\PlatformController::class, 'previewAssignmentSubmission'])->name('platform.assignments.submissions.file')->middleware('throttle:60,1');
            Route::get('/quizzes/{quiz}', [\App\Http\Controllers\Admin\PlatformController::class, 'quizDetails'])->name('platform.quizzes.show');
            Route::get('/quizzes/{quiz}/analysis', [\App\Http\Controllers\Admin\PlatformController::class, 'quizAnalysis'])->name('platform.quizzes.analysis');
            Route::get('/quizzes/{quiz}/attempts/{attempt}', [\App\Http\Controllers\Admin\PlatformController::class, 'quizAttemptDetails'])->name('platform.quizzes.attempts.show');
            Route::patch('/quizzes/{quiz}/toggle', [\App\Http\Controllers\Admin\PlatformController::class, 'toggleQuizStatus'])->name('platform.quizzes.toggle')->middleware('throttle:30,1');
            Route::post('/quizzes/{quiz}/reset', [\App\Http\Controllers\Admin\PlatformController::class, 'resetQuizAttempts'])->name('platform.quizzes.reset')->middleware('throttle:15,1');
            Route::delete('/quizzes/{quiz}', [\App\Http\Controllers\Admin\PlatformController::class, 'destroyQuiz'])->name('platform.quizzes.destroy')->middleware('throttle:20,1');
            Route::get('/materials', [\App\Http\Controllers\Admin\PlatformController::class, 'materials'])->name('platform.materials');
            Route::get('/materials/{material}/preview', [\App\Http\Controllers\Admin\PlatformController::class, 'previewMaterial'])->name('platform.materials.preview');
            Route::patch('/materials/{material}/toggle', [\App\Http\Controllers\Admin\PlatformController::class, 'toggleMaterialStatus'])->name('platform.materials.toggle')->middleware('throttle:30,1');
            Route::post('/settings/toggle-video-system', [\App\Http\Controllers\Admin\PlatformController::class, 'toggleGlobalVideoSystem'])->name('platform.settings.toggleVideo')->middleware('throttle:15,1');
            Route::delete('/materials/{material}', [\App\Http\Controllers\Admin\PlatformController::class, 'destroyMaterial'])->name('platform.materials.destroy')->middleware('throttle:20,1');
            Route::get('/students', [\App\Http\Controllers\Admin\PlatformController::class, 'students'])->name('platform.students');
            Route::get('/students/{student}', [\App\Http\Controllers\Admin\PlatformController::class, 'studentDetails'])->name('platform.students.show');
            Route::get('/subjects', [\App\Http\Controllers\Admin\PlatformController::class, 'subjects'])->name('platform.subjects');
            
            Route::prefix('playlists')->name('platform.playlists.')->group(function () {
                Route::get('/', [\App\Http\Controllers\Admin\PlaylistManagementController::class, 'index'])->name('index');
                Route::get('/{playlist}', [\App\Http\Controllers\Admin\PlaylistManagementController::class, 'show'])->name('show');
                Route::patch('/{playlist}/toggle', [\App\Http\Controllers\Admin\PlaylistManagementController::class, 'toggle'])->name('toggle')->middleware('throttle:30,1');
            });

            Route::get('/subscriptions', [\App\Http\Controllers\Admin\PlatformController::class, 'subscriptions'])->name('platform.subscriptions');
            Route::get('/subscriptions/{subscription}/receipt', [\App\Http\Controllers\Admin\PlatformController::class, 'subscriptionReceipt'])->name('platform.subscriptions.receipt')->middleware('throttle:30,1');
            Route::post('/subscriptions/{subscription}/approve', [\App\Http\Controllers\Admin\PlatformController::class, 'approveSubscription'])->name('platform.subscriptions.approve')->middleware('throttle:20,1');
            Route::post('/subscriptions/{subscription}/reject', [\App\Http\Controllers\Admin\PlatformController::class, 'rejectSubscription'])->name('platform.subscriptions.reject')->middleware('throttle:20,1');
            Route::patch('/teachers/{teacher}/toggle-status', [TeacherController::class, 'toggleStatus'])->name('teachers.toggleStatus')->middleware('throttle:30,1');
            Route::patch('/teachers/{user}/locale', [TeacherController::class, 'updateLocale'])->name('teachers.updateLocale')->middleware('throttle:30,1');

            Route::prefix('settings')->name('settings.')->group(function () {
                Route::get('/', [\App\Http\Controllers\Admin\SettingsController::class, 'index'])->name('index');
                Route::patch('/update', [\App\Http\Controllers\Admin\SettingsController::class, 'update'])->name('update')->middleware('throttle:20,1');
            });

            // Bunny Stream Protected Video Monitor & Quota Controls
            Route::prefix('bunny-videos')->name('bunny.')->group(function () {
                Route::get('/', [\App\Http\Controllers\Admin\BunnyVideoMonitorController::class, 'index'])->name('index');
                Route::post('/test-connection', [\App\Http\Controllers\Admin\BunnyVideoMonitorController::class, 'testConnection'])->name('test')->middleware('throttle:15,1');
                Route::post('/{user}/bonus-bandwidth', [\App\Http\Controllers\Admin\BunnyVideoMonitorController::class, 'addBonusBandwidth'])->name('bonus')->middleware('throttle:15,1');
                Route::post('/{user}/reset-usage', [\App\Http\Controllers\Admin\BunnyVideoMonitorController::class, 'resetMonthlyUsage'])->name('reset')->middleware('throttle:15,1');
            });
        });

    Route::post('/announcements/dismiss', [ProfileController::class, 'dismissAnnouncement'])
        ->middleware('throttle:20,1')
        ->name('announcements.dismiss');

    // Profile routes
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update')->middleware('throttle:15,1');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy')->middleware('throttle:5,1');

    // Teacher routes
    Route::middleware(['role:teacher', 'subscribed'])->group(function () {
        Route::get('/how-to-use', [\App\Http\Controllers\TutorialController::class, 'index'])->name('tutorials.index');
        Route::post('/tutorials/dismiss', [\App\Http\Controllers\TutorialController::class, 'dismiss'])->name('tutorials.dismiss')->middleware('throttle:20,1');
        
        Route::get('/weekly-schedule', [TeacherScheduleController::class, 'index'])->name('schedule.weekly');
        Route::resource('subjects', SubjectController::class)->except(['create', 'edit', 'store']);
        Route::post('/subjects', [SubjectController::class, 'store'])->name('subjects.store')->middleware('throttle:20,1');
            Route::post('/subjects/{subject}/students', [SubjectController::class, 'addStudent'])->name('subjects.addStudent')->middleware('throttle:30,1');
            Route::patch('/sessions/{session}/cancel', [SessionController::class, 'cancel'])->name('sessions.cancel')->middleware('throttle:30,1');
            Route::resource('sessions', SessionController::class)->except(['create', 'show', 'store', 'update']);
            Route::post('/sessions', [SessionController::class, 'store'])->name('sessions.store')->middleware('throttle:20,1');
            Route::match(['put', 'patch'], '/sessions/{session}', [SessionController::class, 'update'])->name('sessions.update')->middleware('throttle:20,1');
            Route::resource('students', StudentController::class)->except(['store', 'update', 'destroy']);
            Route::post('/students', [StudentController::class, 'store'])->name('students.store')->middleware('throttle:30,1');
            Route::match(['put', 'patch'], '/students/{student}', [StudentController::class, 'update'])->name('students.update')->middleware('throttle:30,1');
            Route::delete('/students/{student}', [StudentController::class, 'destroy'])->name('students.destroy')->middleware('throttle:20,1');
            Route::get('/subjects/{subject}/students/{student}', [StudentController::class, 'showForSubject'])->name('subject.students.show');
            Route::patch('/subjects/{subject}/students/{student}', [StudentController::class, 'updateForSubject'])->name('subject.students.update')->middleware('throttle:30,1');
            Route::post('/subjects/{subject}/students/{student}/payments', [StudentController::class, 'storePayment'])->name('subject.students.payments.store')->middleware('throttle:30,1');
            Route::post('/subjects/{subject}/students/{student}/playlist-payments', [StudentController::class, 'storePlaylistPayment'])->name('subject.students.playlist-payments.store')->middleware('throttle:30,1');
            Route::patch('/subjects/{subject}/students/{student}/playlist-payments/{playlistPayment}', [StudentController::class, 'updatePlaylistPayment'])->name('subject.students.playlist-payments.update')->middleware('throttle:30,1');
            Route::delete('/subjects/{subject}/students/{student}/playlist-payments/{playlistPayment}', [StudentController::class, 'destroyPlaylistPayment'])->name('subject.students.playlist-payments.destroy')->middleware('throttle:20,1');
            Route::post('/subjects/{subject}/materials', [MaterialController::class, 'store'])->name('materials.store')->middleware('throttle:15,1');
            Route::post('/subjects/{subject}/materials/bunny/init', [\App\Http\Controllers\BunnyVideoController::class, 'initUpload'])->name('materials.bunny.init')->middleware('throttle:10,1');
            Route::post('/materials/{material}/bunny/complete', [\App\Http\Controllers\BunnyVideoController::class, 'completeUpload'])->name('materials.bunny.complete')->middleware('throttle:20,1');
            Route::delete('/materials/{material}', [MaterialController::class, 'destroy'])->name('materials.destroy')->middleware('throttle:30,1');
            Route::get('/materials/{material}/serve', [MaterialController::class, 'serve'])->name('materials.serve');
            Route::delete('/subjects/{subject}/students/{student}', [SubjectController::class, 'removeStudent'])->name('subjects.removeStudent')->middleware('throttle:30,1');

            // Groups
            Route::post('/subjects/{subject}/groups', [\App\Http\Controllers\GroupController::class, 'store'])->name('groups.store')->middleware('throttle:20,1');
            Route::patch('/groups/{group}', [\App\Http\Controllers\GroupController::class, 'update'])->name('groups.update')->middleware('throttle:20,1');
            Route::delete('/groups/{group}', [\App\Http\Controllers\GroupController::class, 'destroy'])->name('groups.destroy')->middleware('throttle:20,1');

            // Playlists
            Route::post('/subjects/{subject}/playlists', [\App\Http\Controllers\PlaylistController::class, 'store'])->name('playlists.store')->middleware('throttle:20,1');
            Route::delete('/playlists/{playlist}', [\App\Http\Controllers\PlaylistController::class, 'destroy'])->name('playlists.destroy')->middleware('throttle:20,1');
            Route::patch('/playlists/{playlist}/access', [\App\Http\Controllers\PlaylistController::class, 'manageAccess'])->name('playlists.manageAccess')->middleware('throttle:30,1');
            Route::get('/playlists/{playlist}/edit-data', [PlaylistController::class, 'editData'])->name('playlists.editData');
            Route::patch('/playlists/{playlist}', [PlaylistController::class, 'update'])->name('playlists.update')->middleware('throttle:20,1');

            // Question Bank routes
            Route::get('/subjects/{subject}/question-bank', [QuestionBankController::class, 'index'])->name('question-bank.index');
            Route::post('/subjects/{subject}/question-bank', [QuestionBankController::class, 'store'])->name('question-bank.store')->middleware('throttle:30,1');
            Route::patch('/subjects/{subject}/question-bank/{question}', [QuestionBankController::class, 'update'])->name('question-bank.update')->middleware('throttle:30,1');
            Route::delete('/subjects/{subject}/question-bank/{question}', [QuestionBankController::class, 'destroy'])->name('question-bank.destroy')->middleware('throttle:30,1');
            Route::post('/subjects/{subject}/question-bank/units', [QuestionBankController::class, 'storeUnit'])->name('question-bank.units.store')->middleware('throttle:20,1');
            Route::get('/subjects/{subject}/question-bank-search', [QuestionBankController::class, 'apiSearch'])->name('question-bank.api-search')->middleware('throttle:60,1');
            Route::get('/subjects/{subject}/question-bank/export-pdf', [QuestionBankController::class, 'exportPdf'])->name('question-bank.export-pdf')->middleware('throttle:10,1');
            Route::get('/subjects/{subject}/question-bank/word-template', [QuestionBankController::class, 'downloadWordTemplate'])->name('question-bank.word-template')->middleware('throttle:20,1');
            Route::post('/subjects/{subject}/question-bank/import-word', [QuestionBankController::class, 'importWord'])->name('question-bank.import-word')->middleware('throttle:10,1');

            // Quiz routes for teachers
            Route::get('/subjects/{subject}/quizzes', [QuizController::class, 'index'])->name('quizzes.index');
            Route::get('/subjects/{subject}/quizzes/create', [QuizController::class, 'create'])->name('quizzes.create');
            Route::post('/subjects/{subject}/quizzes', [QuizController::class, 'store'])->name('quizzes.store')->middleware('throttle:15,1');
            Route::get('/subjects/{subject}/quizzes/{quiz}', [QuizController::class, 'show'])->name('quizzes.show');
            Route::get('/subjects/{subject}/quizzes/{quiz}/edit', [QuizController::class, 'edit'])->name('quizzes.edit');
            Route::patch('/subjects/{subject}/quizzes/{quiz}', [QuizController::class, 'update'])->name('quizzes.update')->middleware('throttle:15,1');
            Route::delete('/subjects/{subject}/quizzes/{quiz}', [QuizController::class, 'destroy'])->name('quizzes.destroy')->middleware('throttle:20,1');
            Route::get('/subjects/{subject}/quizzes/{quiz}/results', [QuizController::class, 'results'])->name('quizzes.results');
            Route::get('/subjects/{subject}/quizzes/{quiz}/analysis', [QuizController::class, 'analysis'])->name('quizzes.analysis');
            Route::get('/subjects/{subject}/quizzes/{quiz}/attempts/{attempt}', [QuizController::class, 'showAttempt'])->name('quizzes.attempts.show');
            Route::post('/subjects/{subject}/quizzes/{quiz}/attempts/{attempt}/responses/{response}/override', [QuizController::class, 'overrideEssayGrade'])->name('quizzes.attempts.responses.override')->middleware('throttle:30,1');

            // Assignment routes for teachers
            Route::get('/subjects/{subject}/assignments', [AssignmentController::class, 'index'])->name('assignments.index');
            Route::get('/subjects/{subject}/assignments/create', [AssignmentController::class, 'create'])->name('assignments.create');
            Route::post('/subjects/{subject}/assignments', [AssignmentController::class, 'store'])->name('assignments.store')->middleware('throttle:15,1');
            Route::get('/subjects/{subject}/assignments/{assignment}', [AssignmentController::class, 'show'])->name('assignments.show');
            Route::get('/subjects/{subject}/assignments/{assignment}/edit', [AssignmentController::class, 'edit'])->name('assignments.edit');
            Route::patch('/subjects/{subject}/assignments/{assignment}', [AssignmentController::class, 'update'])->name('assignments.update')->middleware('throttle:15,1');
            Route::delete('/subjects/{subject}/assignments/{assignment}', [AssignmentController::class, 'destroy'])->name('assignments.destroy')->middleware('throttle:20,1');
            Route::post('/subjects/{subject}/assignments/{assignment}/batch-grade', [AssignmentController::class, 'batchGrade'])->name('assignments.batch-grade')->middleware('throttle:5,1');
            Route::post('/subjects/{subject}/assignments/{assignment}/submissions/{submission}/override', [AssignmentController::class, 'overrideGrade'])->name('assignments.submissions.override')->middleware('throttle:30,1');
            Route::post('/subjects/{subject}/assignments/{assignment}/submissions/{submission}/regrade', [AssignmentController::class, 'regradeAi'])->name('assignments.submissions.regrade')->middleware('throttle:10,1');
            Route::delete('/subjects/{subject}/assignments/{assignment}/submissions/{submission}/file', [AssignmentController::class, 'deleteFile'])->name('assignments.submissions.deleteFile')->middleware('throttle:20,1');
            Route::get('/subjects/{subject}/assignments/{assignment}/attachment', [AssignmentController::class, 'downloadAttachment'])->name('assignments.attachment.download')->middleware('throttle:60,1');
            Route::get('/subjects/{subject}/assignments/{assignment}/submissions/{submission}/download', [AssignmentController::class, 'downloadFile'])->name('assignments.submissions.download')->middleware('throttle:60,1');
            Route::get('/subjects/{subject}/assignments/{assignment}/submissions/{submission}/preview', [AssignmentController::class, 'previewFile'])->name('assignments.submissions.preview')->middleware('throttle:60,1');

            // Teacher Certificates Builder & Issuing
            Route::get('/certificates', [\App\Http\Controllers\CertificateController::class, 'index'])->name('certificates.index');
            Route::post('/certificates', [\App\Http\Controllers\CertificateController::class, 'store'])->name('certificates.store')->middleware('throttle:10,1');
            Route::get('/certificates/{template}/edit', [\App\Http\Controllers\CertificateController::class, 'edit'])->name('certificates.edit');
            Route::put('/certificates/{template}', [\App\Http\Controllers\CertificateController::class, 'update'])->name('certificates.update')->middleware('throttle:20,1');
            Route::get('/certificates/{template}/background', [\App\Http\Controllers\CertificateController::class, 'background'])->name('certificates.background');
            Route::delete('/certificates/{template}', [\App\Http\Controllers\CertificateController::class, 'destroy'])->name('certificates.destroy')->middleware('throttle:20,1');
            Route::post('/certificates/{template}/issue', [\App\Http\Controllers\CertificateController::class, 'issue'])->name('certificates.issue')->middleware('throttle:10,1');
            Route::post('/subjects/{subject}/quizzes/{quiz}/issue-certificates', [\App\Http\Controllers\CertificateController::class, 'issueFromQuiz'])->name('quizzes.issue-certificates')->middleware('throttle:10,1');

            // Teacher-scoped Parent PDF Report for one student in one subject
            Route::get('/subjects/{subject}/students/{student}/report-pdf', [\App\Http\Controllers\CertificateController::class, 'subjectStudentReportPdf'])->name('subject.students.report-pdf')->middleware('throttle:15,1');

            // Teacher Storage Management & Safe Cleanup
            Route::get('/storage-management', [\App\Http\Controllers\StorageCleanupController::class, 'index'])->name('storage.index');
            Route::post('/storage-management/clean-submissions', [\App\Http\Controllers\StorageCleanupController::class, 'cleanSubmissions'])->name('storage.clean-submissions')->middleware('throttle:5,1');
            Route::post('/storage-management/clean-certificates', [\App\Http\Controllers\StorageCleanupController::class, 'cleanCertificatesCache'])->name('storage.clean-certificates')->middleware('throttle:5,1');
            Route::post('/subjects/{subject}/assignments/{assignment}/clean-files', [\App\Http\Controllers\StorageCleanupController::class, 'cleanAssignmentFiles'])->name('assignments.clean-files')->middleware('throttle:10,1');
        });
});


require __DIR__.'/auth.php';
