<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajuan_custom', function (Blueprint $table) {
            $table->increments('id_pengajuan');
            $table->unsignedInteger('id_pengguna');
            $table->string('nama_produk', 150);
            $table->string('kategori_usulan', 100)->nullable();
            $table->text('deskripsi');
            $table->unsignedInteger('jumlah_estimasi')->default(1);
            $table->string('referensi_desain')->nullable();
            $table->string('status', 30)->default('DIAJUKAN');
            $table->decimal('estimasi_harga', 12, 2)->nullable();
            $table->text('catatan_admin')->nullable();
            $table->unsignedInteger('ditinjau_oleh')->nullable();
            $table->timestamp('ditinjau_pada')->nullable();
            $table->timestamps();

            $table->foreign('id_pengguna')
                ->references('id_pengguna')
                ->on('pengguna')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('ditinjau_oleh')
                ->references('id_pengguna')
                ->on('pengguna')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuan_custom');
    }
};
