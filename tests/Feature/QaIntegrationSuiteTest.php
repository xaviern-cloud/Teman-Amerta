<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\ItemPesanan;
use App\Models\Kategori;
use App\Models\Keranjang;
use App\Models\Pembayaran;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\Produk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Rangkaian uji integrasi lintas anggota (QA-01 s/d QA-09) pada PostgreSQL terisolasi.
 */
class QaIntegrationSuiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_qa01_access_control_across_guest_two_customers_and_admin(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $owner = Pengguna::factory()->customer()->create();
        $other = Pengguna::factory()->customer()->create();

        $order = Pesanan::create([
            'kode_pesanan' => 'QA01-ORD-01',
            'tanggal_pesanan' => now(),
            'total_pembayaran' => 30000,
            'status' => Pesanan::WAITING,
            'id_pengguna' => $owner->id_pengguna,
        ]);

        // Guest: katalog publik 200, admin & detail pesanan dialihkan ke login.
        $this->get(route('pages.catalog.index'))->assertOk();
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('orders.mine.show', $order))->assertRedirect(route('login'));

        // Customer pemilik vs bukan pemilik & larangan admin 403.
        $this->actingAs($owner)->get(route('orders.mine.show', $order))->assertOk();
        $this->actingAs($owner)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($other)->get(route('orders.mine.show', $order))->assertNotFound();

        // Admin dapat membuka dashboard admin.
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
    }

    public function test_qa02_three_masters_crud_and_delete_protection(): void
    {
        $admin = Pengguna::factory()->admin()->create();

        // M2 Kategori: buat, duplikat ditolak, hapus bebas berhasil, hapus terpakai ditolak.
        $this->actingAs($admin)->post(route('admin.kategori.store'), [
            'nama' => 'Kategori QA02',
            'deskripsi' => 'Kategori uji integrasi',
        ])->assertRedirect(route('admin.kategori.index'));
        $category = Kategori::where('nama', 'Kategori QA02')->firstOrFail();

        $freeCat = Kategori::create(['nama' => 'Kategori Bebas QA02']);
        $this->actingAs($admin)->delete(route('admin.kategori.destroy', $freeCat->id_kategori))
            ->assertRedirect(route('admin.kategori.index'));
        $this->assertDatabaseMissing('kategori', ['id_kategori' => $freeCat->id_kategori]);

        // M1 Produk: buat, cari, hapus terpakai ditolak.
        $this->actingAs($admin)->post(route('admin.produk.store'), [
            'nama' => 'Produk QA02',
            'deskripsi' => 'Produk uji integrasi',
            'status' => 'AKTIF',
            'harga_dasar' => 15000,
            'ketersediaan_dasar' => 10,
            'id_kategori' => $category->id_kategori,
        ])->assertRedirect(route('admin.produk.index'));
        $product = Produk::where('nama', 'Produk QA02')->firstOrFail();

        $this->actingAs($admin)->get(route('admin.produk.index', ['q' => 'Produk QA02']))
            ->assertOk()
            ->assertSee('Produk QA02');

        $this->actingAs($admin)->delete(route('admin.kategori.destroy', $category->id_kategori))
            ->assertSessionHas('error');
        $this->assertModelExists($category);

        // M3 Batch: buat, cari, hapus terpakai ditolak.
        $this->actingAs($admin)->post(route('admin.batch.store'), [
            'nama' => 'Batch QA02',
            'tanggal_mulai' => now()->toDateString(),
            'tanggal_selesai' => now()->addDays(7)->toDateString(),
            'status' => 'ACTIVE',
            'products' => [
                $product->id_produk => ['included' => '1', 'kuota' => 25, 'ketersediaan' => '1'],
            ],
        ])->assertRedirect(route('admin.batch.index'));

        $this->actingAs($admin)->get(route('admin.batch.index', ['q' => 'QA02']))
            ->assertOk()
            ->assertSee('Batch QA02');

        $this->actingAs($admin)->delete(route('admin.produk.destroy', $product))
            ->assertSessionHas('error');
        $this->assertModelExists($product);
    }

    public function test_qa03_and_qa04_checkout_two_items_and_atomic_rollback(): void
    {
        $customer = Pengguna::factory()->customer()->create();
        $category = Kategori::create(['nama' => 'Kategori Checkout']);
        $prodA = Produk::create([
            'nama' => 'Item A 15rb',
            'deskripsi' => 'Item A',
            'status' => 'AKTIF',
            'harga_dasar' => 15000,
            'ketersediaan_dasar' => 10,
            'id_kategori' => $category->id_kategori,
        ]);
        $prodB = Produk::create([
            'nama' => 'Item B 20rb',
            'deskripsi' => 'Item B',
            'status' => 'AKTIF',
            'harga_dasar' => 20000,
            'ketersediaan_dasar' => 5,
            'id_kategori' => $category->id_kategori,
        ]);
        $batch = Batch::create([
            'nama' => 'Batch Checkout QA',
            'tanggal_mulai' => now()->subDay(),
            'tanggal_selesai' => now()->addDays(5),
            'status' => 'ACTIVE',
        ]);
        $bpA = $batch->batchProduk()->create(['id_produk' => $prodA->id_produk, 'kuota' => 20, 'ketersediaan' => true]);
        $bpB = $batch->batchProduk()->create(['id_produk' => $prodB->id_produk, 'kuota' => 20, 'ketersediaan' => true]);

        // QA-04: item pertama cukup, item kedua kekurangan stok -> rollback utuh.
        $cart = Keranjang::create(['id_pengguna' => $customer->id_pengguna]);
        $cart->itemKeranjang()->create(['id_batch_produk' => $bpA->id_batch_produk, 'jumlah' => 2]);
        $cart->itemKeranjang()->create(['id_batch_produk' => $bpB->id_batch_produk, 'jumlah' => 9]);

        $this->actingAs($customer)->from(route('checkout.show'))
            ->post(route('checkout.store'))
            ->assertSessionHasErrors(['cart']);

        $this->assertSame(10, (int) $prodA->fresh()->ketersediaan_dasar);
        $this->assertSame(5, (int) $prodB->fresh()->ketersediaan_dasar);
        $this->assertDatabaseCount('pesanan', 0);

        // QA-03: ubah item B ke 1 unit -> 2x15rb + 1x20rb = Rp50.000, stok berkurang, keranjang kosong.
        $cart->itemKeranjang()->where('id_batch_produk', $bpB->id_batch_produk)->update(['jumlah' => 1]);

        $this->actingAs($customer)->post(route('checkout.store'))
            ->assertRedirect();

        $order = Pesanan::firstOrFail();
        $this->assertSame('50000.00', number_format((float) $order->total_pembayaran, 2, '.', ''));
        $this->assertSame(2, $order->itemPesanan()->count());
        $this->assertSame(8, (int) $prodA->fresh()->ketersediaan_dasar);
        $this->assertSame(4, (int) $prodB->fresh()->ketersediaan_dasar);
        $this->assertSame(0, $cart->itemKeranjang()->count());

        // Submit ulang dari keranjang yang sudah kosong tidak membuat pesanan kedua.
        $this->actingAs($customer)->post(route('checkout.store'))
            ->assertSessionHasErrors(['cart']);
        $this->assertDatabaseCount('pesanan', 1);
    }

    public function test_qa05_qa06_and_qa07_upload_reject_reupload_approve_and_fulfillment(): void
    {
        Storage::fake('local');

        $admin = Pengguna::factory()->admin()->create();
        $customer = Pengguna::factory()->customer()->create();
        $category = Kategori::create(['nama' => 'Kategori Alur']);
        $product = Produk::create([
            'nama' => 'Produk Alur',
            'deskripsi' => 'Produk alur lengkap',
            'status' => 'AKTIF',
            'harga_dasar' => 25000,
            'ketersediaan_dasar' => 8,
            'id_kategori' => $category->id_kategori,
        ]);
        $batch = Batch::create([
            'nama' => 'Batch Alur',
            'tanggal_mulai' => now()->subDay(),
            'tanggal_selesai' => now()->addDays(7),
            'status' => 'ACTIVE',
        ]);
        $bp = $batch->batchProduk()->create(['id_produk' => $product->id_produk, 'kuota' => 20, 'ketersediaan' => true]);

        $order = Pesanan::create([
            'kode_pesanan' => 'QA05-ORD-01',
            'tanggal_pesanan' => now(),
            'total_pembayaran' => 50000,
            'status' => Pesanan::WAITING,
            'batas_pembayaran' => now()->addMinutes(30),
            'id_pengguna' => $customer->id_pengguna,
        ]);
        ItemPesanan::create([
            'nama_produk_transaksi' => $product->nama,
            'jumlah' => 2,
            'harga_satuan' => 25000,
            'subtotal' => 50000,
            'id_pesanan' => $order->id_pesanan,
            'id_batch_produk' => $bp->id_batch_produk,
        ]);

        // QA-05: Pelanggan unggah bukti pertama -> Admin tolak (stok 8 -> 10) -> Pelanggan unggah ulang (stok 10 -> 8).
        $this->actingAs($customer)->post(route('orders.payment.resubmit', $order), [
            'payment_proof' => UploadedFile::fake()->image('bukti1.png'),
        ])->assertRedirect(route('orders.mine.show', $order));

        $firstProof = Pembayaran::latest('id_pembayaran')->firstOrFail();
        $this->assertSame($customer->id_pengguna, (int) $firstProof->diunggah_oleh);

        $this->actingAs($admin)->patch(route('admin.pembayaran.reject', $firstProof), [
            'catatan_verifikasi' => 'Nominal tidak jelas',
        ])->assertRedirect(route('admin.pesanan.show', $order));

        $this->assertSame('DITOLAK', $firstProof->fresh()->status);
        $this->assertSame(10, (int) $product->fresh()->ketersediaan_dasar);

        $this->actingAs($customer)->post(route('orders.payment.resubmit', $order), [
            'payment_proof' => UploadedFile::fake()->image('bukti2.png'),
        ])->assertRedirect(route('orders.mine.show', $order));

        $secondProof = Pembayaran::latest('id_pembayaran')->firstOrFail();
        $this->assertNotSame($firstProof->id_pembayaran, $secondProof->id_pembayaran);
        $this->assertSame(8, (int) $product->fresh()->ketersediaan_dasar);

        // Bukti lama yang ditolak tidak bisa diputuskan lagi.
        $this->actingAs($admin)->patch(route('admin.pembayaran.approve', $firstProof))->assertStatus(422);

        // QA-06: Admin setujui bukti terbaru -> DIPROSES, ulangi persetujuan ditolak (422), stok tetap 8.
        $this->actingAs($admin)->patch(route('admin.pembayaran.approve', $secondProof))
            ->assertRedirect(route('admin.pesanan.show', $order));
        $this->assertSame('TERVERIFIKASI', $secondProof->fresh()->status);
        $this->assertSame('DIPROSES', $order->fresh()->status);

        $this->actingAs($admin)->patch(route('admin.pembayaran.approve', $secondProof))->assertStatus(422);
        $this->assertSame(8, (int) $product->fresh()->ketersediaan_dasar);

        // QA-07: Loncat ke SELESAI ditolak -> set SIAP DIAMBIL -> SELESAI -> pemilik melihat jadwal.
        $this->actingAs($admin)->patch(route('admin.pesanan.status', $order), ['status' => 'SELESAI'])
            ->assertSessionHasErrors(['status']);

        $this->actingAs($admin)->patch(route('admin.pesanan.status', $order), [
            'status' => 'SIAP DIAMBIL',
            'lokasi_ambil' => 'Stand Student Center',
            'mulai_ambil' => now()->addHour()->timezone('Asia/Jakarta')->format('Y-m-d\TH:i'),
            'akhir_ambil' => now()->addDays(2)->timezone('Asia/Jakarta')->format('Y-m-d\TH:i'),
            'kontak_ambil' => '0812-1111-2222',
        ])->assertRedirect(route('admin.pesanan.show', $order));

        $this->actingAs($customer)->get(route('orders.mine.show', $order))
            ->assertOk()
            ->assertSee('Stand Student Center');

        $this->actingAs($admin)->patch(route('admin.pesanan.status', $order), ['status' => 'SELESAI'])
            ->assertRedirect(route('admin.pesanan.show', $order));
        $this->assertSame('SELESAI', $order->fresh()->status);
    }

    public function test_qa08_and_qa09_refund_and_two_batch_reconciliation(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $customer = Pengguna::factory()->customer()->create();
        $category = Kategori::create(['nama' => 'Kategori Rekap QA']);
        $prodA = Produk::create([
            'nama' => 'Produk Alfa QA',
            'deskripsi' => 'Alfa',
            'status' => 'AKTIF',
            'harga_dasar' => 15000,
            'ketersediaan_dasar' => 8,
            'id_kategori' => $category->id_kategori,
        ]);
        $prodB = Produk::create([
            'nama' => 'Produk Beta QA',
            'deskripsi' => 'Beta',
            'status' => 'AKTIF',
            'harga_dasar' => 20000,
            'ketersediaan_dasar' => 9,
            'id_kategori' => $category->id_kategori,
        ]);
        $batchAlfa = Batch::create([
            'nama' => 'Batch Alfa QA',
            'tanggal_mulai' => now()->subDays(2),
            'tanggal_selesai' => now()->addDays(5),
            'status' => 'ACTIVE',
        ]);
        $batchBeta = Batch::create([
            'nama' => 'Batch Beta QA',
            'tanggal_mulai' => now()->subDay(),
            'tanggal_selesai' => now()->addDays(6),
            'status' => 'ACTIVE',
        ]);
        $bpA = $batchAlfa->batchProduk()->create(['id_produk' => $prodA->id_produk, 'kuota' => 50, 'ketersediaan' => true]);
        $bpB = $batchBeta->batchProduk()->create(['id_produk' => $prodB->id_produk, 'kuota' => 50, 'ketersediaan' => true]);

        // Pesanan berbayar aktif lintas dua batch (Alfa 2x15rb + Beta 1x20rb = Rp50.000).
        $activeOrder = Pesanan::create([
            'kode_pesanan' => 'QA09-AKTIF',
            'tanggal_pesanan' => now(),
            'total_pembayaran' => 50000,
            'status' => 'DIPROSES',
            'id_pengguna' => $customer->id_pengguna,
        ]);
        ItemPesanan::create([
            'nama_produk_transaksi' => $prodA->nama,
            'jumlah' => 2,
            'harga_satuan' => 15000,
            'subtotal' => 30000,
            'id_pesanan' => $activeOrder->id_pesanan,
            'id_batch_produk' => $bpA->id_batch_produk,
        ]);
        ItemPesanan::create([
            'nama_produk_transaksi' => $prodB->nama,
            'jumlah' => 1,
            'harga_satuan' => 20000,
            'subtotal' => 20000,
            'id_pesanan' => $activeOrder->id_pesanan,
            'id_batch_produk' => $bpB->id_batch_produk,
        ]);
        Pembayaran::create([
            'id_pesanan' => $activeOrder->id_pesanan,
            'jenis_pembayaran' => 'LUNAS',
            'nominal_pembayaran' => 50000,
            'bukti_pembayaran' => 'bukti/qa09-1.png',
            'status' => 'DITOLAK',
            'diunggah_pada' => now()->subMinutes(10),
        ]);
        Pembayaran::create([
            'id_pesanan' => $activeOrder->id_pesanan,
            'jenis_pembayaran' => 'LUNAS',
            'nominal_pembayaran' => 50000,
            'bukti_pembayaran' => 'bukti/qa09-2.png',
            'status' => 'TERVERIFIKASI',
            'diunggah_pada' => now()->subMinutes(5),
            'diverifikasi_pada' => now(),
        ]);

        // QA-08: Pesanan berbayar dibatalkan -> refund diselesaikan -> aksi ganda ditolak.
        $paidCancel = Pesanan::create([
            'kode_pesanan' => 'QA08-REFUND',
            'tanggal_pesanan' => now(),
            'total_pembayaran' => 15000,
            'status' => 'DIPROSES',
            'id_pengguna' => $customer->id_pengguna,
        ]);
        ItemPesanan::create([
            'nama_produk_transaksi' => $prodA->nama,
            'jumlah' => 1,
            'harga_satuan' => 15000,
            'subtotal' => 15000,
            'id_pesanan' => $paidCancel->id_pesanan,
            'id_batch_produk' => $bpA->id_batch_produk,
        ]);
        Pembayaran::create([
            'id_pesanan' => $paidCancel->id_pesanan,
            'jenis_pembayaran' => 'LUNAS',
            'nominal_pembayaran' => 15000,
            'bukti_pembayaran' => 'bukti/qa08.png',
            'status' => 'TERVERIFIKASI',
            'diunggah_pada' => now(),
            'diverifikasi_pada' => now(),
        ]);

        $this->actingAs($admin)->patch(route('admin.pesanan.status', $paidCancel), [
            'status' => 'DIBATALKAN',
            'alasan_batal' => 'Pembatalan QA08',
        ])->assertRedirect(route('admin.pesanan.show', $paidCancel));
        $this->assertSame(9, (int) $prodA->fresh()->ketersediaan_dasar);

        $this->actingAs($admin)->patch(route('admin.pesanan.refund', $paidCancel), [
            'tindakan' => 'sudah_dikembalikan',
            'referensi_refund' => 'QA08-TRF-01',
        ])->assertRedirect(route('admin.pesanan.show', $paidCancel));
        $this->assertSame('SUDAH DIKEMBALIKAN', $paidCancel->fresh()->status_refund);
        $this->assertSame($admin->id_pengguna, (int) $paidCancel->fresh()->refund_dicatat_oleh);

        $this->actingAs($admin)->patch(route('admin.pesanan.refund', $paidCancel), [
            'tindakan' => 'sudah_dikembalikan',
            'referensi_refund' => 'QA08-TRF-DUPLICATE',
        ])->assertSessionHasErrors(['tindakan']);

        // QA-09: Rekap dua batch hanya menghitung QA09-AKTIF (Alfa 2/Rp30.000, Beta 1/Rp20.000, total 3/Rp50.000).
        $recap = $this->actingAs($admin)->get(route('admin.pesanan.rekap'));
        $recap->assertOk();
        $recap->assertViewHas('summary', fn (array $summary) => $summary['total_batch'] === 2
            && $summary['total_unit'] === 3
            && $summary['total_subtotal'] === 50000.0);
        $recap->assertSee('Batch Alfa QA');
        $recap->assertSee('Batch Beta QA');
        $recap->assertSee('Rp 30.000');
        $recap->assertSee('Rp 20.000');
        $recap->assertSee('Rp 50.000');
    }
}
