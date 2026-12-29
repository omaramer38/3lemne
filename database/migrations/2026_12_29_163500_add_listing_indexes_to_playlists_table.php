<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('playlists')) {
            return;
        }

        Schema::table('playlists', function (Blueprint $table) {
            if (! Schema::hasIndex('playlists', 'playlists_name_index')) {
                $table->index('name', 'playlists_name_index');
            }

            if (! Schema::hasIndex('playlists', 'playlists_active_created_index')) {
                $table->index(['is_active', 'created_at'], 'playlists_active_created_index');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('playlists')) {
            return;
        }

        Schema::table('playlists', function (Blueprint $table) {
            if (Schema::hasIndex('playlists', 'playlists_active_created_index')) {
                $table->dropIndex('playlists_active_created_index');
            }

            if (Schema::hasIndex('playlists', 'playlists_name_index')) {
                $table->dropIndex('playlists_name_index');
            }
        });
    }
};
