<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aktivitas_produk', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('id_produk');
            $table->unsignedInteger('id_pengguna')->nullable();
            $table->unsignedInteger('id_item_pesanan')->nullable()->unique();
            $table->string('jenis', 20);
            $table->unsignedInteger('jumlah')->nullable();
            $table->string('kunci_view', 64)->nullable()->unique();
            $table->timestamp('terjadi_pada');
            $table->foreign('id_produk')->references('id_produk')->on('produk')->cascadeOnDelete();
            $table->foreign('id_pengguna')->references('id_pengguna')->on('pengguna')->nullOnDelete();
            $table->foreign('id_item_pesanan')->references('id_item_pesanan')->on('item_pesanan')->cascadeOnDelete();
            $table->index(['jenis', 'terjadi_pada', 'id_produk']);
        });
        Schema::table('pembayaran', fn (Blueprint $table) => $table->index(['id_pesanan', 'status']));
        Schema::table('item_pesanan', fn (Blueprint $table) => $table->index('id_batch_produk'));
    }

    public function down(): void
    {
        Schema::table('item_pesanan', fn (Blueprint $table) => $table->dropIndex(['id_batch_produk']));
        Schema::table('pembayaran', fn (Blueprint $table) => $table->dropIndex(['id_pesanan', 'status']));
        Schema::dropIfExists('aktivitas_produk');
    }
};
