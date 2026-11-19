<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('quizzes')
            ->whereNull('public_token')
            ->orderBy('id')
            ->eachById(function ($quiz) {
                DB::table('quizzes')
                    ->where('id', $quiz->id)
                    ->update([
                        'public_token' => Str::lower(Str::random(24)),
                    ]);
            });

        DB::table('quiz_attempts')
            ->where(function ($query) {
                $query->whereNull('access_token')
                    ->orWhereNull('status');
            })
            ->orderBy('id')
            ->eachById(function ($attempt) {
                DB::table('quiz_attempts')
                    ->where('id', $attempt->id)
                    ->update([
                        'access_token' => $attempt->access_token ?: Str::lower(Str::random(32)),
                        'status' => $attempt->status ?: ($attempt->is_completed ? 'submitted' : 'started'),
                    ]);
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
