<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B08 – Pencatatan waktu aktual dan petugas T4 pada tabel `pesanan`.
 *
 * Memisahkan jadwal pengambilan (`lokasi_ambil`, `mulai_ambil`, `akhir_ambil`, `kontak_ambil`)
 * dari realisasi serah terima (`diserahkan_pada`, `diserahkan_oleh`) dan pembatalan
 * (`dibatalkan_pada`, `dibatalkan_oleh`).
 *
 * Seluruh kolom bersifat nullable agar data historis sebelum migrasi tetap sah
 * tanpa memaksakan nilai buatan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            $table->timestamp('diserahkan_pada')->nullable()->after('kontak_ambil');
            $table->unsignedInteger('diserahkan_oleh')->nullable()->after('diserahkan_pada');
            $table->timestamp('dibatalkan_pada')->nullable()->after('alasan_batal');
            $table->unsignedInteger('dibatalkan_oleh')->nullable()->after('dibatalkan_pada');

            $table->foreign('diserahkan_oleh')
                ->references('id_pengguna')
                ->on('pengguna')
                ->onDelete('set null')
                ->onUpdate('cascade');

            $table->foreign('dibatalkan_oleh')
                ->references('id_pengguna')
                ->on('pengguna')
                ->onDelete('set null')
                ->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            $table->dropForeign(['diserahkan_oleh']);
            $table->dropForeign(['dibatalkan_oleh']);
            $table->dropColumn([
                'diserahkan_pada',
                'diserahkan_oleh',
                'dibatalkan_pada',
                'dibatalkan_oleh',
            ]);
        });
    }
};
