<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('quiz_attempts') && ! Schema::hasIndex('quiz_attempts', 'qa_completed_started_at')) {
            Schema::table('quiz_attempts', function (Blueprint $table) {
                $table->index(['is_completed', 'started_at'], 'qa_completed_started_at');
            });
        }

        if (Schema::hasTable('playlist_payments') && ! Schema::hasIndex('playlist_payments', 'pp_subject_paid_at')) {
            Schema::table('playlist_payments', function (Blueprint $table) {
                $table->index(['subject_id', 'paid_at'], 'pp_subject_paid_at');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('quiz_attempts') && Schema::hasIndex('quiz_attempts', 'qa_completed_started_at')) {
            Schema::table('quiz_attempts', function (Blueprint $table) {
                $table->dropIndex('qa_completed_started_at');
            });
        }

        if (Schema::hasTable('playlist_payments') && Schema::hasIndex('playlist_payments', 'pp_subject_paid_at')) {
            Schema::table('playlist_payments', function (Blueprint $table) {
                $table->dropIndex('pp_subject_paid_at');
            });
        }
    }
};
