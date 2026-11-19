<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->unsignedInteger('storage_limit_mb')->default(1024)->after('max_files');
        });

        DB::table('plans')->update([
            'storage_limit_mb' => DB::raw("CASE WHEN max_files > 0 THEN max_files * 1024 ELSE 1024 END"),
        ]);
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->dropColumn('storage_limit_mb');
        });
    }
};
