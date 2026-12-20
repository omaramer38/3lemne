<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->string('receipt_path')->nullable()->after('gateway_transaction_id');
            $table->string('sender_reference')->nullable()->after('receipt_path');
            $table->text('admin_note')->nullable()->after('sender_reference');
            $table->timestamp('reviewed_at')->nullable()->after('admin_note');
            $table->foreignId('reviewed_by')->nullable()->after('reviewed_at')->constrained('users')->nullOnDelete();
        });

        $now = now();

        foreach ([
            ['key' => 'instapay_address', 'value' => '', 'group' => 'payment'],
            ['key' => 'vodafone_cash_number', 'value' => '', 'group' => 'payment'],
        ] as $setting) {
            DB::table('settings')->updateOrInsert(
                ['key' => $setting['key']],
                [
                    'value' => $setting['value'],
                    'group' => $setting['group'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropColumn([
                'receipt_path',
                'sender_reference',
                'admin_note',
                'reviewed_at',
            ]);
        });

        DB::table('settings')->whereIn('key', ['instapay_address', 'vodafone_cash_number'])->delete();
    }
};
