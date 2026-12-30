<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('quizzes')) {
            return;
        }

        Schema::table('quizzes', function (Blueprint $table) {
            if (! Schema::hasIndex('quizzes', 'quizzes_created_at_index')) {
                $table->index('created_at', 'quizzes_created_at_index');
            }

            if (! Schema::hasIndex('quizzes', 'quizzes_active_created_index')) {
                $table->index(['is_active', 'created_at'], 'quizzes_active_created_index');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('quizzes')) {
            return;
        }

        Schema::table('quizzes', function (Blueprint $table) {
            if (Schema::hasIndex('quizzes', 'quizzes_active_created_index')) {
                $table->dropIndex('quizzes_active_created_index');
            }

            if (Schema::hasIndex('quizzes', 'quizzes_created_at_index')) {
                $table->dropIndex('quizzes_created_at_index');
            }
        });
    }
};
