<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            $table->timestamp('batas_pembayaran')->nullable();
            $table->json('tujuan_pembayaran')->nullable();
            $table->index(['status', 'batas_pembayaran']);
        });
    }

    public function down(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            $table->dropIndex(['status', 'batas_pembayaran']);
            $table->dropColumn(['batas_pembayaran', 'tujuan_pembayaran']);
        });
    }
};
