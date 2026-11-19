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
        // Enhance Users table for UI preferences
        Schema::table('users', function (Blueprint $table) {
            $table->string('locale')->default('en')->after('email');
            $table->string('theme')->default('light')->after('locale');
        });

        // Enhance Announcements table for targeting
        Schema::table('announcements', function (Blueprint $table) {
            $table->enum('target_type', ['all', 'plan', 'manual'])->default('all')->after('type');
            $table->foreignId('target_plan_id')->nullable()->after('target_type')->constrained('plans')->nullOnDelete();
        });

        // Create pivot table for manual targeting
        Schema::create('announcement_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('announcement_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('announcement_user');
        
        Schema::table('announcements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('target_plan_id');
            $table->dropColumn('target_type');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['locale', 'theme']);
        });
    }
};
