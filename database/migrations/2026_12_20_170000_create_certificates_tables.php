<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificate_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete();
            $table->string('title');
            $table->string('background_path');
            $table->string('orientation', 20)->default('landscape');

            // Student name positioning (percentages 0..100)
            $table->decimal('name_x', 5, 2)->default(50.00);
            $table->decimal('name_y', 5, 2)->default(48.00);
            $table->unsignedSmallInteger('name_font_size')->default(34);
            $table->string('name_color', 20)->default('#0f172a');

            // Optional score positioning
            $table->boolean('show_score')->default(false);
            $table->decimal('score_x', 5, 2)->default(50.00);
            $table->decimal('score_y', 5, 2)->default(60.00);
            $table->unsignedSmallInteger('score_font_size')->default(22);
            $table->string('score_color', 20)->default('#4f46e5');

            // Optional date positioning
            $table->boolean('show_date')->default(true);
            $table->decimal('date_x', 5, 2)->default(50.00);
            $table->decimal('date_y', 5, 2)->default(72.00);
            $table->unsignedSmallInteger('date_font_size')->default(15);
            $table->string('date_color', 20)->default('#475569');

            $table->timestamps();

            $table->index(['user_id', 'subject_id']);
        });

        Schema::create('student_certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('certificate_template_id')->constrained('certificate_templates')->cascadeOnDelete();
            $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete();
            $table->string('title');
            $table->string('score_text', 100)->nullable();
            $table->string('issued_code', 40)->unique();
            $table->timestamp('issued_at');
            $table->string('pdf_path')->nullable();
            $table->timestamps();

            $table->index(['student_id', 'issued_at']);
            $table->index(['teacher_id', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_certificates');
        Schema::dropIfExists('certificate_templates');
    }
};
