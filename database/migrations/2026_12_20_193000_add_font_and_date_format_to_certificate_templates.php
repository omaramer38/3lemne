<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('certificate_templates', function (Blueprint $table) {
            $table->string('font_family', 100)->default('DejaVu Sans')->after('orientation');
            $table->string('custom_google_font', 100)->nullable()->after('font_family');
            $table->string('date_format', 30)->default('d / m / Y')->after('date_color');
        });
    }

    public function down(): void
    {
        Schema::table('certificate_templates', function (Blueprint $table) {
            $table->dropColumn(['font_family', 'custom_google_font', 'date_format']);
        });
    }
};
