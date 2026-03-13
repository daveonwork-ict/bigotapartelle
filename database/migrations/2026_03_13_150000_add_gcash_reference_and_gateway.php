<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('orders', 'reference_id')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->string('reference_id')->nullable()->after('deposit_slip_id');
            });
        }

        if (!Schema::hasColumn('subscription_orders', 'reference_id')) {
            Schema::table('subscription_orders', function (Blueprint $table) {
                $table->string('reference_id')->nullable()->after('deposit_slip_id');
            });
        }

        $owners = DB::table('gateways')->select('owner_user_id')->distinct()->pluck('owner_user_id');
        $now = now();

        foreach ($owners as $ownerUserId) {
            $exists = DB::table('gateways')
                ->where('owner_user_id', $ownerUserId)
                ->where('slug', 'gcash')
                ->whereNull('deleted_at')
                ->exists();

            if ($exists) {
                continue;
            }

            $gatewayId = DB::table('gateways')->insertGetId([
                'owner_user_id' => $ownerUserId,
                'title' => 'GCash',
                'slug' => 'gcash',
                'status' => 0,
                'mode' => 2,
                'url' => '',
                'key' => '',
                'secret' => '',
                'image' => 'assets/images/gateway-icon/gcash.png',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('gateway_currencies')->insert([
                'owner_user_id' => $ownerUserId,
                'gateway_id' => $gatewayId,
                'currency' => 'PHP',
                'conversion_rate' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::hasColumn('orders', 'reference_id')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('reference_id');
            });
        }

        if (Schema::hasColumn('subscription_orders', 'reference_id')) {
            Schema::table('subscription_orders', function (Blueprint $table) {
                $table->dropColumn('reference_id');
            });
        }
    }
};
