<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Phone used as login identifier for students
            $table->string('student_phone')->nullable()->unique()->after('phone');
            $table->index(['student_phone', 'role'], 'idx_student_phone_role');
        });

        // Sync student phone numbers from students table → users table
        // so students can log in with their phone number
        if (\Illuminate\Support\Facades\DB::getDriverName() !== 'sqlite') {
            \Illuminate\Support\Facades\DB::statement("
                UPDATE users u
                INNER JOIN students s ON s.user_id = u.id
                SET u.student_phone = s.phone
                WHERE u.role = 'student'
                  AND s.phone IS NOT NULL
                  AND s.deleted_at IS NULL
            ");
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('idx_student_phone_role');
            $table->dropColumn('student_phone');
        });
    }
};
