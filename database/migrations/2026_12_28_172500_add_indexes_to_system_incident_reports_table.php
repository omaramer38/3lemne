<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('system_incident_reports', function (Blueprint $table) {
            if (!Schema::hasIndex('system_incident_reports', ['created_at'])) {
                $table->index('created_at');
            }
            if (!Schema::hasIndex('system_incident_reports', ['severity', 'created_at'])) {
                $table->index(['severity', 'created_at']);
            }
        });
    }

    public function down(): void
    {
        Schema::table('system_incident_reports', function (Blueprint $table) {
            if (Schema::hasIndex('system_incident_reports', ['severity', 'created_at'])) {
                $table->dropIndex(['severity', 'created_at']);
            }
            if (Schema::hasIndex('system_incident_reports', ['created_at'])) {
                $table->dropIndex(['created_at']);
            }
        });
    }
};
