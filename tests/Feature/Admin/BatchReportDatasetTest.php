<?php

namespace Tests\Feature\Admin;

use App\Models\Batch;
use App\Models\ItemPesanan;
use App\Models\Kategori;
use App\Models\Pembayaran;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\Produk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BatchReportDatasetTest extends TestCase
{
    use RefreshDatabase;

    private const ACTIVE_PAID_STATUSES = ['DIPROSES', 'SIAP DIAMBIL', 'SELESAI'];

    public function test_cross_batch_reference_dataset_matches_manual_calculation(): void
    {
        $customer = $this->createCustomer();
        [$productAlfa, $productBeta] = $this->createProducts();

        $batchAlfa = Batch::create([
            'nama' => 'Batch Alfa',
            'tanggal_mulai' => '2026-11-01 00:00:00',
            'tanggal_selesai' => '2026-11-15 23:59:59',
            'status' => 'ACTIVE',
        ]);
        $batchBeta = Batch::create([
            'nama' => 'Batch Beta',
            'tanggal_mulai' => '2026-11-16 00:00:00',
            'tanggal_selesai' => '2026-11-30 23:59:59',
            'status' => 'ACTIVE',
        ]);

        $linkAlfa = $batchAlfa->batchProduk()->create([
            'id_produk' => $productAlfa->id_produk,
            'kuota' => 50,
            'ketersediaan' => true,
        ]);
        $linkBeta = $batchBeta->batchProduk()->create([
            'id_produk' => $productBeta->id_produk,
            'kuota' => 50,
            'ketersediaan' => true,
        ]);

        // Pesanan berbayar aktif lintas dua batch:
        // Batch Alfa 2 x Rp15.000 = Rp30.000, Batch Beta 1 x Rp20.000 = Rp20.000 (total Rp50.000).
        $activeOrder = Pesanan::create([
            'kode_pesanan' => 'ORD-C04-AKTIF',
            'tanggal_pesanan' => '2026-11-20 10:00:00',
            'total_pembayaran' => 50000,
            'status' => 'DIPROSES',
            'id_pengguna' => $customer->id_pengguna,
        ]);
        ItemPesanan::create([
            'nama_produk_transaksi' => $productAlfa->nama,
            'jumlah' => 2,
            'harga_satuan' => 15000,
            'subtotal' => 30000,
            'id_pesanan' => $activeOrder->id_pesanan,
            'id_batch_produk' => $linkAlfa->id_batch_produk,
        ]);
        ItemPesanan::create([
            'nama_produk_transaksi' => $productBeta->nama,
            'jumlah' => 1,
            'harga_satuan' => 20000,
            'subtotal' => 20000,
            'id_pesanan' => $activeOrder->id_pesanan,
            'id_batch_produk' => $linkBeta->id_batch_produk,
        ]);

        // Dua riwayat pembayaran pada pesanan yang sama tidak boleh menggandakan nilai rekap.
        Pembayaran::create([
            'id_pesanan' => $activeOrder->id_pesanan,
            'jenis_pembayaran' => 'LUNAS',
            'nominal_pembayaran' => 50000,
            'bukti_pembayaran' => 'bukti/ditolak.jpg',
            'status' => 'DITOLAK',
            'diunggah_pada' => '2026-11-20 10:05:00',
        ]);
        Pembayaran::create([
            'id_pesanan' => $activeOrder->id_pesanan,
            'jenis_pembayaran' => 'LUNAS',
            'nominal_pembayaran' => 50000,
            'bukti_pembayaran' => 'bukti/valid.jpg',
            'status' => 'TERVERIFIKASI',
            'diunggah_pada' => '2026-11-20 10:15:00',
            'diverifikasi_pada' => '2026-11-20 10:30:00',
        ]);

        // Ubah harga master setelah checkout; rekap tetap harus membaca snapshot detail (subtotal).
        $productAlfa->update(['harga_dasar' => 99000]);

        // Pengecualian 1: Pesanan DIBATALKAN (menyumbang 0).
        $canceledOrder = Pesanan::create([
            'kode_pesanan' => 'ORD-C04-BATAL',
            'tanggal_pesanan' => '2026-11-21 09:00:00',
            'total_pembayaran' => 45000,
            'status' => 'DIBATALKAN',
            'alasan_batal' => 'Dibatalkan pemesan',
            'status_refund' => 'MENUNGGU PENGEMBALIAN',
            'nominal_refund' => 45000,
            'id_pengguna' => $customer->id_pengguna,
        ]);
        ItemPesanan::create([
            'nama_produk_transaksi' => $productAlfa->nama,
            'jumlah' => 3,
            'harga_satuan' => 15000,
            'subtotal' => 45000,
            'id_pesanan' => $canceledOrder->id_pesanan,
            'id_batch_produk' => $linkAlfa->id_batch_produk,
        ]);

        // Pengecualian 2: Pesanan KEDALUWARSA (menyumbang 0).
        $expiredOrder = Pesanan::create([
            'kode_pesanan' => 'ORD-C04-EXPIRED',
            'tanggal_pesanan' => '2026-11-22 09:00:00',
            'total_pembayaran' => 80000,
            'status' => Pesanan::EXPIRED,
            'id_pengguna' => $customer->id_pengguna,
        ]);
        ItemPesanan::create([
            'nama_produk_transaksi' => $productBeta->nama,
            'jumlah' => 4,
            'harga_satuan' => 20000,
            'subtotal' => 80000,
            'id_pesanan' => $expiredOrder->id_pesanan,
            'id_batch_produk' => $linkBeta->id_batch_produk,
        ]);

        $recap = $this->runProposedBatchRecapQuery()->keyBy('nama');

        $this->assertSame(2, (int) $recap['Batch Alfa']->total_unit);
        $this->assertSame('30000.00', number_format((float) $recap['Batch Alfa']->total_subtotal, 2, '.', ''));
        $this->assertSame(1, (int) $recap['Batch Alfa']->total_pesanan);

        $this->assertSame(1, (int) $recap['Batch Beta']->total_unit);
        $this->assertSame('20000.00', number_format((float) $recap['Batch Beta']->total_subtotal, 2, '.', ''));
        $this->assertSame(1, (int) $recap['Batch Beta']->total_pesanan);

        $this->assertSame(3, (int) $recap->sum('total_unit'));
        $this->assertSame('50000.00', number_format((float) $recap->sum('total_subtotal'), 2, '.', ''));
    }

    public function test_active_paid_statuses_include_diproses_siap_diambil_and_selesai_only(): void
    {
        $customer = $this->createCustomer();
        [$productAlfa] = $this->createProducts();

        $batch = Batch::create([
            'nama' => 'Batch Status Lengkap',
            'tanggal_mulai' => '2026-11-01 00:00:00',
            'tanggal_selesai' => '2026-11-30 23:59:59',
            'status' => 'ACTIVE',
        ]);
        $link = $batch->batchProduk()->create([
            'id_produk' => $productAlfa->id_produk,
            'kuota' => 100,
            'ketersediaan' => true,
        ]);

        $includedStatuses = ['DIPROSES', 'SIAP DIAMBIL', 'SELESAI'];
        $excludedStatuses = [
            Pesanan::WAITING,
            'MENUNGGU VERIFIKASI',
            'PEMBAYARAN DITOLAK',
            'DIBATALKAN',
            Pesanan::EXPIRED,
        ];

        foreach ($includedStatuses as $index => $status) {
            $order = Pesanan::create([
                'kode_pesanan' => "ORD-INC-{$index}",
                'tanggal_pesanan' => '2026-11-25 12:00:00',
                'total_pembayaran' => 15000,
                'status' => $status,
                'id_pengguna' => $customer->id_pengguna,
            ]);
            ItemPesanan::create([
                'nama_produk_transaksi' => $productAlfa->nama,
                'jumlah' => 1,
                'harga_satuan' => 15000,
                'subtotal' => 15000,
                'id_pesanan' => $order->id_pesanan,
                'id_batch_produk' => $link->id_batch_produk,
            ]);
        }

        foreach ($excludedStatuses as $index => $status) {
            $order = Pesanan::create([
                'kode_pesanan' => "ORD-EXC-{$index}",
                'tanggal_pesanan' => '2026-11-25 13:00:00',
                'total_pembayaran' => 150000,
                'status' => $status,
                'id_pengguna' => $customer->id_pengguna,
            ]);
            ItemPesanan::create([
                'nama_produk_transaksi' => $productAlfa->nama,
                'jumlah' => 10,
                'harga_satuan' => 15000,
                'subtotal' => 150000,
                'id_pesanan' => $order->id_pesanan,
                'id_batch_produk' => $link->id_batch_produk,
            ]);
        }

        $row = $this->runProposedBatchRecapQuery()->firstWhere('nama', 'Batch Status Lengkap');

        $this->assertNotNull($row);
        $this->assertSame(3, (int) $row->total_unit);
        $this->assertSame('45000.00', number_format((float) $row->total_subtotal, 2, '.', ''));
        $this->assertSame(3, (int) $row->total_pesanan);
    }

    private function runProposedBatchRecapQuery(): Collection
    {
        return DB::table('item_pesanan')
            ->join('pesanan', 'pesanan.id_pesanan', '=', 'item_pesanan.id_pesanan')
            ->join('batch_produk', 'batch_produk.id_batch_produk', '=', 'item_pesanan.id_batch_produk')
            ->join('batch', 'batch.id_batch', '=', 'batch_produk.id_batch')
            ->whereIn('pesanan.status', self::ACTIVE_PAID_STATUSES)
            ->groupBy('batch.id_batch', 'batch.nama')
            ->orderBy('batch.id_batch')
            ->select('batch.id_batch', 'batch.nama')
            ->selectRaw('coalesce(sum(item_pesanan.jumlah), 0) as total_unit')
            ->selectRaw('coalesce(sum(item_pesanan.subtotal), 0) as total_subtotal')
            ->selectRaw('count(distinct pesanan.id_pesanan) as total_pesanan')
            ->get();
    }

    private function createCustomer(): Pengguna
    {
        return Pengguna::create([
            'nama' => 'Pelanggan Pembanding',
            'email' => 'pembanding@example.test',
            'password' => Hash::make('Password123!'),
            'no_hp' => '081234567890',
            'peran' => 'CUSTOMER',
        ]);
    }

    /** @return array{0: Produk, 1: Produk} */
    private function createProducts(): array
    {
        $category = Kategori::create(['nama' => 'Kategori Laporan']);

        $alfa = Produk::create([
            'nama' => 'Produk Alfa',
            'deskripsi' => 'Produk uji Alfa',
            'status' => 'AKTIF',
            'harga_dasar' => 15000,
            'ketersediaan_dasar' => 100,
            'id_kategori' => $category->id_kategori,
        ]);

        $beta = Produk::create([
            'nama' => 'Produk Beta',
            'deskripsi' => 'Produk uji Beta',
            'status' => 'AKTIF',
            'harga_dasar' => 20000,
            'ketersediaan_dasar' => 100,
            'id_kategori' => $category->id_kategori,
        ]);

        return [$alfa, $beta];
    }
}
