<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('user_sessions') && ! Schema::hasIndex('user_sessions', 'us_user_status')) {
            Schema::table('user_sessions', function (Blueprint $table) {
                $table->index(['user_id', 'status'], 'us_user_status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('user_sessions') && Schema::hasIndex('user_sessions', 'us_user_status')) {
            Schema::table('user_sessions', function (Blueprint $table) {
                $table->dropIndex('us_user_status');
            });
        }
    }
};
