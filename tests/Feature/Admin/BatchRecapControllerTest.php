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
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BatchRecapControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_customer_cannot_open_batch_recap(): void
    {
        $customer = $this->createUser('CUSTOMER', 'cust-rekap@example.test');

        $this->get(route('admin.pesanan.rekap'))->assertRedirect(route('login'));

        $this->actingAs($customer)
            ->get(route('admin.pesanan.rekap'))
            ->assertForbidden();
    }

    public function test_admin_sees_clean_empty_state_when_dataset_is_empty(): void
    {
        $admin = $this->createUser('ADMIN', 'admin-empty@example.test');

        $response = $this->actingAs($admin)->get(route('admin.pesanan.rekap'));

        $response->assertOk();
        $response->assertViewHas('summary', fn (array $summary) => $summary['total_batch'] === 0
            && $summary['total_unit'] === 0
            && $summary['total_subtotal'] === 0.0);
        $response->assertSee('Belum ada pesanan berbayar aktif untuk direkap per batch.');
        $response->assertSee('0 unit');
    }

    public function test_recap_matches_c04_fixture_without_duplicating_multiple_payments_and_preserves_csv_export(): void
    {
        $admin = $this->createUser('ADMIN', 'admin-rekap@example.test');
        $customer = $this->createUser('CUSTOMER', 'buyer-rekap@example.test');

        $category = Kategori::create(['nama' => 'Kategori Rekap']);
        $productAlfa = Produk::create([
            'nama' => 'Produk Alfa',
            'deskripsi' => 'Deskripsi Alfa',
            'status' => 'AKTIF',
            'harga_dasar' => 15000,
            'ketersediaan_dasar' => 100,
            'id_kategori' => $category->id_kategori,
        ]);
        $productBeta = Produk::create([
            'nama' => 'Produk Beta',
            'deskripsi' => 'Deskripsi Beta',
            'status' => 'AKTIF',
            'harga_dasar' => 20000,
            'ketersediaan_dasar' => 100,
            'id_kategori' => $category->id_kategori,
        ]);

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

        // Pesanan lintas dua batch dengan 2 unggahan bukti pembayaran.
        $order = Pesanan::create([
            'kode_pesanan' => 'ORD-C07-001',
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
            'id_pesanan' => $order->id_pesanan,
            'id_batch_produk' => $linkAlfa->id_batch_produk,
        ]);
        ItemPesanan::create([
            'nama_produk_transaksi' => $productBeta->nama,
            'jumlah' => 1,
            'harga_satuan' => 20000,
            'subtotal' => 20000,
            'id_pesanan' => $order->id_pesanan,
            'id_batch_produk' => $linkBeta->id_batch_produk,
        ]);
        Pembayaran::create([
            'id_pesanan' => $order->id_pesanan,
            'jenis_pembayaran' => 'LUNAS',
            'nominal_pembayaran' => 50000,
            'bukti_pembayaran' => 'bukti/1.jpg',
            'status' => 'DITOLAK',
            'diunggah_pada' => '2026-11-20 10:05:00',
        ]);
        Pembayaran::create([
            'id_pesanan' => $order->id_pesanan,
            'jenis_pembayaran' => 'LUNAS',
            'nominal_pembayaran' => 50000,
            'bukti_pembayaran' => 'bukti/2.jpg',
            'status' => 'TERVERIFIKASI',
            'diunggah_pada' => '2026-11-20 10:15:00',
            'diverifikasi_pada' => '2026-11-20 10:20:00',
        ]);

        // Ubah harga master setelah checkout untuk memastikan snapshot tetap dipakai.
        $productAlfa->update(['harga_dasar' => 99000]);

        // Pesanan DIBATALKAN dan KEDALUWARSA harus menyumbang 0.
        $canceled = Pesanan::create([
            'kode_pesanan' => 'ORD-C07-BATAL',
            'tanggal_pesanan' => '2026-11-21 09:00:00',
            'total_pembayaran' => 45000,
            'status' => 'DIBATALKAN',
            'id_pengguna' => $customer->id_pengguna,
        ]);
        ItemPesanan::create([
            'nama_produk_transaksi' => $productAlfa->nama,
            'jumlah' => 3,
            'harga_satuan' => 15000,
            'subtotal' => 45000,
            'id_pesanan' => $canceled->id_pesanan,
            'id_batch_produk' => $linkAlfa->id_batch_produk,
        ]);

        $expired = Pesanan::create([
            'kode_pesanan' => 'ORD-C07-EXPIRED',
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
            'id_pesanan' => $expired->id_pesanan,
            'id_batch_produk' => $linkBeta->id_batch_produk,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.pesanan.rekap'));

        $response->assertOk();
        $response->assertViewHas('batchRecap', function ($rows) {
            $byName = $rows->keyBy('nama');

            return $byName->count() === 2
                && (int) $byName['Batch Alfa']->total_unit === 2
                && (float) $byName['Batch Alfa']->total_subtotal === 30000.0
                && (int) $byName['Batch Beta']->total_unit === 1
                && (float) $byName['Batch Beta']->total_subtotal === 20000.0;
        });
        $response->assertViewHas('summary', fn (array $summary) => $summary['total_batch'] === 2
            && $summary['total_unit'] === 3
            && $summary['total_subtotal'] === 50000.0);
        $response->assertSee('Batch Alfa');
        $response->assertSee('Rp 30.000');
        $response->assertSee('Batch Beta');
        $response->assertSee('Rp 20.000');
        $response->assertSee('3 unit');
        $response->assertSee('Rp 50.000');

        // Daftar pesanan & ekspor CSV lama tetap berfungsi dan menampilkan tautan rekap.
        $index = $this->actingAs($admin)->get(route('admin.pesanan.index'));
        $index->assertOk();
        $index->assertSee(route('admin.pesanan.rekap'), false);

        $export = $this->actingAs($admin)->get(route('admin.pesanan.export'));
        $export->assertOk();
        $export->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('ORD-C07-001', $export->streamedContent());
    }

    private function createUser(string $role, string $email): Pengguna
    {
        return Pengguna::create([
            'nama' => 'Pengguna ' . $role,
            'email' => $email,
            'password' => Hash::make('Password123!'),
            'no_hp' => '081234567890',
            'peran' => $role,
        ]);
    }
}
