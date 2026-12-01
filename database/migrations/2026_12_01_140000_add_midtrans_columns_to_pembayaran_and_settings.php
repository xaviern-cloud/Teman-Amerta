<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_settings', function (Blueprint $table) {
            $table->string('gateway_mode', 30)->default('hybrid')->after('instructions');
        });

        Schema::table('pembayaran', function (Blueprint $table) {
            $table->string('bukti_pembayaran', 255)->nullable()->change();
            $table->string('metode_pembayaran', 30)->default('manual')->after('jenis_pembayaran');
            $table->string('gateway_provider', 50)->nullable()->after('metode_pembayaran');
            $table->string('gateway_order_id', 100)->nullable()->unique()->after('gateway_provider');
            $table->string('snap_token', 255)->nullable()->after('gateway_order_id');
            $table->string('gateway_redirect_url', 500)->nullable()->after('snap_token');
            $table->string('gateway_status', 50)->nullable()->after('gateway_redirect_url');
            $table->jsonb('gateway_payload')->nullable()->after('gateway_status');
        });
    }

    public function down(): void
    {
        Schema::table('pembayaran', function (Blueprint $table) {
            $table->dropUnique(['gateway_order_id']);
            $table->dropColumn([
                'metode_pembayaran',
                'gateway_provider',
                'gateway_order_id',
                'snap_token',
                'gateway_redirect_url',
                'gateway_status',
                'gateway_payload',
            ]);
        });

        Schema::table('payment_settings', function (Blueprint $table) {
            $table->dropColumn('gateway_mode');
        });
    }
};
