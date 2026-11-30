<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Remediasi data historis: ID pencatat tanpa pasangan di tabel pengguna diset null
        // agar constraint FK valid tanpa mengatribusikan admin historis tanpa bukti.
        DB::table('pesanan')
            ->whereNotNull('refund_dicatat_oleh')
            ->whereNotIn('refund_dicatat_oleh', DB::table('pengguna')->select('id_pengguna'))
            ->update(['refund_dicatat_oleh' => null]);

        Schema::table('pesanan', function (Blueprint $table) {
            $table->foreign('refund_dicatat_oleh', 'pesanan_refund_dicatat_oleh_foreign')
                ->references('id_pengguna')
                ->on('pengguna')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            $table->dropForeign('pesanan_refund_dicatat_oleh_foreign');
        });
    }
};
