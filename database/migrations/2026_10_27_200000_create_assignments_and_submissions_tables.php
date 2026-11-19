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
        Schema::create('assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->text('instructions')->nullable();
            $table->string('attachment_path')->nullable();
            $table->text('model_answer')->nullable();
            $table->dateTime('start_time');
            $table->dateTime('due_time');
            $table->decimal('total_points', 8, 2)->default(10.00);
            $table->string('allowed_file_types')->default('pdf,doc,docx,jpg,jpeg,png');
            $table->unsignedInteger('max_file_size_mb')->default(10);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['subject_id', 'is_active']);
            $table->index(['start_time', 'due_time']);
        });

        Schema::create('assignment_group', function (Blueprint $table) {
            $table->foreignId('assignment_id')->constrained('assignments')->cascadeOnDelete();
            $table->foreignId('group_id')->constrained('groups')->cascadeOnDelete();
            $table->primary(['assignment_id', 'group_id']);
        });

        Schema::create('assignment_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained('assignments')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('file_path')->nullable();
            $table->string('original_filename')->nullable();
            $table->string('file_type', 20)->nullable();
            $table->unsignedInteger('file_size_kb')->nullable();
            $table->boolean('is_file_deleted')->default(false);
            $table->dateTime('submitted_at')->nullable();
            $table->string('status', 30)->default('pending'); // 'pending', 'submitted', 'graded', 'missed', 'late'
            $table->decimal('score', 8, 2)->nullable();
            $table->text('ai_feedback')->nullable();
            $table->text('teacher_feedback')->nullable();
            $table->boolean('is_manually_graded')->default(false);
            $table->dateTime('graded_at')->nullable();
            $table->timestamps();

            $table->unique(['assignment_id', 'student_id']);
            $table->index(['assignment_id', 'status']);
            $table->index(['student_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assignment_submissions');
        Schema::dropIfExists('assignment_group');
        Schema::dropIfExists('assignments');
    }
};
