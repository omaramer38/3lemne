<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('certificate_templates', function (Blueprint $table) {
            $table->boolean('show_teacher')->default(true)->after('date_color');
            $table->string('teacher_label', 120)->nullable()->after('show_teacher');
            $table->decimal('teacher_x', 5, 2)->default(50.00)->after('teacher_label');
            $table->decimal('teacher_y', 5, 2)->default(36.00)->after('teacher_x');
            $table->unsignedSmallInteger('teacher_font_size')->default(18)->after('teacher_y');
            $table->string('teacher_color', 20)->default('#0f172a')->after('teacher_font_size');
        });
    }

    public function down(): void
    {
        Schema::table('certificate_templates', function (Blueprint $table) {
            $table->dropColumn([
                'show_teacher',
                'teacher_label',
                'teacher_x',
                'teacher_y',
                'teacher_font_size',
                'teacher_color',
            ]);
        });
    }
};
