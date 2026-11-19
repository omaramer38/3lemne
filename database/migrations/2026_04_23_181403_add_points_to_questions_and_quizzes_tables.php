<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('quizzes', function (Blueprint $table) {
            $table->decimal('total_score', 8, 2)->default(0)->after('duration_minutes');
        });

        Schema::table('quiz_questions', function (Blueprint $table) {
            $table->decimal('points', 8, 2)->default(1)->after('question_text');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('quizzes', function (Blueprint $table) {
            $table->dropColumn('total_score');
        });

        Schema::table('quiz_questions', function (Blueprint $table) {
            $table->dropColumn('points');
        });
    }
};
