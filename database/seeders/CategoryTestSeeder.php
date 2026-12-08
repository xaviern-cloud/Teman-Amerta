<?php

namespace Database\Seeders;

use App\Models\Kategori;
use App\Models\Produk;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Menyiapkan data uji kategori (bebas dan terpakai) melebihi satu halaman untuk M2. */
class CategoryTestSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('Data uji kategori hanya boleh dijalankan di lingkungan non-production.');
        }

        DB::transaction(function () {
            $usedCategory = Kategori::firstOrCreate(
                ['nama' => 'Kategori Terpakai Uji'],
                ['deskripsi' => 'Kategori uji yang memiliki produk terhubung untuk verifikasi proteksi hapus.'],
            );

            Produk::firstOrCreate(
                [
                    'nama' => 'Produk Uji Terhubung Kategori',
                    'id_kategori' => $usedCategory->id_kategori,
                ],
                [
                    'deskripsi' => 'Produk nonaktif khusus data uji relasi kategori M2.',
                    'status' => 'NONAKTIF',
                    'harga_dasar' => 10000,
                    'ketersediaan_dasar' => 10,
                ],
            );

            for ($i = 1; $i <= 16; $i++) {
                $number = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
                Kategori::firstOrCreate(
                    ['nama' => "Kategori Uji {$number}"],
                    ['deskripsi' => "Data uji kategori bebas nomor {$number} untuk verifikasi daftar dan pagination."],
                );
            }

            $extraFreeCategories = [
                'Perlengkapan Demo' => 'Kategori bebas untuk pengujian pencarian kata kunci spesifik.',
                'Aksesoris Demo' => 'Kategori bebas untuk pengujian pencarian multi-item.',
                'Dokumentasi Demo' => 'Kategori bebas tanpa produk terhubung.',
                'Souvenir Demo' => 'Kategori bebas tanpa produk terhubung.',
            ];

            foreach ($extraFreeCategories as $name => $description) {
                Kategori::firstOrCreate(
                    ['nama' => $name],
                    ['deskripsi' => $description],
                );
            }
        });
    }
}
