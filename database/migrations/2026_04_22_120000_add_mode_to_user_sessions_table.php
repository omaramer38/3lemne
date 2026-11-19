<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_sessions', function (Blueprint $table) {
            $table->enum('mode', ['online', 'in_person'])->default('in_person')->after('description');
        });

        DB::table('user_sessions')
            ->where(function ($query) {
                $query->whereNotNull('session_link')
                    ->orWhere('location', 'Online');
            })
            ->update(['mode' => 'online']);
    }

    public function down(): void
    {
        Schema::table('user_sessions', function (Blueprint $table) {
            $table->dropColumn('mode');
        });
    }
};
