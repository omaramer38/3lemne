<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $settings = [
            ['key' => 'support_phone', 'value' => '01067855817', 'group' => 'support'],
            ['key' => 'support_whatsapp', 'value' => '201067855817', 'group' => 'support'],
            ['key' => 'support_facebook', 'value' => '#', 'group' => 'support'],
            ['key' => 'support_instagram', 'value' => '#', 'group' => 'support'],
            ['key' => 'support_email', 'value' => 'support@3lemne.com', 'group' => 'support'],
        ];

        foreach ($settings as $setting) {
            DB::table('settings')->updateOrInsert(
                ['key' => $setting['key']],
                ['value' => $setting['value'], 'group' => $setting['group'], 'created_at' => now(), 'updated_at' => now()]
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('settings')->where('group', 'support')->delete();
    }
};
