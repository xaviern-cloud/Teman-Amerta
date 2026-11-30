<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\BatchProduk;
use App\Models\ItemKeranjang;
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
 * B12 – Uji gabungan QA-05, QA-06, dan QA-07 + pemisahan jalur selesai & refund
 */
class QaCombinedB12Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function siapkanAkunDanProduk(int $stokAwal = 20): array
    {
        $admin = Pengguna::create([
            'nama' => 'Admin Demo B12',
            'email' => 'admin.b12@test.local',
            'password' => bcrypt('password'),
            'peran' => 'ADMIN',
            'no_hp' => '0811100001',
        ]);

        $customer = Pengguna::create([
            'nama' => 'Pelanggan Demo B12',
            'email' => 'customer.b12@test.local',
            'password' => bcrypt('password'),
            'peran' => 'CUSTOMER',
            'no_hp' => '0822200002',
        ]);

        $kategori = Kategori::create(['nama' => 'Atribut Amerta B12']);
        $produk = Produk::create([
            'nama' => 'Jaket Amerta B12',
            'deskripsi' => 'Produk uji gabungan QA-05..QA-07',
            'harga_dasar' => 100000,
            'ketersediaan_dasar' => $stokAwal,
            'status' => 'AKTIF',
            'id_kategori' => $kategori->id_kategori,
        ]);
        $batch = Batch::create([
            'nama' => 'Batch B12',
            'status' => 'ACTIVE',
            'tanggal_mulai' => now()->subDay(),
            'tanggal_selesai' => now()->addMonth(),
        ]);
        $batchProduk = BatchProduk::create([
            'id_produk' => $produk->id_produk,
            'id_batch' => $batch->id_batch,
            'ketersediaan' => true,
            'kuota' => 50,
        ]);

        return [$admin, $customer, $produk, $batchProduk];
    }

    private function buatPesananViaCheckout(Pengguna $customer, BatchProduk $batchProduk, int $qty = 2): Pesanan
    {
        $keranjang = Keranjang::firstOrCreate(['id_pengguna' => $customer->id_pengguna]);
        ItemKeranjang::create([
            'jumlah' => $qty,
            'id_keranjang' => $keranjang->id_keranjang,
            'id_batch_produk' => $batchProduk->id_batch_produk,
        ]);

        $this->actingAs($customer)->post(route('checkout.store'))->assertRedirect();

        return Pesanan::where('id_pengguna', $customer->id_pengguna)->latest('id_pesanan')->firstOrFail();
    }

    public function test_qa05_qa06_qa07_alur_gabungan_selesai_dan_terpisah_dari_refund(): void
    {
        Storage::fake('local');
        [$admin, $customer, $produk, $batchProduk] = $this->siapkanAkunDanProduk(20);

        // ── QA-05: Tolak dan unggah ulang ───────────────────────────────────────
        $pesananSelesai = $this->buatPesananViaCheckout($customer, $batchProduk, 2);
        $this->assertSame(18, (int) $produk->fresh()->ketersediaan_dasar);

        // Pelanggan unggah bukti pertama
        $this->actingAs($customer)->post(route('orders.payment.resubmit', $pesananSelesai), [
            'payment_proof' => UploadedFile::fake()->image('bukti-1.jpg'),
        ])->assertRedirect();

        $bukti1 = Pembayaran::where('id_pesanan', $pesananSelesai->id_pesanan)->latest('id_pembayaran')->firstOrFail();
        $this->assertSame($customer->id_pengguna, (int) $bukti1->diunggah_oleh);

        // Admin tolak dengan alasan -> stok dilepas sekali (18 -> 20)
        $this->actingAs($admin)->patch(route('admin.pembayaran.reject', $bukti1), [
            'catatan_verifikasi' => 'Foto buram, silakan unggah ulang.',
        ])->assertRedirect();

        $bukti1->refresh();
        $this->assertSame('DITOLAK', $bukti1->status);
        $this->assertSame($admin->id_pengguna, (int) $bukti1->diverifikasi_oleh);
        $this->assertNotNull($bukti1->diverifikasi_pada);
        $this->assertSame(20, (int) $produk->fresh()->ketersediaan_dasar);

        // Pelanggan unggah bukti pengganti -> stok dipesan ulang (20 -> 18)
        $this->actingAs($customer)->post(route('orders.payment.resubmit', $pesananSelesai), [
            'payment_proof' => UploadedFile::fake()->image('bukti-2.jpg'),
        ])->assertRedirect();

        $bukti2 = Pembayaran::where('id_pesanan', $pesananSelesai->id_pesanan)->latest('id_pembayaran')->firstOrFail();
        $this->assertNotSame($bukti1->id_pembayaran, $bukti2->id_pembayaran);
        $this->assertSame($customer->id_pengguna, (int) $bukti2->diunggah_oleh);
        $this->assertSame(18, (int) $produk->fresh()->ketersediaan_dasar);

        // Coba putuskan bukti lama lagi -> ditolak 422
        $this->actingAs($admin)->patch(route('admin.pembayaran.approve', $bukti1), [])->assertStatus(422);

        // ── QA-06: Persetujuan ─────────────────────────────────────────────────
        $this->actingAs($admin)->patch(route('admin.pembayaran.approve', $bukti2), [
            'catatan_verifikasi' => 'Nominal transfer sesuai.',
        ])->assertRedirect();

        $bukti2->refresh();
        $pesananSelesai->refresh();
        $this->assertSame('TERVERIFIKASI', $bukti2->status);
        $this->assertSame('DIPROSES', $pesananSelesai->status);
        $this->assertSame($admin->id_pengguna, (int) $bukti2->diverifikasi_oleh);
        $this->assertSame(18, (int) $produk->fresh()->ketersediaan_dasar);

        // Buka detail pelanggan & ulangi persetujuan (harus 422 tanpa ubah pemeriksa/stok)
        $this->actingAs($customer)->get(route('orders.mine.show', $pesananSelesai))->assertOk()->assertSee('DIPROSES');
        $this->actingAs($admin)->patch(route('admin.pembayaran.approve', $bukti2), [])->assertStatus(422);
        $this->assertSame(18, (int) $produk->fresh()->ketersediaan_dasar);

        // ── QA-07: Pengambilan & serah terima ──────────────────────────────────
        // Coba loncat DIPROSES -> SELESAI (ditolak)
        $this->actingAs($admin)->patch(route('admin.pesanan.status', $pesananSelesai), [
            'status' => 'SELESAI',
        ])->assertSessionHasErrors('status');

        // Isi lokasi/jadwal valid -> SIAP DIAMBIL
        $mulai = now('Asia/Jakarta')->addDay()->format('Y-m-d\TH:i');
        $akhir = now('Asia/Jakarta')->addDay()->addHours(3)->format('Y-m-d\TH:i');
        $this->actingAs($admin)->patch(route('admin.pesanan.status', $pesananSelesai), [
            'status' => 'SIAP DIAMBIL',
            'lokasi_ambil' => 'Booth TemanAmerta Kampus B',
            'mulai_ambil' => $mulai,
            'akhir_ambil' => $akhir,
            'kontak_ambil' => '081234567890',
        ])->assertRedirect();

        // Serahkan -> SELESAI (merekam waktu aktual & petugas)
        $this->actingAs($admin)->patch(route('admin.pesanan.status', $pesananSelesai), [
            'status' => 'SELESAI',
        ])->assertRedirect();

        $pesananSelesai->refresh();
        $this->assertSame('SELESAI', $pesananSelesai->status);
        $this->assertSame($admin->id_pengguna, (int) $pesananSelesai->diserahkan_oleh);
        $this->assertNotNull($pesananSelesai->diserahkan_pada);

        // Tampilan admin memperlihatkan pengunggah, pemeriksa, dan petugas serah terima
        $this->actingAs($admin)->get(route('admin.pesanan.show', $pesananSelesai))
            ->assertOk()
            ->assertSee('Diunggah oleh '.$customer->nama)
            ->assertSeeInOrder(['Disetujui', 'oleh '.$admin->nama])
            ->assertSeeInOrder(['Ditolak', 'oleh '.$admin->nama])
            ->assertSee('Petugas penyerahan')
            ->assertSee($admin->nama);

        // Tampilan pemilik memperlihatkan SELESAI
        $this->actingAs($customer)->get(route('orders.mine.show', $pesananSelesai))
            ->assertOk()
            ->assertSee('SELESAI');

        // ── Pesanan jalur refund terpisah ───────────────────────────────────────
        $pesananRefund = $this->buatPesananViaCheckout($customer, $batchProduk, 1);
        $this->actingAs($customer)->post(route('orders.payment.resubmit', $pesananRefund), [
            'payment_proof' => UploadedFile::fake()->image('bukti-refund.jpg'),
        ])->assertRedirect();
        $buktiRefund = Pembayaran::where('id_pesanan', $pesananRefund->id_pesanan)->latest('id_pembayaran')->firstOrFail();
        $this->actingAs($admin)->patch(route('admin.pembayaran.approve', $buktiRefund), [])->assertRedirect();
        $this->actingAs($admin)->patch(route('admin.pesanan.status', $pesananRefund), [
            'status' => 'DIBATALKAN',
            'alasan_batal' => 'Pelanggan mengajukan pembatalan untuk uji refund.',
        ])->assertRedirect();

        $pesananRefund->refresh();
        $this->assertSame('DIBATALKAN', $pesananRefund->status);
        $this->assertSame('MENUNGGU PENGEMBALIAN', $pesananRefund->status_refund);
        $this->assertNotSame($pesananSelesai->id_pesanan, $pesananRefund->id_pesanan);
        $this->assertSame('SELESAI', $pesananSelesai->fresh()->status);
        $this->assertNull($pesananSelesai->fresh()->status_refund);
    }
}
