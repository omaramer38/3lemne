<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('assignments') || ! Schema::hasColumn('assignments', 'grading_mode')) {
            return;
        }

        // Existing assignments without a structured answer key should not be labeled 'structured'.
        DB::table('assignments')
            ->where('grading_mode', 'structured')
            ->where(function ($q) {
                $q->whereNull('structured_answer_key')
                    ->orWhereRaw("TRIM(structured_answer_key) = ''");
            })
            ->update(['grading_mode' => 'manual']);
    }

    public function down(): void
    {
        // Intentional no-op: do not force manual assignments back to structured.
    }
};
