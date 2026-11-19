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
            $table->string('title')->after('user_id');
            $table->text('description')->nullable()->after('title');
            $table->date('date')->after('description');
            $table->time('time')->after('date');
            $table->string('location')->nullable()->after('time');
            $table->integer('duration')->nullable()->after('location');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_sessions', function (Blueprint $table) {
            $table->dropColumn(['title', 'description', 'date', 'time', 'location', 'duration']);
        });
    }
};
