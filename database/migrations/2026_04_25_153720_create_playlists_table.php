<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('playlists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('access_scope', ['all', 'groups', 'students'])->default('all');
            $table->boolean('requires_payment')->default(false);
            $table->timestamps();
        });

        Schema::create('group_playlist', function (Blueprint $table) {
            $table->id();
            $table->foreignId('playlist_id')->constrained()->cascadeOnDelete();
            $table->foreignId('group_id')->constrained()->cascadeOnDelete();
        });

        Schema::create('playlist_student', function (Blueprint $table) {
            $table->id();
            $table->foreignId('playlist_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->boolean('has_paid')->default(false);
            $table->timestamps();
        });

        Schema::table('materiales', function (Blueprint $table) {
            $table->foreignId('playlist_id')->nullable()->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('materiales', function (Blueprint $table) {
            $table->dropForeign(['playlist_id']);
            $table->dropColumn('playlist_id');
        });
        Schema::dropIfExists('playlist_student');
        Schema::dropIfExists('group_playlist');
        Schema::dropIfExists('playlists');
    }
};
