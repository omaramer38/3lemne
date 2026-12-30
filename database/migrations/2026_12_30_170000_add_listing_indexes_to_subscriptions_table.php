<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('subscriptions')) {
            return;
        }

        Schema::table('subscriptions', function (Blueprint $table) {
            if (! Schema::hasIndex('subscriptions', 'subscriptions_created_at_id_index')) {
                $table->index(['created_at', 'id'], 'subscriptions_created_at_id_index');
            }
            if (! Schema::hasIndex('subscriptions', 'subscriptions_status_created_index')) {
                $table->index(['status', 'created_at'], 'subscriptions_status_created_index');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('subscriptions')) {
            return;
        }

        Schema::table('subscriptions', function (Blueprint $table) {
            if (Schema::hasIndex('subscriptions', 'subscriptions_status_created_index')) {
                $table->dropIndex('subscriptions_status_created_index');
            }
            if (Schema::hasIndex('subscriptions', 'subscriptions_created_at_id_index')) {
                $table->dropIndex('subscriptions_created_at_id_index');
            }
        });
    }
};
