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
        if (! Schema::hasColumn('coupons', 'deleted_at')) {
            Schema::table('coupons', function (Blueprint $table) {
                $table->softDeletes()->after('updated_at');
            });
        }

        if (! Schema::hasIndex('coupons', 'coupons_status_expires_at_index')) {
            Schema::table('coupons', function (Blueprint $table) {
                $table->index(['status', 'expires_at'], 'coupons_status_expires_at_index');
            });
        }

        if (! Schema::hasIndex('subscriptions', 'subscriptions_coupon_status_index')) {
            Schema::table('subscriptions', function (Blueprint $table) {
                $table->index(['coupon_id', 'status'], 'subscriptions_coupon_status_index');
            });
        }

        if (! Schema::hasIndex('subscriptions', 'subscriptions_coupon_user_status_index')) {
            Schema::table('subscriptions', function (Blueprint $table) {
                $table->index(['coupon_id', 'user_id', 'status'], 'subscriptions_coupon_user_status_index');
            });
        }

        // Normalize only codes that actually need updating, in bounded chunks,
        // without failing if a lowercase row appears before an existing uppercase row.
        DB::table('coupons')
            ->select(['id', 'code'])
            ->whereRaw('code <> UPPER(TRIM(code))')
            ->chunkById(200, function ($rows) {
                $normalizedMap = [];
                foreach ($rows as $row) {
                    $normalized = Str::upper(trim((string) $row->code));
                    if ($normalized === '' || $normalized === $row->code) {
                        continue;
                    }
                    $normalizedMap[$row->id] = $normalized;
                }

                if ($normalizedMap === []) {
                    return;
                }

                $taken = DB::table('coupons')
                    ->whereIn('code', array_values($normalizedMap))
                    ->pluck('id', 'code')
                    ->all();

                foreach ($normalizedMap as $id => $normalized) {
                    if (isset($taken[$normalized]) && (int) $taken[$normalized] !== (int) $id) {
                        continue;
                    }

                    DB::table('coupons')
                        ->where('id', $id)
                        ->update(['code' => $normalized]);

                    $taken[$normalized] = $id;
                }
            });
    }

    public function down(): void
    {
        if (Schema::hasIndex('subscriptions', 'subscriptions_coupon_user_status_index')) {
            Schema::table('subscriptions', function (Blueprint $table) {
                $table->dropIndex('subscriptions_coupon_user_status_index');
            });
        }

        if (Schema::hasIndex('subscriptions', 'subscriptions_coupon_status_index')) {
            Schema::table('subscriptions', function (Blueprint $table) {
                $table->dropIndex('subscriptions_coupon_status_index');
            });
        }

        if (Schema::hasIndex('coupons', 'coupons_status_expires_at_index')) {
            Schema::table('coupons', function (Blueprint $table) {
                $table->dropIndex('coupons_status_expires_at_index');
            });
        }

        if (Schema::hasColumn('coupons', 'deleted_at')) {
            Schema::table('coupons', function (Blueprint $table) {
                $table->dropSoftDeletes();
            });
        }
    }
};
