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

class RefundBranchesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_customer_cannot_record_refund(): void
    {
        $customer = $this->createUser('CUSTOMER', 'cust-auth@example.test');
        $order = Pesanan::create([
            'kode_pesanan' => 'ORD-C06-AUTH',
            'tanggal_pesanan' => now(),
            'total_pembayaran' => 25000,
            'status' => 'DIBATALKAN',
            'status_refund' => 'PERLU DITINJAU',
            'id_pengguna' => $customer->id_pengguna,
        ]);

        $this->patch(route('admin.pesanan.refund', $order), [
            'tindakan' => 'dana_tidak_masuk',
            'referensi_refund' => 'Cek mutasi',
        ])->assertRedirect(route('login'));

        $this->actingAs($customer)
            ->patch(route('admin.pesanan.refund', $order), [
                'tindakan' => 'dana_tidak_masuk',
                'referensi_refund' => 'Cek mutasi',
            ])
            ->assertForbidden();
    }

    public function test_paid_canceled_order_computes_nominal_from_verified_payment_restores_stock_once_and_blocks_duplicate_completion(): void
    {
        $admin = $this->createUser('ADMIN', 'admin-paid@example.test');
        $secondAdmin = $this->createUser('ADMIN', 'admin2-paid@example.test');
        $customer = $this->createUser('CUSTOMER', 'cust-paid@example.test');
        [$product, $batchProduct] = $this->createProductWithBatch(initialStock: 8);

        $order = Pesanan::create([
            'kode_pesanan' => 'ORD-C06-PAID',
            'tanggal_pesanan' => now(),
            'total_pembayaran' => 30000,
            'status' => 'DIPROSES',
            'id_pengguna' => $customer->id_pengguna,
        ]);
        ItemPesanan::create([
            'nama_produk_transaksi' => $product->nama,
            'jumlah' => 2,
            'harga_satuan' => 15000,
            'subtotal' => 30000,
            'id_pesanan' => $order->id_pesanan,
            'id_batch_produk' => $batchProduct->id_batch_produk,
        ]);
        Pembayaran::create([
            'id_pesanan' => $order->id_pesanan,
            'jenis_pembayaran' => 'LUNAS',
            'nominal_pembayaran' => 30000,
            'bukti_pembayaran' => 'bukti/ditolak.jpg',
            'status' => 'DITOLAK',
            'diunggah_pada' => now()->subMinutes(10),
        ]);
        Pembayaran::create([
            'id_pesanan' => $order->id_pesanan,
            'jenis_pembayaran' => 'LUNAS',
            'nominal_pembayaran' => 30000,
            'bukti_pembayaran' => 'bukti/terverifikasi.jpg',
            'status' => 'TERVERIFIKASI',
            'diunggah_pada' => now()->subMinutes(5),
            'diverifikasi_pada' => now()->subMinutes(2),
        ]);

        // 1. Batalkan pesanan berbayar: stok kembali 8 -> 10, nominal refund dihitung dari TERVERIFIKASI (30.000).
        $cancelResponse = $this->actingAs($admin)->patch(route('admin.pesanan.status', $order), [
            'status' => 'DIBATALKAN',
            'alasan_batal' => 'Stok produksi tidak mencukupi',
        ]);
        $cancelResponse->assertRedirect(route('admin.pesanan.show', $order));

        $order->refresh();
        $this->assertSame('DIBATALKAN', $order->status);
        $this->assertSame('MENUNGGU PENGEMBALIAN', $order->status_refund);
        $this->assertSame('30000.00', number_format((float) $order->nominal_refund, 2, '.', ''));
        $this->assertSame(10, (int) $product->fresh()->ketersediaan_dasar);

        // Halaman detail menampilkan form penyelesaian refund.
        $show = $this->actingAs($admin)->get(route('admin.pesanan.show', $order));
        $show->assertOk();
        $show->assertSee('Tandai dana sudah dikembalikan');

        // 2. Aksi di luar urutan (konfirmasi_dana pada MENUNGGU PENGEMBALIAN) ditolak.
        $outOfOrder = $this->actingAs($admin)
            ->from(route('admin.pesanan.show', $order))
            ->patch(route('admin.pesanan.refund', $order), [
                'tindakan' => 'konfirmasi_dana',
                'nominal_refund' => '30000.00',
            ]);
        $outOfOrder->assertSessionHasErrors(['tindakan']);

        // 3. Referensi kosong saat menandai sudah dikembalikan ditolak.
        $emptyRef = $this->actingAs($admin)
            ->from(route('admin.pesanan.show', $order))
            ->patch(route('admin.pesanan.refund', $order), [
                'tindakan' => 'sudah_dikembalikan',
                'referensi_refund' => '   ',
            ]);
        $emptyRef->assertSessionHasErrors(['referensi_refund']);

        // 4. Selesaikan pengembalian dana dengan referensi valid.
        $complete = $this->actingAs($admin)->patch(route('admin.pesanan.refund', $order), [
            'tindakan' => 'sudah_dikembalikan',
            'referensi_refund' => 'TRF-MANDIRI-001',
        ]);
        $complete->assertRedirect(route('admin.pesanan.show', $order));

        $order->refresh();
        $firstRecordedAt = $order->refund_dicatat_pada;
        $this->assertSame('SUDAH DIKEMBALIKAN', $order->status_refund);
        $this->assertSame('30000.00', number_format((float) $order->nominal_refund, 2, '.', ''));
        $this->assertSame('TRF-MANDIRI-001', $order->referensi_refund);
        $this->assertSame($admin->id_pengguna, (int) $order->refund_dicatat_oleh);
        $this->assertNotNull($firstRecordedAt);
        $this->assertSame(10, (int) $product->fresh()->ketersediaan_dasar);

        // 5. Pengiriman ulang oleh admin kedua tidak mencatat penyelesaian ganda.
        $resubmit = $this->actingAs($secondAdmin)
            ->from(route('admin.pesanan.show', $order))
            ->patch(route('admin.pesanan.refund', $order), [
                'tindakan' => 'sudah_dikembalikan',
                'referensi_refund' => 'TRF-GANDA-999',
            ]);
        $resubmit->assertSessionHasErrors(['tindakan']);

        $order->refresh();
        $this->assertSame('TRF-MANDIRI-001', $order->referensi_refund);
        $this->assertSame($admin->id_pengguna, (int) $order->refund_dicatat_oleh);
        $this->assertSame($firstRecordedAt->toIso8601String(), $order->refund_dicatat_pada->toIso8601String());
        $this->assertSame(10, (int) $product->fresh()->ketersediaan_dasar);
    }

    public function test_unconfirmed_payment_canceled_order_supports_dana_masuk_and_completion(): void
    {
        $adminOne = $this->createUser('ADMIN', 'admin1-unv@example.test');
        $adminTwo = $this->createUser('ADMIN', 'admin2-unv@example.test');
        $customer = $this->createUser('CUSTOMER', 'cust-unv-ok@example.test');
        [$product, $batchProduct] = $this->createProductWithBatch(initialStock: 7);

        $order = Pesanan::create([
            'kode_pesanan' => 'ORD-C06-UNV-IN',
            'tanggal_pesanan' => now(),
            'total_pembayaran' => 45000,
            'status' => 'MENUNGGU VERIFIKASI',
            'id_pengguna' => $customer->id_pengguna,
        ]);
        ItemPesanan::create([
            'nama_produk_transaksi' => $product->nama,
            'jumlah' => 3,
            'harga_satuan' => 15000,
            'subtotal' => 45000,
            'id_pesanan' => $order->id_pesanan,
            'id_batch_produk' => $batchProduct->id_batch_produk,
        ]);
        $payment = Pembayaran::create([
            'id_pesanan' => $order->id_pesanan,
            'jenis_pembayaran' => 'LUNAS',
            'nominal_pembayaran' => 45000,
            'bukti_pembayaran' => 'bukti/pending.jpg',
            'status' => 'MENUNGGU VERIFIKASI',
            'diunggah_pada' => now(),
        ]);

        // Batalkan sebelum verifikasi selesai: stok kembali 7 -> 10, pembayaran jadi DIBATALKAN, status_refund PERLU DITINJAU.
        $this->actingAs($adminOne)->patch(route('admin.pesanan.status', $order), [
            'status' => 'DIBATALKAN',
            'alasan_batal' => 'Pemesan meminta pembatalan sebelum verifikasi',
        ])->assertRedirect(route('admin.pesanan.show', $order));

        $order->refresh();
        $this->assertSame('PERLU DITINJAU', $order->status_refund);
        $this->assertNull($order->nominal_refund);
        $this->assertSame('DIBATALKAN', $payment->fresh()->status);
        $this->assertSame(10, (int) $product->fresh()->ketersediaan_dasar);

        // Catat dana masuk (konfirmasi_dana) -> nominal tercatat, pelaku adminOne.
        $this->actingAs($adminOne)->patch(route('admin.pesanan.refund', $order), [
            'tindakan' => 'konfirmasi_dana',
            'nominal_refund' => '45000.00',
        ])->assertRedirect(route('admin.pesanan.show', $order));

        $order->refresh();
        $this->assertSame('MENUNGGU PENGEMBALIAN', $order->status_refund);
        $this->assertSame('45000.00', number_format((float) $order->nominal_refund, 2, '.', ''));
        $this->assertSame($adminOne->id_pengguna, (int) $order->refund_dicatat_oleh);

        // Selesaikan pengembalian oleh adminTwo -> referensi tercatat, pelaku diperbarui ke adminTwo.
        $this->actingAs($adminTwo)->patch(route('admin.pesanan.refund', $order), [
            'tindakan' => 'sudah_dikembalikan',
            'referensi_refund' => 'TRF-BRI-8899',
        ])->assertRedirect(route('admin.pesanan.show', $order));

        $order->refresh();
        $this->assertSame('SUDAH DIKEMBALIKAN', $order->status_refund);
        $this->assertSame('45000.00', number_format((float) $order->nominal_refund, 2, '.', ''));
        $this->assertSame('TRF-BRI-8899', $order->referensi_refund);
        $this->assertSame($adminTwo->id_pengguna, (int) $order->refund_dicatat_oleh);
        $this->assertSame(10, (int) $product->fresh()->ketersediaan_dasar);
    }

    public function test_unconfirmed_payment_canceled_order_supports_dana_tidak_masuk_and_rejects_resubmission(): void
    {
        $admin = $this->createUser('ADMIN', 'admin-nofunds@example.test');
        $customer = $this->createUser('CUSTOMER', 'cust-nofunds@example.test');
        [$product, $batchProduct] = $this->createProductWithBatch(initialStock: 9);

        $order = Pesanan::create([
            'kode_pesanan' => 'ORD-C06-NOFUNDS',
            'tanggal_pesanan' => now(),
            'total_pembayaran' => 15000,
            'status' => 'MENUNGGU VERIFIKASI',
            'id_pengguna' => $customer->id_pengguna,
        ]);
        ItemPesanan::create([
            'nama_produk_transaksi' => $product->nama,
            'jumlah' => 1,
            'harga_satuan' => 15000,
            'subtotal' => 15000,
            'id_pesanan' => $order->id_pesanan,
            'id_batch_produk' => $batchProduct->id_batch_produk,
        ]);
        Pembayaran::create([
            'id_pesanan' => $order->id_pesanan,
            'jenis_pembayaran' => 'LUNAS',
            'nominal_pembayaran' => 15000,
            'bukti_pembayaran' => 'bukti/meragukan.jpg',
            'status' => 'MENUNGGU VERIFIKASI',
            'diunggah_pada' => now(),
        ]);

        $this->actingAs($admin)->patch(route('admin.pesanan.status', $order), [
            'status' => 'DIBATALKAN',
            'alasan_batal' => 'Bukti tidak terbaca dan pemesan batal',
        ])->assertRedirect(route('admin.pesanan.show', $order));

        // Referensi kosong ditolak.
        $this->actingAs($admin)
            ->from(route('admin.pesanan.show', $order))
            ->patch(route('admin.pesanan.refund', $order), [
                'tindakan' => 'dana_tidak_masuk',
                'referensi_refund' => '',
            ])
            ->assertSessionHasErrors(['referensi_refund']);

        // Catat dana tidak masuk berhasil.
        $this->actingAs($admin)->patch(route('admin.pesanan.refund', $order), [
            'tindakan' => 'dana_tidak_masuk',
            'referensi_refund' => 'Mutasi tanggal 30 Nov nihil',
        ])->assertRedirect(route('admin.pesanan.show', $order));

        $order->refresh();
        $this->assertSame('DANA TIDAK MASUK', $order->status_refund);
        $this->assertNull($order->nominal_refund);
        $this->assertSame('Mutasi tanggal 30 Nov nihil', $order->referensi_refund);
        $this->assertSame($admin->id_pengguna, (int) $order->refund_dicatat_oleh);
        $this->assertSame(10, (int) $product->fresh()->ketersediaan_dasar);

        // Pengiriman ulang setelah DANA TIDAK MASUK ditolak.
        $this->actingAs($admin)
            ->from(route('admin.pesanan.show', $order))
            ->patch(route('admin.pesanan.refund', $order), [
                'tindakan' => 'sudah_dikembalikan',
                'referensi_refund' => 'TRF-INVALID',
            ])
            ->assertSessionHasErrors(['tindakan']);
    }

    public function test_refund_cannot_be_recorded_on_active_order(): void
    {
        $admin = $this->createUser('ADMIN', 'admin-active@example.test');
        $customer = $this->createUser('CUSTOMER', 'cust-active@example.test');
        [$product] = $this->createProductWithBatch(initialStock: 8);

        $activeOrder = Pesanan::create([
            'kode_pesanan' => 'ORD-C06-ACTIVE',
            'tanggal_pesanan' => now(),
            'total_pembayaran' => 30000,
            'status' => 'DIPROSES',
            'id_pengguna' => $customer->id_pengguna,
        ]);

        $response = $this->actingAs($admin)
            ->from(route('admin.pesanan.show', $activeOrder))
            ->patch(route('admin.pesanan.refund', $activeOrder), [
                'tindakan' => 'konfirmasi_dana',
                'nominal_refund' => '30000.00',
            ]);

        $response->assertRedirect(route('admin.pesanan.show', $activeOrder));
        $response->assertSessionHasErrors(['tindakan']);

        $activeOrder->refresh();
        $this->assertSame('DIPROSES', $activeOrder->status);
        $this->assertNull($activeOrder->status_refund);
        $this->assertNull($activeOrder->nominal_refund);
        $this->assertNull($activeOrder->refund_dicatat_oleh);
        $this->assertNull($activeOrder->refund_dicatat_pada);
        $this->assertSame(8, (int) $product->fresh()->ketersediaan_dasar);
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

    /** @return array{0: Produk, 1: \App\Models\BatchProduk} */
    private function createProductWithBatch(int $initialStock): array
    {
        $category = Kategori::create(['nama' => 'Kategori Refund']);
        $product = Produk::create([
            'nama' => 'Produk Refund',
            'deskripsi' => 'Produk uji refund',
            'status' => 'AKTIF',
            'harga_dasar' => 15000,
            'ketersediaan_dasar' => $initialStock,
            'id_kategori' => $category->id_kategori,
        ]);
        $batch = Batch::create([
            'nama' => 'Batch Refund',
            'tanggal_mulai' => now()->subDay(),
            'tanggal_selesai' => now()->addDays(7),
            'status' => 'ACTIVE',
        ]);
        $batchProduct = $batch->batchProduk()->create([
            'id_produk' => $product->id_produk,
            'kuota' => 50,
            'ketersediaan' => true,
        ]);

        return [$product, $batchProduct];
    }
}
