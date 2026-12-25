<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('student_subjects')) {
            Schema::table('student_subjects', function (Blueprint $table) {
                if (! Schema::hasColumn('student_subjects', 'student_name')) {
                    $table->string('student_name')->nullable()->after('group_id');
                }
                if (! Schema::hasColumn('student_subjects', 'parents_phone')) {
                    $table->string('parents_phone', 50)->nullable()->after('student_name');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('student_subjects')) {
            Schema::table('student_subjects', function (Blueprint $table) {
                if (Schema::hasColumn('student_subjects', 'parents_phone')) {
                    $table->dropColumn('parents_phone');
                }
                if (Schema::hasColumn('student_subjects', 'student_name')) {
                    $table->dropColumn('student_name');
                }
            });
        }
    }
};
