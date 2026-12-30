<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('group_quiz')) {
            return;
        }

        Schema::table('group_quiz', function (Blueprint $table) {
            if (! Schema::hasIndex('group_quiz', 'group_quiz_quiz_window_index')) {
                $table->index(['quiz_id', 'start_time', 'end_time'], 'group_quiz_quiz_window_index');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('group_quiz')) {
            return;
        }

        Schema::table('group_quiz', function (Blueprint $table) {
            if (Schema::hasIndex('group_quiz', 'group_quiz_quiz_window_index')) {
                $table->dropIndex('group_quiz_quiz_window_index');
            }
        });
    }
};
