<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('assignments')) {
            Schema::table('assignments', function (Blueprint $table) {
                if (! Schema::hasColumn('assignments', 'grading_mode')) {
                    $table->string('grading_mode', 20)->default('structured')->after('model_answer');
                }
                if (! Schema::hasColumn('assignments', 'structured_answer_key')) {
                    $table->text('structured_answer_key')->nullable()->after('grading_mode');
                }
                if (! Schema::hasColumn('assignments', 'answer_format_hint')) {
                    $table->string('answer_format_hint', 500)->nullable()->after('structured_answer_key');
                }
                if (! Schema::hasIndex('assignments', 'assignments_due_time_id_index')) {
                    $table->index(['due_time', 'id'], 'assignments_due_time_id_index');
                }
            });
        }

        if (Schema::hasTable('assignment_submissions')) {
            Schema::table('assignment_submissions', function (Blueprint $table) {
                if (! Schema::hasColumn('assignment_submissions', 'student_answers')) {
                    $table->text('student_answers')->nullable()->after('file_size_kb');
                }
                if (! Schema::hasColumn('assignment_submissions', 'structured_result')) {
                    $table->text('structured_result')->nullable()->after('student_answers');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('assignment_submissions')) {
            Schema::table('assignment_submissions', function (Blueprint $table) {
                if (Schema::hasColumn('assignment_submissions', 'structured_result')) {
                    $table->dropColumn('structured_result');
                }
                if (Schema::hasColumn('assignment_submissions', 'student_answers')) {
                    $table->dropColumn('student_answers');
                }
            });
        }

        if (Schema::hasTable('assignments')) {
            Schema::table('assignments', function (Blueprint $table) {
                if (Schema::hasIndex('assignments', 'assignments_due_time_id_index')) {
                    $table->dropIndex('assignments_due_time_id_index');
                }
                if (Schema::hasColumn('assignments', 'answer_format_hint')) {
                    $table->dropColumn('answer_format_hint');
                }
                if (Schema::hasColumn('assignments', 'structured_answer_key')) {
                    $table->dropColumn('structured_answer_key');
                }
                if (Schema::hasColumn('assignments', 'grading_mode')) {
                    $table->dropColumn('grading_mode');
                }
            });
        }
    }
};
