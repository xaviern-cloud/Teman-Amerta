<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            $table->string('lokasi_ambil')->nullable();
            $table->timestamp('mulai_ambil')->nullable();
            $table->timestamp('akhir_ambil')->nullable();
            $table->string('kontak_ambil')->nullable();
            $table->text('alasan_batal')->nullable();
            $table->string('status_refund', 30)->nullable();
            $table->decimal('nominal_refund', 12, 2)->nullable();
            $table->string('referensi_refund')->nullable();
            $table->timestamp('refund_dicatat_pada')->nullable();
            $table->unsignedInteger('refund_dicatat_oleh')->nullable();
        });

        // Catatan lama tidak membuktikan apakah dana telah dikembalikan secara manual.
        DB::table('pesanan')->where('status', 'DIBATALKAN')
            ->whereIn('id_pesanan', DB::table('pembayaran')->select('id_pesanan')
                ->whereIn('status', ['TERVERIFIKASI', 'DIBATALKAN', 'DITOLAK']))
            ->update(['status_refund' => 'PERLU DITINJAU']);
    }

    public function down(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            $table->dropColumn(['lokasi_ambil', 'mulai_ambil', 'akhir_ambil', 'kontak_ambil', 'alasan_batal',
                'status_refund', 'nominal_refund', 'referensi_refund', 'refund_dicatat_pada', 'refund_dicatat_oleh']);
        });
    }
};
