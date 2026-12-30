<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('subscriptions')) {
            return;
        }

        if (! Schema::hasColumn('subscriptions', 'duration_days_snapshot')) {
            Schema::table('subscriptions', function (Blueprint $table) {
                $table->unsignedInteger('duration_days_snapshot')->nullable()->after('plan_id');
            });
        }

        if (Schema::hasTable('plans')) {
            DB::statement('
                UPDATE subscriptions
                SET duration_days_snapshot = (
                    SELECT plans.duration_days
                    FROM plans
                    WHERE plans.id = subscriptions.plan_id
                )
                WHERE duration_days_snapshot IS NULL
            ');
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('subscriptions') && Schema::hasColumn('subscriptions', 'duration_days_snapshot')) {
            Schema::table('subscriptions', function (Blueprint $table) {
                $table->dropColumn('duration_days_snapshot');
            });
        }
    }
};
