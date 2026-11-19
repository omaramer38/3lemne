<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->foreignId('coupon_id')->nullable()->after('plan_id')->constrained('coupons')->nullOnDelete();
            $table->uuid('reference')->nullable()->after('coupon_id')->unique();
            $table->string('gateway')->nullable()->after('method');
            $table->enum('status', ['pending', 'paid', 'failed', 'cancelled'])->default('pending')->after('gateway');
            $table->integer('original_amount')->nullable()->after('status');
            $table->integer('discount_amount')->default(0)->after('original_amount');
            $table->string('gateway_reference')->nullable()->after('amount');
            $table->string('gateway_transaction_id')->nullable()->after('gateway_reference');
            $table->json('gateway_response')->nullable()->after('gateway_transaction_id');
        });

        DB::table('subscriptions')
            ->whereNull('reference')
            ->orderBy('id')
            ->select(['id', 'amount'])
            ->each(function ($subscription) {
                DB::table('subscriptions')
                    ->where('id', $subscription->id)
                    ->update([
                        'reference' => (string) Str::uuid(),
                        'gateway' => 'manual',
                        'status' => 'paid',
                        'original_amount' => $subscription->amount,
                    ]);
            });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('coupon_id');
            $table->dropColumn([
                'reference',
                'gateway',
                'status',
                'original_amount',
                'discount_amount',
                'gateway_reference',
                'gateway_transaction_id',
                'gateway_response',
            ]);
        });
    }
};
