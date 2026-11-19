<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Question Bank normalized schema:
     * - questions: Subject-level reusable questions with hash-based dedup
     * - answers: Multiple answers per question with correct flag
     * - quiz_questions gets a nullable FK to link to bank questions
     */
    public function up(): void
    {
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->string('question_hash', 64)->index();
            $table->text('question_text');
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            // Prevent duplicate questions per subject
            $table->unique(['subject_id', 'question_hash']);
            $table->index(['subject_id', 'created_at']);
        });

        Schema::create('answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
            $table->text('answer_text');
            $table->boolean('is_correct')->default(false);
            $table->timestamps();

            $table->index(['question_id', 'is_correct']);
        });

        Schema::create('quiz_question', function (Blueprint $table) {
            $table->foreignId('quiz_id')->constrained('quizzes')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
            $table->timestamps();

            $table->primary(['quiz_id', 'question_id']);
            $table->index('question_id');
        });

        // Add nullable FK on existing quiz_questions to link to bank questions
        Schema::table('quiz_questions', function (Blueprint $table) {
            $table->foreignId('question_id')
                  ->nullable()
                  ->after('quiz_id')
                  ->constrained('questions')
                  ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('quiz_questions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('question_id');
        });

        Schema::dropIfExists('quiz_question');
        Schema::dropIfExists('answers');
        Schema::dropIfExists('questions');
    }
};
