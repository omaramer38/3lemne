<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('students')) {
            return;
        }

        Schema::table('students', function (Blueprint $table) {
            if (! Schema::hasIndex('students', 'students_deleted_created_index')) {
                $table->index(['deleted_at', 'created_at'], 'students_deleted_created_index');
            }

            if (! Schema::hasIndex('students', 'students_user_deleted_created_index')) {
                $table->index(['user_id', 'deleted_at', 'created_at'], 'students_user_deleted_created_index');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('students')) {
            return;
        }

        Schema::table('students', function (Blueprint $table) {
            if (Schema::hasIndex('students', 'students_user_deleted_created_index')) {
                $table->dropIndex('students_user_deleted_created_index');
            }

            if (Schema::hasIndex('students', 'students_deleted_created_index')) {
                $table->dropIndex('students_deleted_created_index');
            }
        });
    }
};
