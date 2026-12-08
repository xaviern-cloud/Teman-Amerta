<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\BatchProduk;
use App\Models\Faq;
use App\Models\Kategori;
use App\Models\KolomKustom;
use App\Models\Produk;
use App\Models\TemplateKustom;
use App\Models\VarianProduk;

class CatalogImportSchema
{
    public const MODULES = [
        'kategori' => 'Kategori', 'produk' => 'Produk', 'varian' => 'Varian produk',
        'batch' => 'Batch pre-order', 'batch-produk' => 'Produk dalam batch',
        'template' => 'Template kustom', 'kolom' => 'Kolom kustom', 'faq' => 'FAQ',
    ];

    public const REFERENCES = [
        'kategori' => [Kategori::class, 'nama', 'nama'],
        'kode_produk' => [Produk::class, 'kode_import', 'nama'],
        'kode_batch' => [Batch::class, 'kode_import', 'nama'],
        'kode_template' => [TemplateKustom::class, 'kode_import', 'nama_template'],
    ];

    private const CODE = 'required|string|max:50|regex:/^[A-Za-z0-9][A-Za-z0-9_-]*$/';

    private const PRICE = 'required|numeric|decimal:0,2|between:0,9999999999.99';

    private const STOCK = 'integer|between:0,2147483647';

    private const QUOTA = 'integer|between:1,2147483647';

    private const PRODUCT_STATUS = 'required|in:AKTIF,NONAKTIF';

    private const FIELD_TYPE = 'in:text,textarea,number,email,date,select,file';

    public function definition(string $module): array
    {
        return match ($module) {
            'kategori' => [
                Kategori::class, ['nama'], ['nama' => ['required|string|max:100', 'Perlengkapan'], 'deskripsi' => ['nullable|string|max:2000', 'Atribut orientasi']],
            ],
            'produk' => [
                Produk::class, ['kode'], [
                    'kode' => [self::CODE, 'PRD-BARU'], 'kategori' => ['required|string|max:100', 'Perlengkapan'],
                    'nama' => ['required|string|max:150', 'Pin orientasi'], 'deskripsi' => ['required|string|max:4000', 'Pin logam'],
                    'harga_dasar' => [self::PRICE, '15000.00'], 'ketersediaan_dasar' => ['nullable|'.self::STOCK, 25],
                    'status' => [self::PRODUCT_STATUS, 'AKTIF'],
                ],
            ],
            'varian' => [
                VarianProduk::class, ['kode_produk', 'nama'], [
                    'kode_produk' => [self::CODE, 'PRD-1'], 'nama' => ['required|string|max:100', 'Ukuran M'],
                    'harga' => [self::PRICE, '15000.00'], 'ketersediaan' => ['required|'.self::STOCK, 25],
                ],
            ],
            'batch' => [
                Batch::class, ['kode'], [
                    'kode' => [self::CODE, 'BAT-BARU'], 'nama' => ['required|string|max:150', 'Batch Perdana'],
                    'tanggal_mulai' => ['required|date_format:Y-m-d', '2027-01-05'],
                    'tanggal_selesai' => ['required|date_format:Y-m-d|after_or_equal:tanggal_mulai', '2027-01-15'],
                    'status' => ['required|in:UPCOMING,ACTIVE,CLOSED', 'UPCOMING'],
                    'kode_produk' => ['nullable|'.str_replace('required|', '', self::CODE), 'PRD-1'],
                    'kuota' => ['required_with:kode_produk|nullable|'.self::QUOTA, 30],
                    'ketersediaan' => ['required_with:kode_produk|nullable|boolean', 1],
                ],
            ],
            'batch-produk' => [
                BatchProduk::class, ['kode_batch', 'kode_produk'], [
                    'kode_batch' => [self::CODE, 'BAT-1'], 'kode_produk' => [self::CODE, 'PRD-1'],
                    'kuota' => ['required|'.self::QUOTA, 30], 'ketersediaan' => ['required|boolean', 1],
                ],
            ],
            'template' => [
                TemplateKustom::class, ['kode'], [
                    'kode' => [self::CODE, 'TPL-BARU'], 'kode_produk' => [self::CODE, 'PRD-1'],
                    'nama_template' => ['required|string|max:150', 'Data kartu identitas'],
                    'jenis_template' => ['required|string|max:20', 'ID CARD'],
                    'fakultas' => ['nullable|string|max:150', 'Umum'], 'tahun' => ['required|integer|between:2000,2100', 2027],
                    'status' => [self::PRODUCT_STATUS, 'NONAKTIF'],
                    'nama_kolom_awal' => ['nullable|string|max:150', 'Nama'],
                    'tipe_masukan' => ['required_with:nama_kolom_awal|nullable|'.self::FIELD_TYPE, 'text'],
                    'wajib' => ['required_with:nama_kolom_awal|nullable|boolean', 1],
                    'opsi' => ['required_if:tipe_masukan,select|nullable|string|max:4000', ''],
                ],
            ],
            'kolom' => [
                KolomKustom::class, ['kode'], [
                    'kode' => [self::CODE, 'KLM-BARU'], 'kode_template' => [self::CODE, 'TPL-1'],
                    'nama_kolom' => ['required|string|max:150', 'Ukuran'],
                    'tipe_masukan' => ['required|'.self::FIELD_TYPE, 'select'], 'wajib' => ['required|boolean', 1],
                    'urutan_tampil' => ['required|integer|between:1,32767', 2],
                    'petunjuk' => ['nullable|string|max:255', 'Pilih ukuran'],
                    'opsi' => ['required_if:tipe_masukan,select|nullable|string|max:4000', 'S|M|L'],
                ],
            ],
            'faq' => [
                Faq::class, ['kode'], [
                    'kode' => [self::CODE, 'FAQ-BARU'], 'pertanyaan' => ['required|string|max:255', 'Kapan katalog dibuka?'],
                    'jawaban' => ['required|string|max:4000', 'Periksa jadwal pada beranda.'],
                    'kategori' => ['required|string|max:80', 'Katalog'], 'urutan' => ['required|'.self::STOCK, 10], 'aktif' => ['required|boolean', 0],
                ],
            ],
        };
    }

    public function references(string $module): array
    {
        $keys = match ($module) {
            'produk' => ['kategori'],
            'varian', 'template', 'batch' => ['kode_produk'],
            'batch-produk' => ['kode_batch', 'kode_produk'],
            'kolom' => ['kode_template'],
            default => [],
        };

        return array_intersect_key(self::REFERENCES, array_flip($keys));
    }

    public function guidance(string $module): array
    {
        return match ($module) {
            'kategori' => ['Nama kategori adalah identitas unik. Strategi pembaruan hanya mengubah deskripsi.'],
            'produk' => ['Pakai kode unik pilihan tim untuk produk baru. Untuk pembaruan, salin kode produk dari Referensi Data.', 'Kategori memakai nama persis. Foto diunggah melalui form Produk.'],
            'varian' => ['Identitas adalah pasangan kode_produk dan nama varian. Ubah nama varian melalui form Produk.'],
            'batch' => ['Batch baru wajib menyertakan satu produk aktif, kuota dan ketersediaan. Saat memperbarui batch, kosongkan tiga kolom produk. Gunakan modul Produk dalam batch untuk perubahan anggota atau kuota.'],
            'batch-produk' => ['Identitas adalah pasangan kode_batch dan kode_produk. Kuota batch yang telah dipakai transaksi hanya bisa diubah lewat form batch.'],
            'template' => ['Template baru wajib memiliki satu kolom awal. Kosongkan kolom awal saat memperbarui metadata. Kode produk template yang sudah dipakai tidak dapat diganti melalui impor.', 'Untuk opsi pilihan, pisahkan nilai dengan tanda |. Unggah panduan PDF melalui form admin.'],
            'kolom' => ['Maksimal 30 kolom per template. Pisahkan pilihan dengan tanda |. Kolom yang telah dipakai pada keranjang atau pesanan dilindungi. Aturan validasi khusus dikelola melalui form admin.'],
            'faq' => ['Aktif bernilai 1 untuk publik dan 0 untuk tidak ditampilkan. Untuk memperbarui FAQ, salin kode dari Referensi Data.'],
        };
    }
}
