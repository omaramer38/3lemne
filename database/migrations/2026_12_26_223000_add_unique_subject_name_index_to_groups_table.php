<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const INDEX_NAME = 'groups_subject_name_unique';

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasIndex('groups', self::INDEX_NAME)) {
            return;
        }

        // Guard against legacy duplicate (subject_id, name) rows so deploy never aborts mid-migration.
        $hasDuplicates = DB::table('groups')
            ->select('subject_id', 'name')
            ->groupBy('subject_id', 'name')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($hasDuplicates) {
            return;
        }

        Schema::table('groups', function (Blueprint $table) {
            $table->unique(['subject_id', 'name'], self::INDEX_NAME);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasIndex('groups', self::INDEX_NAME)) {
            return;
        }

        Schema::table('groups', function (Blueprint $table) {
            $table->dropUnique(self::INDEX_NAME);
        });
    }
};
