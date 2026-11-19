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
        // 1. quiz_questions
        Schema::table('quiz_questions', function (Blueprint $table) {
            if (!Schema::hasColumn('quiz_questions', 'type')) {
                $table->enum('type', ['multiple_choice', 'essay'])->default('multiple_choice')->after('question_order');
            }
            if (!Schema::hasColumn('quiz_questions', 'model_answer')) {
                $table->text('model_answer')->nullable()->after('type');
            }
        });

        // 2. questions (Question Bank)
        Schema::table('questions', function (Blueprint $table) {
            if (!Schema::hasColumn('questions', 'type')) {
                $table->enum('type', ['multiple_choice', 'essay'])->default('multiple_choice')->after('image_path');
            }
            if (!Schema::hasColumn('questions', 'model_answer')) {
                $table->text('model_answer')->nullable()->after('type');
            }
        });

        // 3. quiz_responses
        Schema::table('quiz_responses', function (Blueprint $table) {
            if (!Schema::hasColumn('quiz_responses', 'text_response')) {
                $table->text('text_response')->nullable()->after('quiz_option_id');
            }
            if (!Schema::hasColumn('quiz_responses', 'score')) {
                $table->decimal('score', 5, 2)->nullable()->after('text_response');
            }
            if (!Schema::hasColumn('quiz_responses', 'ai_feedback')) {
                $table->text('ai_feedback')->nullable()->after('score');
            }
            if (!Schema::hasColumn('quiz_responses', 'is_manually_graded')) {
                $table->boolean('is_manually_graded')->default(false)->after('ai_feedback');
            }
            if (!Schema::hasColumn('quiz_responses', 'graded_at')) {
                $table->timestamp('graded_at')->nullable()->after('is_manually_graded');
            }
        });

        // 4. quiz_attempts
        Schema::table('quiz_attempts', function (Blueprint $table) {
            if (!Schema::hasColumn('quiz_attempts', 'essay_grading_status')) {
                $table->enum('essay_grading_status', ['not_needed', 'pending', 'completed'])
                    ->default('not_needed')
                    ->after('status');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('quiz_questions', function (Blueprint $table) {
            $table->dropColumn(['type', 'model_answer']);
        });

        Schema::table('questions', function (Blueprint $table) {
            $table->dropColumn(['type', 'model_answer']);
        });

        Schema::table('quiz_responses', function (Blueprint $table) {
            $table->dropColumn(['text_response', 'score', 'ai_feedback', 'is_manually_graded', 'graded_at']);
        });

        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->dropColumn(['essay_grading_status']);
        });
    }
};
