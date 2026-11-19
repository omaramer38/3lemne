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
        Schema::create('system_incident_reports', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('severity')->default('high'); // high, critical, fail-safe
            $table->text('cause');
            $table->text('impact');
            $table->text('system_response');
            $table->string('final_outcome')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('system_incident_reports');
    }
};
