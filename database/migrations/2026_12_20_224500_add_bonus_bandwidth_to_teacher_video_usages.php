<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teacher_video_usages', function (Blueprint $table) {
            if (!Schema::hasColumn('teacher_video_usages', 'bonus_bandwidth_gb')) {
                $table->decimal('bonus_bandwidth_gb', 8, 2)->default(0)->after('estimated_bandwidth_bytes');
            }
        });
    }

    public function down(): void
    {
        Schema::table('teacher_video_usages', function (Blueprint $table) {
            if (Schema::hasColumn('teacher_video_usages', 'bonus_bandwidth_gb')) {
                $table->dropColumn('bonus_bandwidth_gb');
            }
        });
    }
};
