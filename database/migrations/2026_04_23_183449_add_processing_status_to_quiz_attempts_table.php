<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        DB::statement("ALTER TABLE quiz_attempts MODIFY COLUMN status ENUM('started', 'submitted', 'timed_out', 'absent', 'processing') DEFAULT 'started'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        DB::statement("ALTER TABLE quiz_attempts MODIFY COLUMN status ENUM('started', 'submitted', 'timed_out', 'absent') DEFAULT 'started'");
    }
};
