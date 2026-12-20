<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            if (!Schema::hasColumn('plans', 'has_protected_video')) {
                $table->boolean('has_protected_video')->default(false)->after('storage_limit_mb');
            }
            if (!Schema::hasColumn('plans', 'video_storage_gb')) {
                $table->decimal('video_storage_gb', 8, 2)->default(0)->after('has_protected_video');
            }
            if (!Schema::hasColumn('plans', 'video_bandwidth_gb')) {
                $table->decimal('video_bandwidth_gb', 8, 2)->default(0)->after('video_storage_gb');
            }
            if (!Schema::hasColumn('plans', 'max_video_views_per_student')) {
                $table->unsignedSmallInteger('max_video_views_per_student')->default(0)->after('video_bandwidth_gb');
            }
        });

        Schema::table('materiales', function (Blueprint $table) {
            if (!Schema::hasColumn('materiales', 'provider')) {
                $table->string('provider', 32)->nullable()->after('file_type');
            }
            if (!Schema::hasColumn('materiales', 'external_video_id')) {
                $table->string('external_video_id', 120)->nullable()->index()->after('provider');
            }
            if (!Schema::hasColumn('materiales', 'video_status')) {
                $table->string('video_status', 32)->nullable()->after('external_video_id');
            }
            if (!Schema::hasColumn('materiales', 'video_duration_seconds')) {
                $table->unsignedInteger('video_duration_seconds')->nullable()->after('video_status');
            }
            if (!Schema::hasColumn('materiales', 'max_views_per_student')) {
                $table->unsignedSmallInteger('max_views_per_student')->nullable()->after('video_duration_seconds');
            }
        });

        if (!Schema::hasTable('teacher_video_usages')) {
            Schema::create('teacher_video_usages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
                $table->char('period_month', 7); // YYYY-MM
                $table->unsignedBigInteger('storage_bytes')->default(0);
                $table->unsignedBigInteger('estimated_bandwidth_bytes')->default(0);
                $table->unsignedInteger('playback_sessions_count')->default(0);
                $table->timestamps();

                $table->unique(['teacher_id', 'period_month'], 'teacher_video_usages_teacher_period_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_video_usages');

        Schema::table('materiales', function (Blueprint $table) {
            $cols = ['provider', 'external_video_id', 'video_status', 'video_duration_seconds', 'max_views_per_student'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('materiales', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('plans', function (Blueprint $table) {
            $cols = ['has_protected_video', 'video_storage_gb', 'video_bandwidth_gb', 'max_video_views_per_student'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('plans', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
