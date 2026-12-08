<?php

namespace Database\Seeders;

use App\Models\Batch;
use App\Models\BatchProduk;
use App\Models\ItemPesanan;
use App\Models\Kategori;
use App\Models\Pembayaran;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\Produk;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Menyiapkan rangkaian data demo terpadu (5 jalur transaksi independen + batch aktif) secara idempoten.
 */
class DemoScenariosSeeder extends Seeder
{
    public const CODE_CHECKOUT = 'TA-DEMO-CHECKOUT';
    public const CODE_REJECT = 'TA-DEMO-REJECT';
    public const CODE_PICKUP = 'TA-DEMO-PICKUP';
    public const CODE_REFUND = 'TA-DEMO-REFUND';
    public const CODE_EXPIRED = 'TA-DEMO-EXPIRED';

    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('Data demo terpadu hanya boleh dijalankan di lingkungan non-production.');
        }

        $this->call(DatabaseSeeder::class);

        DB::transaction(function () {
            $admin = Pengguna::query()->where('email', 'Admin123@temanamerta.test')->firstOrFail();
            $customerOne = Pengguna::query()->where('email', 'pelanggan.sprint6@temanamerta.test')->firstOrFail();
            $customerTwo = Pengguna::query()->where('email', 'pelanggan2.sprint6@temanamerta.test')->firstOrFail();

            $category = Kategori::query()->firstOrCreate(['nama' => 'Atribut Amerta']);

            $productAlfa = Produk::query()->firstOrCreate(
                ['nama' => 'Kemeja Demo Alfa'],
                [
                    'deskripsi' => 'Produk demo Batch Alfa untuk pengujian lintas batch.',
                    'status' => 'AKTIF',
                    'harga_dasar' => 15000,
                    'ketersediaan_dasar' => 50,
                    'id_kategori' => $category->id_kategori,
                ],
            );

            $productBeta = Produk::query()->firstOrCreate(
                ['nama' => 'Totebag Demo Beta'],
                [
                    'deskripsi' => 'Produk demo Batch Beta untuk pengujian lintas batch.',
                    'status' => 'AKTIF',
                    'harga_dasar' => 20000,
                    'ketersediaan_dasar' => 50,
                    'id_kategori' => $category->id_kategori,
                ],
            );

            $start = now()->startOfDay();
            $end = now()->addDays(30)->endOfDay();

            $batchAlfa = Batch::query()->updateOrCreate(
                ['nama' => 'Batch Alfa Demo'],
                ['tanggal_mulai' => $start, 'tanggal_selesai' => $end, 'status' => 'ACTIVE'],
            );
            $batchBeta = Batch::query()->updateOrCreate(
                ['nama' => 'Batch Beta Demo'],
                ['tanggal_mulai' => $start, 'tanggal_selesai' => $end, 'status' => 'ACTIVE'],
            );

            $linkAlfa = BatchProduk::query()->firstOrCreate(
                ['id_batch' => $batchAlfa->id_batch, 'id_produk' => $productAlfa->id_produk],
                ['kuota' => 100, 'ketersediaan' => true],
            );
            $linkBeta = BatchProduk::query()->firstOrCreate(
                ['id_batch' => $batchBeta->id_batch, 'id_produk' => $productBeta->id_produk],
                ['kuota' => 100, 'ketersediaan' => true],
            );

            $proofPath = 'payment-proofs/demo-transfer-sample.png';
            if (!Storage::disk('local')->exists($proofPath)) {
                Storage::disk('local')->put(
                    $proofPath,
                    base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+X2Z0AAAAASUVORK5CYII=')
                );
            }

            $destination = [
                'bank' => 'Bank Simulasi Amerta',
                'account' => 'DEMO-AMERTA-001',
                'recipient' => 'Panitia Demo TemanAmerta',
                'demo' => true,
            ];

            // 1. Jalur checkout dua item (MENUNGGU PEMBAYARAN) - stok tercadang 2 Alfa, 1 Beta.
            if (!Pesanan::query()->where('kode_pesanan', self::CODE_CHECKOUT)->exists()) {
                $order = Pesanan::create([
                    'kode_pesanan' => self::CODE_CHECKOUT,
                    'tanggal_pesanan' => now()->subMinutes(10),
                    'total_pembayaran' => 50000.00,
                    'status' => Pesanan::WAITING,
                    'tujuan_pembayaran' => $destination,
                    'batas_pembayaran' => now()->addMinutes(60),
                    'id_pengguna' => $customerOne->id_pengguna,
                ]);
                $this->addLine($order, $productAlfa, $linkAlfa, 2, 15000);
                $this->addLine($order, $productBeta, $linkBeta, 1, 20000);
                $productAlfa->decrement('ketersediaan_dasar', 2);
                $productBeta->decrement('ketersediaan_dasar', 1);
            }

            // 2. Jalur tolak & unggah ulang (PEMBAYARAN DITOLAK) - stok sudah dilepas.
            if (!Pesanan::query()->where('kode_pesanan', self::CODE_REJECT)->exists()) {
                $order = Pesanan::create([
                    'kode_pesanan' => self::CODE_REJECT,
                    'tanggal_pesanan' => now()->subHours(2),
                    'total_pembayaran' => 15000.00,
                    'status' => 'PEMBAYARAN DITOLAK',
                    'tujuan_pembayaran' => $destination,
                    'batas_pembayaran' => now()->addMinutes(45),
                    'id_pengguna' => $customerOne->id_pengguna,
                ]);
                $this->addLine($order, $productAlfa, $linkAlfa, 1, 15000);
                Pembayaran::create([
                    'bukti_pembayaran' => $proofPath,
                    'status' => 'DITOLAK',
                    'jenis_pembayaran' => 'LUNAS',
                    'nominal_pembayaran' => 15000.00,
                    'id_pesanan' => $order->id_pesanan,
                    'diunggah_oleh' => $customerOne->id_pengguna,
                    'diunggah_pada' => now()->subHours(1),
                    'diverifikasi_pada' => now()->subMinutes(45),
                    'catatan_verifikasi' => 'Nominal transfer pada bukti tidak terbaca, silakan unggah ulang.',
                ]);
            }

            // 3. Jalur serah terima (SIAP DIAMBIL) - stok tercadang 2 Alfa, 1 Beta (terhitung di rekap).
            if (!Pesanan::query()->where('kode_pesanan', self::CODE_PICKUP)->exists()) {
                $order = Pesanan::create([
                    'kode_pesanan' => self::CODE_PICKUP,
                    'tanggal_pesanan' => now()->subDay(),
                    'total_pembayaran' => 50000.00,
                    'status' => 'SIAP DIAMBIL',
                    'tujuan_pembayaran' => $destination,
                    'batas_pembayaran' => now()->subHours(23),
                    'lokasi_ambil' => 'Stand Amerta - Gedung Student Center Lt. 1',
                    'mulai_ambil' => now()->addHour(),
                    'akhir_ambil' => now()->addDays(2),
                    'kontak_ambil' => 'Panitia Logistik (0812-0000-1111)',
                    'id_pengguna' => $customerOne->id_pengguna,
                ]);
                $this->addLine($order, $productAlfa, $linkAlfa, 2, 15000);
                $this->addLine($order, $productBeta, $linkBeta, 1, 20000);
                $productAlfa->decrement('ketersediaan_dasar', 2);
                $productBeta->decrement('ketersediaan_dasar', 1);
                Pembayaran::create([
                    'bukti_pembayaran' => $proofPath,
                    'status' => 'TERVERIFIKASI',
                    'jenis_pembayaran' => 'LUNAS',
                    'nominal_pembayaran' => 50000.00,
                    'id_pesanan' => $order->id_pesanan,
                    'diunggah_oleh' => $customerOne->id_pengguna,
                    'diunggah_pada' => now()->subHours(23),
                    'diverifikasi_pada' => now()->subHours(22),
                    'catatan_verifikasi' => 'Pembayaran terverifikasi untuk pengambilan.',
                ]);
            }

            // 4. Jalur pembatalan berbayar / refund (DIBATALKAN, MENUNGGU PENGEMBALIAN) - menyumbang 0 di rekap.
            if (!Pesanan::query()->where('kode_pesanan', self::CODE_REFUND)->exists()) {
                $order = Pesanan::create([
                    'kode_pesanan' => self::CODE_REFUND,
                    'tanggal_pesanan' => now()->subDays(2),
                    'total_pembayaran' => 20000.00,
                    'status' => 'DIBATALKAN',
                    'tujuan_pembayaran' => $destination,
                    'batas_pembayaran' => now()->subDays(2)->addMinutes(30),
                    'alasan_batal' => 'Stok ukuran yang diminta habis saat pengemasan.',
                    'status_refund' => 'MENUNGGU PENGEMBALIAN',
                    'nominal_refund' => 20000.00,
                    'refund_dicatat_pada' => now()->subDay(),
                    'refund_dicatat_oleh' => $admin->id_pengguna,
                    'id_pengguna' => $customerTwo->id_pengguna,
                ]);
                $this->addLine($order, $productBeta, $linkBeta, 1, 20000);
                Pembayaran::create([
                    'bukti_pembayaran' => $proofPath,
                    'status' => 'TERVERIFIKASI',
                    'jenis_pembayaran' => 'LUNAS',
                    'nominal_pembayaran' => 20000.00,
                    'id_pesanan' => $order->id_pesanan,
                    'diunggah_oleh' => $customerTwo->id_pengguna,
                    'diunggah_pada' => now()->subDays(2)->addMinutes(5),
                    'diverifikasi_pada' => now()->subDays(2)->addMinutes(15),
                    'catatan_verifikasi' => 'Dana masuk terverifikasi sebelum pembatalan.',
                ]);
            }

            // 5. Jalur kedaluwarsa (KEDALUWARSA) - stok sudah dilepas, menyumbang 0 di rekap.
            if (!Pesanan::query()->where('kode_pesanan', self::CODE_EXPIRED)->exists()) {
                $order = Pesanan::create([
                    'kode_pesanan' => self::CODE_EXPIRED,
                    'tanggal_pesanan' => now()->subHours(3),
                    'total_pembayaran' => 15000.00,
                    'status' => Pesanan::EXPIRED,
                    'tujuan_pembayaran' => $destination,
                    'batas_pembayaran' => now()->subHours(2),
                    'id_pengguna' => $customerTwo->id_pengguna,
                ]);
                $this->addLine($order, $productAlfa, $linkAlfa, 1, 15000);
            }
        });
    }

    private function addLine(Pesanan $order, Produk $product, BatchProduk $batchProduct, int $qty, int $price): void
    {
        ItemPesanan::create([
            'nama_produk_transaksi' => $product->nama,
            'jumlah' => $qty,
            'harga_satuan' => number_format($price, 2, '.', ''),
            'subtotal' => number_format($price * $qty, 2, '.', ''),
            'id_pesanan' => $order->id_pesanan,
            'id_batch_produk' => $batchProduct->id_batch_produk,
        ]);
    }
}
