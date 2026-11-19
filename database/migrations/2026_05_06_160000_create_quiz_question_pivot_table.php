<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('quiz_question')) {
            Schema::create('quiz_question', function (Blueprint $table) {
                $table->foreignId('quiz_id')->constrained('quizzes')->cascadeOnDelete();
                $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
                $table->timestamps();

                $table->primary(['quiz_id', 'question_id']);
                $table->index('question_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_question');
    }
};
