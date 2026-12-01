<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesan_pengajuan', function (Blueprint $table) {
            $table->increments('id_pesan');
            $table->unsignedInteger('id_pengajuan');
            $table->unsignedInteger('id_pengguna');
            $table->text('pesan');
            $table->boolean('is_admin')->default(false);
            $table->timestamps();

            $table->foreign('id_pengajuan')
                ->references('id_pengajuan')
                ->on('pengajuan_custom')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('id_pengguna')
                ->references('id_pengguna')
                ->on('pengguna')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesan_pengajuan');
    }
};
