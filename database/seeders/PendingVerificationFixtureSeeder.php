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
 * Fixture transaksi MENUNGGU VERIFIKASI dengan dua baris item untuk pengujian T3 oleh Anggota 2 (B).
 */
class PendingVerificationFixtureSeeder extends Seeder
{
    public const ORDER_CODE = 'TA-FIXTURE-B01';

    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('Fixture demo hanya boleh dijalankan di lingkungan non-production.');
        }

        $this->call(DatabaseSeeder::class);

        DB::transaction(function () {
            $customer = Pengguna::query()
                ->where('email', 'pelanggan.sprint6@temanamerta.test')
                ->firstOrFail();

            $kategori = Kategori::query()->firstOrCreate(['nama' => 'Atribut Amerta']);

            $produkA = Produk::query()->firstOrCreate(
                ['nama' => 'Pin Amerta Fixture'],
                [
                    'deskripsi' => 'Pin resmi fixture 2 item',
                    'status' => 'AKTIF',
                    'harga_dasar' => 15000,
                    'ketersediaan_dasar' => 20,
                    'id_kategori' => $kategori->id_kategori,
                ],
            );

            $produkB = Produk::query()->firstOrCreate(
                ['nama' => 'Lanyard Amerta Fixture'],
                [
                    'deskripsi' => 'Lanyard resmi fixture 2 item',
                    'status' => 'AKTIF',
                    'harga_dasar' => 20000,
                    'ketersediaan_dasar' => 20,
                    'id_kategori' => $kategori->id_kategori,
                ],
            );

            $batch = Batch::query()->firstOrCreate(
                ['nama' => 'Batch Demo Pembelian Sprint 6'],
                [
                    'tanggal_mulai' => now()->startOfDay(),
                    'tanggal_selesai' => now()->addDays(30)->endOfDay(),
                    'status' => 'ACTIVE',
                ],
            );

            $bpA = BatchProduk::query()->firstOrCreate(
                ['id_batch' => $batch->id_batch, 'id_produk' => $produkA->id_produk],
                ['kuota' => 50, 'ketersediaan' => true],
            );

            $bpB = BatchProduk::query()->firstOrCreate(
                ['id_batch' => $batch->id_batch, 'id_produk' => $produkB->id_produk],
                ['kuota' => 50, 'ketersediaan' => true],
            );

            if (Pesanan::query()->where('kode_pesanan', self::ORDER_CODE)->exists()) {
                return;
            }

            $order = Pesanan::create([
                'kode_pesanan' => self::ORDER_CODE,
                'tanggal_pesanan' => now(),
                'total_pembayaran' => 50000.00,
                'status' => 'MENUNGGU VERIFIKASI',
                'tujuan_pembayaran' => [
                    'bank' => 'Bank Simulasi Amerta',
                    'account' => 'DEMO-AMERTA-001',
                    'recipient' => 'Panitia Demo TemanAmerta',
                    'demo' => true,
                ],
                'batas_pembayaran' => now()->addMinutes(60),
                'id_pengguna' => $customer->id_pengguna,
            ]);

            ItemPesanan::create([
                'nama_produk_transaksi' => $produkA->nama,
                'jumlah' => 2,
                'harga_satuan' => 15000.00,
                'subtotal' => 30000.00,
                'id_pesanan' => $order->id_pesanan,
                'id_batch_produk' => $bpA->id_batch_produk,
            ]);

            ItemPesanan::create([
                'nama_produk_transaksi' => $produkB->nama,
                'jumlah' => 1,
                'harga_satuan' => 20000.00,
                'subtotal' => 20000.00,
                'id_pesanan' => $order->id_pesanan,
                'id_batch_produk' => $bpB->id_batch_produk,
            ]);

            $produkA->decrement('ketersediaan_dasar', 2);
            $produkB->decrement('ketersediaan_dasar', 1);

            $proofPath = 'payment-proofs/fixture-b01.png';
            if (!Storage::disk('local')->exists($proofPath)) {
                Storage::disk('local')->put($proofPath, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+X2Z0AAAAASUVORK5CYII='));
            }

            Pembayaran::create([
                'bukti_pembayaran' => $proofPath,
                'status' => 'MENUNGGU VERIFIKASI',
                'jenis_pembayaran' => 'LUNAS',
                'nominal_pembayaran' => 50000.00,
                'id_pesanan' => $order->id_pesanan,
                'diunggah_oleh' => $customer->id_pengguna,
                'diunggah_pada' => now(),
            ]);
        });
    }
}
