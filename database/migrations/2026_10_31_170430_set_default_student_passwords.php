<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    /**
     * Set default password '123456' for student users who have no password
     * (null or empty). Existing passwords are left untouched.
     */
    public function up(): void
    {
        $defaultHash = Hash::make('123456');

        DB::table('users')
            ->where('role', 'student')
            ->where(function ($q) {
                $q->whereNull('password')->orWhere('password', '');
            })
            ->update(['password' => $defaultHash]);
    }

    public function down(): void
    {
        // Intentionally not reversible — we cannot know which passwords were blank.
    }
};
