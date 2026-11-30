<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pembayaran', function (Blueprint $table) {
            // Nullable agar data pembayaran lama tanpa catatan pengunggah tetap dapat dibaca jujur tanpa atribusi paksa.
            $table->unsignedInteger('diunggah_oleh')->nullable()->after('id_pesanan');

            $table->foreign('diunggah_oleh')
                ->references('id_pengguna')
                ->on('pengguna')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::table('pembayaran', function (Blueprint $table) {
            $table->dropForeign(['diunggah_oleh']);
            $table->dropColumn('diunggah_oleh');
        });
    }
};
