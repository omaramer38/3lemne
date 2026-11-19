<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // نفك الـ foreign key الأول
            $table->dropForeign(['plan_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            // نخلي العمود nullable
            $table->foreignId('plan_id')->nullable()->change();
        });

        Schema::table('users', function (Blueprint $table) {
            // نرجّع الـ foreign key تاني
            $table->foreign('plan_id')
                  ->references('id')
                  ->on('plans')
                  ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['plan_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('plan_id')->nullable(false)->change();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreign('plan_id')
                  ->references('id')
                  ->on('plans')
                  ->cascadeOnDelete();
        });
    }
};