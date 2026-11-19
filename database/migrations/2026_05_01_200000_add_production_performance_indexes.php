<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Production Performance Indexes
 *
 * Adds composite and single-column indexes that are required for:
 *  - Monthly profit calculations (student_payments.paid_at + subject_id)
 *  - Quiz live status checks (quiz_attempts.is_completed + quiz_id)
 *  - Video analytics joins (video_views.material_id + student_id)
 *  - Public quiz token lookup (quizzes.public_token)
 *  - Student enrollment checks (student_subjects compound lookup)
 */
return new class extends Migration
{
    public function up(): void
    {
        // ── student_payments ──────────────────────────────────────────────
        // Used in every monthly profit calculation (whereBetween on paid_at + subject_id filter)
        Schema::table('student_payments', function (Blueprint $table) {
            $table->index(['subject_id', 'paid_at'], 'sp_subject_paid_at');
            $table->index(['student_id', 'paid_at'], 'sp_student_paid_at');
        });

        // ── quiz_attempts ─────────────────────────────────────────────────
        // live() scope, results page, analytics — all filter on quiz_id + is_completed
        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->index(['quiz_id', 'is_completed'], 'qa_quiz_completed');
            $table->index(['quiz_id', 'student_id'],   'qa_quiz_student');
            $table->index(['student_id', 'quiz_id'],   'qa_student_quiz');
            $table->index('status',                    'qa_status');
        });

        // ── video_views ───────────────────────────────────────────────────
        // Heavy GROUP BY analytics in SubjectController::show()
        Schema::table('video_views', function (Blueprint $table) {
            $table->index(['material_id', 'student_id'], 'vv_material_student');
            $table->index(['student_id', 'material_id'], 'vv_student_material');
            $table->index('created_at',                  'vv_created_at');
        });

        // ── quizzes ───────────────────────────────────────────────────────
        // public_token is used on EVERY public quiz page load — must be indexed
        Schema::table('quizzes', function (Blueprint $table) {
            if (!$this->hasIndex('quizzes', 'quizzes_public_token_unique')) {
                $table->unique('public_token', 'quizzes_public_token_unique');
            }
            $table->index(['user_id', 'is_active'], 'q_user_active');
            $table->index(['start_time', 'end_time'], 'q_time_window');
        });

        // ── student_subjects ──────────────────────────────────────────────
        // isEnrolledInSubject() and canAccessPlaylist() hit this every request
        Schema::table('student_subjects', function (Blueprint $table) {
            if (!$this->hasIndex('student_subjects', 'ss_student_subject_unique')) {
                $table->unique(['student_id', 'subject_id'], 'ss_student_subject_unique');
            }
            $table->index(['subject_id', 'student_id'], 'ss_subject_student');
            $table->index('group_id',                   'ss_group_id');
        });

        // ── quiz_responses ────────────────────────────────────────────────
        // Analysis queries join on quiz_attempt_id + quiz_question_id
        Schema::table('quiz_responses', function (Blueprint $table) {
            $table->index(['quiz_attempt_id', 'quiz_question_id'], 'qr_attempt_question');
            $table->index('quiz_option_id',                        'qr_option_id');
        });

        // ── materiales ────────────────────────────────────────────────────
        // Subject analytics join materiales.subject_id + playlist_id
        Schema::table('materiales', function (Blueprint $table) {
            $table->index(['subject_id', 'playlist_id'], 'm_subject_playlist');
            $table->index(['playlist_id', 'is_active'],  'm_playlist_active');
        });

        // ── subscriptions ─────────────────────────────────────────────────
        // CheckSubscription middleware queries user_id + status on EVERY request
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->index(['user_id', 'status'], 'sub_user_status');
        });

        // ── settings ─────────────────────────────────────────────────────
        // Setting::get() queries key on every invocation (until cached)
        Schema::table('settings', function (Blueprint $table) {
            if (!$this->hasIndex('settings', 'settings_key_unique')) {
                $table->unique('key', 'settings_key_unique');
            }
        });
    }

    public function down(): void
    {
        Schema::table('student_payments', fn($t) => $t->dropIndex('sp_subject_paid_at'));
        Schema::table('student_payments', fn($t) => $t->dropIndex('sp_student_paid_at'));
        Schema::table('quiz_attempts',    fn($t) => $t->dropIndex('qa_quiz_completed'));
        Schema::table('quiz_attempts',    fn($t) => $t->dropIndex('qa_quiz_student'));
        Schema::table('quiz_attempts',    fn($t) => $t->dropIndex('qa_student_quiz'));
        Schema::table('quiz_attempts',    fn($t) => $t->dropIndex('qa_status'));
        Schema::table('video_views',      fn($t) => $t->dropIndex('vv_material_student'));
        Schema::table('video_views',      fn($t) => $t->dropIndex('vv_student_material'));
        Schema::table('video_views',      fn($t) => $t->dropIndex('vv_created_at'));
        Schema::table('quizzes',          fn($t) => $t->dropIndex('q_user_active'));
        Schema::table('quizzes',          fn($t) => $t->dropIndex('q_time_window'));
        Schema::table('student_subjects', fn($t) => $t->dropIndex('ss_subject_student'));
        Schema::table('student_subjects', fn($t) => $t->dropIndex('ss_group_id'));
        Schema::table('quiz_responses',   fn($t) => $t->dropIndex('qr_attempt_question'));
        Schema::table('quiz_responses',   fn($t) => $t->dropIndex('qr_option_id'));
        Schema::table('materiales',       fn($t) => $t->dropIndex('m_subject_playlist'));
        Schema::table('materiales',       fn($t) => $t->dropIndex('m_playlist_active'));
        Schema::table('subscriptions',    fn($t) => $t->dropIndex('sub_user_status'));
    }

    /**
     * Helper: check if an index already exists (avoids duplicate index errors).
     */
    private function hasIndex(string $table, string $indexName): bool
    {
        if (method_exists(Schema::getFacadeRoot(), 'hasIndex')) {
            return Schema::hasIndex($table, $indexName);
        }

        if (\DB::getDriverName() === 'sqlite') {
            $indexes = \DB::select("PRAGMA index_list('{$table}')");

            return collect($indexes)->contains(fn ($index) => $index->name === $indexName);
        }

        $indexes = \DB::select("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$indexName]);

        return !empty($indexes);
    }
};
