<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            if (!Schema::hasColumn('students', 'password')) {
                $table->string('password')->nullable()->after('parents_phone');
            }
            if (!Schema::hasColumn('students', 'remember_token')) {
                $table->rememberToken()->after('password');
            }
            if (!Schema::hasColumn('students', 'locale')) {
                $table->string('locale', 10)->default('ar')->after('remember_token');
            }
            if (!Schema::hasColumn('students', 'theme')) {
                $table->string('theme', 10)->default('light')->after('locale');
            }
        });

        // Add index on phone for fast login lookups even with 200k+ students
        try {
            Schema::table('students', function (Blueprint $table) {
                $table->index('phone', 'students_phone_index');
            });
        } catch (\Throwable) {
            // Index already exists
        }

        // Preserve any existing student passwords from users table (where role = student)
        if (Schema::hasColumn('users', 'student_id')) {
            DB::table('users')
                ->where('role', 'student')
                ->whereNotNull('student_id')
                ->whereNotNull('password')
                ->orderBy('id')
                ->chunkById(500, function ($users) {
                    foreach ($users as $user) {
                        DB::table('students')
                            ->where('id', $user->student_id)
                            ->whereNull('password')
                            ->update([
                                'password' => $user->password,
                                'locale' => $user->locale ?? 'ar',
                                'theme' => $user->theme ?? 'light',
                            ]);
                    }
                });
        }

        // Set default password '123456' for any student still without a password
        $defaultHash = Hash::make('123456');
        DB::table('students')
            ->where(function ($q) {
                $q->whereNull('password')->orWhere('password', '');
            })
            ->update(['password' => $defaultHash]);
    }

    public function down(): void
    {
        try {
            Schema::table('students', function (Blueprint $table) {
                $table->dropIndex('students_phone_index');
            });
        } catch (\Throwable) {
        }

        Schema::table('students', function (Blueprint $table) {
            $cols = array_filter(['password', 'remember_token', 'locale', 'theme'], fn ($c) => Schema::hasColumn('students', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });
    }
};
