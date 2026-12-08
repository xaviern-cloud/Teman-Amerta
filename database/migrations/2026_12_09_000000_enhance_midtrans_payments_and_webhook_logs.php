<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pembayaran', function (Blueprint $table) {
            $table->string('payment_method', 50)->nullable()->after('metode_pembayaran');
            $table->string('gateway_transaction_id', 120)->nullable()->index()->after('gateway_order_id');
            $table->timestampTz('paid_at')->nullable()->after('diverifikasi_pada');
            $table->timestampTz('expired_at')->nullable()->after('paid_at');
            $table->timestampTz('last_synced_at')->nullable()->after('expired_at');
            $table->boolean('needs_reconciliation')->default(false)->index()->after('last_synced_at');
            $table->text('reconciliation_note')->nullable()->after('needs_reconciliation');
            $table->decimal('gateway_fee', 12, 2)->nullable()->after('nominal_pembayaran');
        });

        Schema::create('payment_webhook_logs', function (Blueprint $table) {
            $table->id();
            $table->string('gateway_order_id', 100)->nullable()->index();
            $table->string('gateway_transaction_id', 120)->nullable();
            $table->string('event_status', 50)->nullable();
            $table->string('status_code', 10)->nullable();
            $table->boolean('signature_valid')->default(false);
            $table->unsignedSmallInteger('http_status')->default(200);
            $table->string('note', 500)->nullable();
            $table->jsonb('payload')->nullable();
            $table->timestampTz('processed_at')->nullable();
            $table->timestampTz('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_webhook_logs');

        Schema::table('pembayaran', function (Blueprint $table) {
            $table->dropIndex(['gateway_transaction_id']);
            $table->dropIndex(['needs_reconciliation']);
            $table->dropColumn([
                'payment_method',
                'gateway_transaction_id',
                'paid_at',
                'expired_at',
                'last_synced_at',
                'needs_reconciliation',
                'reconciliation_note',
                'gateway_fee',
            ]);
        });
    }
};
