<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('faqs', function (Blueprint $table) {
            $table->increments('id_faq');
            $table->string('pertanyaan', 255);
            $table->text('jawaban');
            $table->string('kategori', 80)->default('Umum');
            $table->unsignedInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        $now = now();
        DB::table('faqs')->insert([
            [
                'pertanyaan' => 'Bagaimana cara mengajukan produk custom yang belum ada di katalog?',
                'jawaban' => 'Masuk menggunakan akun Maba Anda, lalu isi formulir Pengajuan Produk Custom di halaman ini beserta jumlah estimasi dan contoh desain (jika ada). Panitia akan meninjau dan membalas lewat kolom chat.',
                'kategori' => 'Produk Custom',
                'urutan' => 1,
                'aktif' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'pertanyaan' => 'Berapa lama batas waktu pembayaran setelah checkout?',
                'jawaban' => 'Stok dan kuota batch dicadangkan selama 30 menit setelah pesanan dibuat. Segera unggah bukti pembayaran sebelum hitungan mundur berakhir.',
                'kategori' => 'Pembayaran',
                'urutan' => 2,
                'aktif' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'pertanyaan' => 'Bagaimana cara mengetahui kapan dan di mana pesanan bisa diambil?',
                'jawaban' => 'Setelah pembayaran diverifikasi oleh Admin, jadwal pengambilan beserta lokasi dan kontak panitia akan tampil otomatis di halaman Pesanan Saya dan Lacak Pesanan.',
                'kategori' => 'Pengambilan',
                'urutan' => 3,
                'aktif' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('faqs');
    }
};
