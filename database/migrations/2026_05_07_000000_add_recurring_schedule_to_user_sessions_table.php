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
        Schema::table('user_sessions', function (Blueprint $table) {
            $table->boolean('is_recurring')->default(false)->after('duration');
            $table->json('recurrence_days')->nullable()->after('is_recurring');
            $table->time('recurrence_time')->nullable()->after('recurrence_days');
            $table->date('recurrence_start_date')->nullable()->after('recurrence_time');
            $table->date('recurrence_end_date')->nullable()->after('recurrence_start_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_sessions', function (Blueprint $table) {
            $table->dropColumn([
                'is_recurring',
                'recurrence_days',
                'recurrence_time',
                'recurrence_start_date',
                'recurrence_end_date',
            ]);
        });
    }
};
