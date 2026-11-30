<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B05 – Pencatatan keputusan T3
 *
 * Menambah kolom `diverifikasi_oleh` (FK nullable → pengguna.id_pengguna)
 * pada tabel `pembayaran` agar aktor pemeriksa dapat dibedakan dari pengunggah.
 *
 * Riwayat lama yang disetujui/ditolak sebelum migrasi ini memiliki nilai NULL,
 * sehingga lapisan presentasi cukup menampilkan "—" atau "tidak diketahui".
 *
 * Koordinasi A10: kolom ini dikelola oleh Anggota 2 (Safa). Anggota lain
 * yang perlu menulis kolom pembayaran harus menggunakan migrasi terpisah.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pembayaran', function (Blueprint $table) {
            // NULL berarti keputusan dibuat sebelum fitur ini diaktifkan
            // atau secara otomatis (misal lewat seeder / tes lama).
            $table->unsignedInteger('diverifikasi_oleh')->nullable()->after('catatan_verifikasi');

            $table->foreign('diverifikasi_oleh')
                ->references('id_pengguna')
                ->on('pengguna')
                ->onDelete('set null')
                ->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::table('pembayaran', function (Blueprint $table) {
            $table->dropForeign(['diverifikasi_oleh']);
            $table->dropColumn('diverifikasi_oleh');
        });
    }
};
