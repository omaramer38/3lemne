<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('quizzes')) {
            return;
        }

        if (! Schema::hasColumn('quizzes', 'attempts_count')) {
            Schema::table('quizzes', function (Blueprint $table) {
                $table->unsignedInteger('attempts_count')->default(0)->after('total_score');
            });
        }

        if (Schema::hasTable('quiz_attempts')) {
            // Single SQL backfill — counts only non-absent attempts, zero PHP loops.
            DB::statement("
                UPDATE quizzes
                SET attempts_count = (
                    SELECT COUNT(*)
                    FROM quiz_attempts
                    WHERE quiz_attempts.quiz_id = quizzes.id
                      AND quiz_attempts.status != 'absent'
                )
            ");
        }

        Schema::table('quizzes', function (Blueprint $table) {
            if (! Schema::hasIndex('quizzes', 'quizzes_attempts_count_id_index')) {
                $table->index(['attempts_count', 'id'], 'quizzes_attempts_count_id_index');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('quizzes')) {
            return;
        }

        Schema::table('quizzes', function (Blueprint $table) {
            if (Schema::hasIndex('quizzes', 'quizzes_attempts_count_id_index')) {
                $table->dropIndex('quizzes_attempts_count_id_index');
            }
        });

        if (Schema::hasColumn('quizzes', 'attempts_count')) {
            Schema::table('quizzes', function (Blueprint $table) {
                $table->dropColumn('attempts_count');
            });
        }
    }
};
